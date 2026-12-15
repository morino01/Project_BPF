<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/** Admin membuat & melihat akun kasir. (Tidak ada register publik: akun kasir hanya dibuat admin.) */
class AdminKasirController extends Controller
{
    public function index()
    {
        return view('admin.cashiers', [
            'cashiers' => User::where('role', 'kasir')->orderBy('name')->get(),
            // ringkasan penjualan per kasir, dicocokkan lewat user_id
            'stats'    => Sale::active()->selectRaw('user_id, COUNT(*) as trx, COALESCE(SUM(total), 0) as revenue')
                ->groupBy('user_id')
                ->get()
                ->keyBy('user_id'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'name.required'      => 'Nama wajib diisi.',
            'email.required'     => 'Email wajib diisi.',
            'email.email'        => 'Format email tidak valid.',
            'email.unique'       => 'Email ini sudah terdaftar.',
            'password.required'  => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min'       => 'Password minimal 8 karakter.',
        ]);

        // "role" tidak masuk $fillable di model User, jadi diisi lewat forceFill
        $user = new User();
        $user->forceFill([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => $data['password'], // di-hash otomatis oleh cast di model User
            'role'     => 'kasir',
        ])->save();

        return redirect()
            ->route('admin.cashiers')
            ->with('success', 'Akun kasir '.$user->name.' berhasil dibuat.');
    }
}
