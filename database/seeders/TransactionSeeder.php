<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\IncomingTransaction;
use App\Models\Item;
use App\Models\Location;
use App\Models\OutgoingTransaction;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TransactionSeeder extends Seeder
{
    private const DESTINATIONS = ['Bagian Umum', 'Bagian Keuangan', 'Bagian IT', 'Bagian HRD', 'Bagian Produksi'];

    private array $seq = []; // nomor urut per jenis dokumen dan tahun

    public function run(): void
    {
        // Hanya untuk database yang belum punya transaksi
        if (IncomingTransaction::exists() || OutgoingTransaction::exists() || StockOpname::exists()) {
            $this->command?->warn('Transaksi sudah ada, TransactionSeeder dilewati. Gunakan migrate:fresh --seed untuk data baru.');
            return;
        }

        $petugas = User::where('username', 'siti')->first() ?? User::first();
        $kepala  = User::where('username', 'andi')->first() ?? $petugas;

        if (!$petugas) {
            $this->command?->warn('Belum ada pengguna, TransactionSeeder dilewati.');
            return;
        }

        $items = Item::with('supplier')->orderBy('code')->get();
        $first = now()->startOfMonth()->subMonths(5); // awal periode 6 bulan

        // Saldo awal dicatat di awal periode agar kartu stok berurutan dengan benar
        StockMovement::where('type', 'initial')->update(['movement_date' => $first->toDateString()]);

        $plan = $this->buildPlan($items);

        for ($m = 0; $m < 6; $m++) {
            $monthStart = $first->copy()->addMonths($m);
            [$inRange, $outRange] = $this->dayRanges($m === 5);

            // Dalam satu bulan: barang masuk lebih dulu, baru barang keluar
            $this->incomingMonth($items, $plan, $m, $monthStart, $inRange, $petugas);
            $this->outgoingMonth($items, $plan, $m, $monthStart, $outRange, $kepala);
        }

        // Stock opname selesai: [gudang, tanggal, selisih per kode barang => [jumlah, keterangan]]
        $this->makeOpname('Gudang C', now()->subDays(55), [], $kepala);
        $this->makeOpname('Gudang B', now()->subDays(28), [
            'BRG-021' => [-1, 'Rusak / hilang'],
            'BRG-033' => [2, 'Salah catat'],
        ], $kepala);
        $this->makeOpname('Gudang A', now()->subDays(12), [
            'BRG-002' => [-2, 'Rusak / hilang'],
            'BRG-006' => [1, 'Salah catat'],
        ], $kepala);

        Auth::forgetUser();

        $this->seedNotifications();
    }

    // ------------------------------------------------------------------
    // Rencana jumlah masuk/keluar tiap barang per bulan
    // ------------------------------------------------------------------

    /**
     * Total masuk dan keluar tiap barang dibuat seimbang (stok akhir = stok awal),
     * dan stok tidak pernah turun di bawah batas aman. Hasilnya selalu sama
     * karena angka acak memakai seed tetap.
     */
    private function buildPlan($items): array
    {
        mt_srand(2026);
        $plan = [];

        foreach ($items as $item) {
            $t      = (int) Stock::where('item_id', $item->id)->sum('quantity'); // stok awal
            $base   = max(2, (int) round(max($t, $item->min_stock) * 0.5));
            $margin = min(5, $t);
            $cum    = 0;

            for ($m = 0; $m < 6; $m++) {
                $in = mt_rand(0, 3) === 0 ? 0 : mt_rand(1, 2 * $base);

                if ($m < 5) {
                    $out = max(0, $in + mt_rand(-intdiv($base, 2), intdiv($base, 2)));
                    $out = min($out, $in + $cum + $t - $margin);
                } else {
                    // Bulan terakhir: seimbangkan supaya stok akhir kembali ke stok awal
                    $in  = max($in, -$cum);
                    $out = $cum + $in;
                }

                $plan[$item->id][$m] = ['in' => $in, 'out' => $out];
                $cum += $in - $out;
            }
        }

        return $plan;
    }

    // Rentang tanggal: masuk di paruh awal bulan, keluar di paruh akhir
    private function dayRanges(bool $isCurrentMonth): array
    {
        if (!$isCurrentMonth) {
            return [[1, 14], [15, 27]];
        }

        $today = now()->day;
        $mid   = max(1, intdiv($today, 2));

        return [[1, $mid], [min($today, $mid + 1), $today]];
    }

    private function pickDay(int $from, int $to, int $i, int $n): int
    {
        return $n > 1 ? (int) round($from + $i * ($to - $from) / ($n - 1)) : $from;
    }

    // ------------------------------------------------------------------
    // Transaksi masuk dan keluar
    // ------------------------------------------------------------------

    private function incomingMonth($items, array $plan, int $m, Carbon $monthStart, array $range, User $user): void
    {
        // Satu surat jalan = satu supplier, maksimal 3 barang
        $groups = [];
        foreach ($items as $item) {
            $qty = $plan[$item->id][$m]['in'];
            if ($qty > 0) {
                $groups[$item->supplier_id][] = ['item' => $item, 'qty' => $qty];
            }
        }

        $docs = [];
        foreach ($groups as $lines) {
            foreach (array_chunk($lines, 3) as $chunk) {
                $docs[] = $chunk;
            }
        }
        shuffle($docs);

        foreach ($docs as $i => $lines) {
            $date = $monthStart->copy()->day($this->pickDay($range[0], $range[1], $i, count($docs)));
            $this->saveIncoming($date, $lines, $user);
        }
    }

    private function outgoingMonth($items, array $plan, int $m, Carbon $monthStart, array $range, User $user): void
    {
        $lines = [];
        foreach ($items as $item) {
            $qty = $plan[$item->id][$m]['out'];
            if ($qty > 0) {
                $lines[] = ['item' => $item, 'qty' => $qty];
            }
        }
        shuffle($lines);

        $docs = array_chunk($lines, 3);

        foreach ($docs as $i => $chunk) {
            $date = $monthStart->copy()->day($this->pickDay($range[0], $range[1], $i, count($docs)));
            $this->saveOutgoing($date, $chunk, $user, $i);
        }
    }

    private function saveIncoming(Carbon $date, array $lines, User $user): void
    {
        Auth::setUser($user);

        $no       = $this->number('BM', $date);
        $supplier = $lines[0]['item']->supplier;

        $tx = IncomingTransaction::create([
            'transaction_no'   => $no,
            'transaction_date' => $date->toDateString(),
            'supplier_id'      => $supplier->id,
            'document_no'      => 'SJ-' . $date->format('ymd') . '-' . substr($no, -3),
            'status'           => 'final',
            'user_id'          => $user->id,
        ]);

        foreach ($lines as $l) {
            $item = $l['item'];
            $tx->details()->create(['item_id' => $item->id, 'location_id' => $item->location_id, 'quantity' => $l['qty']]);

            StockService::apply($item->id, $item->location_id, $l['qty'], 'in', $no,
                'Barang masuk - ' . $supplier->name, $date);
        }
    }

    private function saveOutgoing(Carbon $date, array $lines, User $user, int $index): void
    {
        Auth::setUser($user);

        $no          = $this->number('BK', $date);
        $destination = self::DESTINATIONS[mt_rand(0, count(self::DESTINATIONS) - 1)];

        $tx = OutgoingTransaction::create([
            'transaction_no'   => $no,
            'transaction_date' => $date->toDateString(),
            'destination'      => $destination,
            'request_no'       => 'PRM-' . $date->format('ymd') . '-' . sprintf('%02d', $index + 1),
            'notes'            => 'Kebutuhan operasional ' . $destination,
            'status'           => 'final',
            'user_id'          => $user->id,
        ]);

        foreach ($lines as $l) {
            $item = $l['item'];
            $tx->details()->create(['item_id' => $item->id, 'location_id' => $item->location_id, 'quantity' => $l['qty']]);

            StockService::apply($item->id, $item->location_id, -$l['qty'], 'out', $no,
                'Barang keluar - ' . $destination, $date);
        }
    }

    // ------------------------------------------------------------------
    // Stock opname
    // ------------------------------------------------------------------

    private function makeOpname(string $warehouse, Carbon $date, array $diffs, User $user): void
    {
        Auth::setUser($user);

        $locationIds = Location::where('warehouse', $warehouse)->pluck('id');

        $stocks = Stock::whereIn('location_id', $locationIds)->whereHas('item')->with('item')->get()
            ->sortBy(fn ($s) => $s->item->code);

        $opname = StockOpname::create([
            'transaction_no' => $this->number('SO', $date, 3),
            'opname_date'    => $date->toDateString(),
            'warehouse'      => $warehouse,
            'status'         => 'final',
            'user_id'        => $user->id,
            'finalized_at'   => $date->copy()->setTime(16, 0),
        ]);

        $changed = 0;

        foreach ($stocks as $s) {
            // Stok sistem pada tanggal opname
            $system = (int) StockMovement::where('item_id', $s->item_id)
                ->where('location_id', $s->location_id)
                ->whereDate('movement_date', '<=', $date->toDateString())
                ->sum('quantity');

            [$diff, $note] = $diffs[$s->item->code] ?? [0, null];

            $opname->details()->create([
                'item_id'      => $s->item_id,
                'location_id'  => $s->location_id,
                'system_qty'   => $system,
                'physical_qty' => $system + $diff,
                'difference'   => $diff,
                'notes'        => $note,
            ]);

            if ($diff !== 0) {
                StockService::apply($s->item_id, $s->location_id, $diff, 'adjustment',
                    $opname->transaction_no, 'Penyesuaian opname - ' . $note, $date);
                $changed++;
            }
        }

        $opname->update(['difference_count' => $changed]);
    }

    // ------------------------------------------------------------------
    // Notifikasi contoh
    // ------------------------------------------------------------------

    private function seedNotifications(): void
    {
        // Hapus notifikasi yang terbentuk otomatis selama seeding, lalu buat yang rapi
        DB::table('notification_reads')->delete();
        DB::table('notifications')->delete();

        // Barang yang stoknya di bawah / sama dengan stok minimum
        $low = Item::with('unit')->withSum('stocks as total_qty', 'quantity')->orderBy('code')->get()
            ->filter(fn ($i) => (int) $i->total_qty <= $i->min_stock);

        foreach ($low as $item) {
            $qty  = (int) $item->total_qty;
            $min  = (int) $item->min_stock;
            $unit = $item->unit?->name;

            $text = match (true) {
                $qty <= 0   => "Stok habis (0 {$unit}), batas minimum {$min} {$unit}.",
                $qty < $min => "Stok tersisa {$qty} {$unit}, di bawah batas minimum {$min} {$unit}.",
                default     => "Stok tersisa {$qty} {$unit}, mencapai batas minimum {$min} {$unit}.",
            };

            NotificationService::create('low_stock', 'stocks', "Stok minimum: {$item->name}", $text,
                route('stocks.index', ['q' => $item->code], false))
                ->update(['created_at' => now()->subMinutes(5)]);
        }

        $in = IncomingTransaction::with('supplier')->orderByDesc('transaction_date')->orderByDesc('id')->first();
        if ($in) {
            NotificationService::transactionSaved($in, 'incoming');
            AppNotification::orderByDesc('id')->first()->update(['created_at' => now()->subHour()]);
        }

        $out = OutgoingTransaction::orderByDesc('transaction_date')->orderByDesc('id')->first();
        if ($out) {
            NotificationService::transactionSaved($out, 'outgoing');
            AppNotification::orderByDesc('id')->first()->update(['created_at' => now()->subHours(3)]);
        }

        $opname = StockOpname::orderByDesc('opname_date')->orderByDesc('id')->first();
        if ($opname) {
            NotificationService::opnameFinished($opname, (int) $opname->difference_count);
            AppNotification::orderByDesc('id')->first()->update(['created_at' => now()->subDay()]);
        }
    }

    // Nomor dokumen berurutan per jenis dan tahun, mis. BM-2026-0012
    private function number(string $prefix, Carbon $date, int $pad = 4): string
    {
        $key             = $prefix . $date->year;
        $this->seq[$key] = ($this->seq[$key] ?? 0) + 1;

        return sprintf('%s-%d-%0' . $pad . 'd', $prefix, $date->year, $this->seq[$key]);
    }
}