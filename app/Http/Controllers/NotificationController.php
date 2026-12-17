<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\NotificationRead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    // Daftar notifikasi dengan tab: semua, belum dibaca, stok minimum, transaksi
    public function index(Request $request)
    {
        $user = $request->user();
        $tab  = in_array($request->tab, ['unread', 'low_stock', 'transaction']) ? $request->tab : 'all';

        $query = AppNotification::visibleTo($user);

        if ($tab === 'unread') {
            $query->unreadFor($user);
        } elseif ($tab === 'low_stock') {
            $query->where('type', 'low_stock');
        } elseif ($tab === 'transaction') {
            $query->whereIn('type', ['incoming', 'outgoing', 'opname']);
        }

        $notifications = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(10)->withQueryString();

        // Mana saja di halaman ini yang sudah dibaca pengguna
        $readIds = NotificationRead::where('user_id', $user->id)
            ->whereIn('notification_id', $notifications->getCollection()->pluck('id'))
            ->pluck('notification_id')->all();

        return view('notifications.index', compact('notifications', 'readIds', 'tab'));
    }

    // Buka notifikasi: tandai sudah dibaca lalu menuju halaman terkait
    public function open(Request $request, int $id)
    {
        $user = $request->user();
        $n    = AppNotification::visibleTo($user)->findOrFail($id);

        DB::table('notification_reads')->insertOrIgnore([
            'notification_id' => $n->id, 'user_id' => $user->id, 'read_at' => now(),
        ]);

        return redirect()->to($n->url ?: route('notifications.index'));
    }

    // Tandai semua notifikasi yang terlihat sebagai sudah dibaca
    public function readAll(Request $request)
    {
        $user = $request->user();
        $ids  = AppNotification::visibleTo($user)->unreadFor($user)->pluck('id');

        foreach ($ids->chunk(500) as $chunk) {
            DB::table('notification_reads')->insertOrIgnore(
                $chunk->map(fn ($id) => ['notification_id' => $id, 'user_id' => $user->id, 'read_at' => now()])->all()
            );
        }

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}