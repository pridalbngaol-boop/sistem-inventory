<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    // Hak akses sudah dijaga middleware di route
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id'); // ada saat ubah, kosong saat tambah

        // Sandi: minimal 8 karakter, kombinasi huruf dan angka
        $passwordRules = ['confirmed', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'];

        return [
            'name'     => ['required', 'string', 'max:100'],
            'username' => ['required', 'alpha_dash:ascii', 'min:3', 'max:50',
                Rule::unique('users', 'username')->ignore($id)],
            'email'    => ['required', 'email', 'max:100',
                Rule::unique('users', 'email')->ignore($id)],
            'phone'    => ['required', 'regex:/^08\d{8,12}$/'],
            'role_id'  => ['required', Rule::exists('roles', 'id')],
            'is_active' => ['required', 'in:0,1'],
            // Saat ubah, sandi boleh kosong (tidak diganti)
            'password' => $id
                ? array_merge(['nullable'], $passwordRules)
                : array_merge(['required'], $passwordRules),
        ];
    }

    public function messages(): array
    {
        return [
            'required'           => ':Attribute wajib diisi.',
            'unique'             => ':Attribute sudah digunakan.',
            'email'              => 'Format :attribute tidak valid.',
            'max'                => ':Attribute maksimal :max karakter.',
            'min'                => ':Attribute minimal :min karakter.',
            'alpha_dash'         => ':Attribute hanya boleh berisi huruf, angka, strip, dan garis bawah.',
            'exists'             => ':Attribute tidak valid.',
            'in'                 => ':Attribute tidak valid.',
            'phone.regex'        => 'Nomor telepon harus diawali 08 dan terdiri dari 10-14 digit.',
            'password.min'       => 'Kata sandi minimal 8 karakter.',
            'password.regex'     => 'Kata sandi harus kombinasi huruf dan angka.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name'      => 'nama lengkap',
            'username'  => 'username',
            'email'     => 'email',
            'phone'     => 'nomor telepon',
            'role_id'   => 'role',
            'is_active' => 'status',
            'password'  => 'kata sandi',
        ];
    }
}