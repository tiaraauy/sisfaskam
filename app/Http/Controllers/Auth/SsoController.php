<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * F-11 Integrasi Akun Kampus — simulasi Single Sign-On.
 * Pengguna masuk memakai NIM/NIP dan kata sandi akun kampus; peran diperoleh
 * dari data pengguna (mewakili data kepegawaian/kemahasiswaan, UJI-04).
 */
class SsoController extends Controller
{
    public function form()
    {
        $demo = ! config('app.demo_login') ? collect() : Pengguna::with('peran')->whereIn('identitas_kampus', [
            'D121241073', '198705122015041001', '199001012019031002', '197501011999031001',
        ])->get()->sortBy(fn ($p) => array_search($p->nama_peran, ['pelapor', 'admin', 'teknisi', 'pimpinan']));

        return view('auth.masuk', compact('demo'));
    }

    public function masuk(Request $request)
    {
        $data = $request->validate([
            'identitas_kampus' => ['required', 'string'],
            'password'         => ['required', 'string'],
        ], [], ['identitas_kampus' => 'NIM/NIP', 'password' => 'kata sandi']);

        $kredensial = [
            'identitas_kampus' => trim($data['identitas_kampus']),
            'password'         => $data['password'],
            'status_aktif'     => true,
        ];

        if (! Auth::attempt($kredensial, $request->boolean('ingat'))) {
            return back()->withInput($request->only('identitas_kampus'))
                ->withErrors(['identitas_kampus' => 'NIM/NIP atau kata sandi akun kampus tidak sesuai.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('beranda'))
            ->with('sukses', 'Selamat datang, ' . Auth::user()->nama . '!');
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('sukses', 'Anda telah keluar dengan aman. Sampai jumpa lagi!');
    }
}
