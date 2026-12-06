<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Peran;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Pendaftaran mandiri akun pelapor (mahasiswa, dosen, staf).
 *
 * Akun yang mendaftar sendiri SELALU berperan pelapor; peran admin, teknisi,
 * dan pimpinan tidak dapat dipilih dari formulir publik.
 */
class DaftarController extends Controller
{
    /** NIM: huruf fakultas + 9 digit (mis. D121241073). NIP: 18 digit. */
    public const POLA_NIM = '/^[A-Z]\d{9}$/';
    public const POLA_NIP = '/^\d{18}$/';

    public function form()
    {
        return view('auth.daftar');
    }

    public function simpan(Request $request)
    {
        $request->merge([
            'identitas_kampus' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('identitas_kampus'))),
            'surel'            => strtolower(trim((string) $request->input('surel'))),
            'nama'             => preg_replace('/\s+/', ' ', trim((string) $request->input('nama'))),
        ]);

        $jenis = $request->input('jenis_pengguna');

        $data = $request->validate([
            'nama'             => ['required', 'string', 'min:3', 'max:100', "regex:/^[\pL\s.,'-]+$/u"],
            'jenis_pengguna'   => ['required', Rule::in(['mahasiswa', 'dosen', 'staf'])],
            'identitas_kampus' => ['required', 'string', 'max:30', 'regex:' . ($jenis === 'mahasiswa' ? self::POLA_NIM : self::POLA_NIP), 'unique:pengguna,identitas_kampus'],
            'surel'            => ['required', 'string', 'max:100', 'email', 'regex:/@([a-z0-9-]+\.)*unhas\.ac\.id$/', 'unique:pengguna,surel'],
            'unit'             => ['nullable', 'string', 'max:100'],
            'password'         => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'setuju'           => ['accepted'],
        ], [
            'nama.regex'                => 'Nama hanya boleh berisi huruf, spasi, titik, koma, apostrof, dan tanda hubung.',
            'identitas_kampus.regex'    => $jenis === 'mahasiswa'
                ? 'Format NIM tidak sesuai. Contoh: D121241073 (huruf fakultas + 9 angka).'
                : 'Format NIP tidak sesuai. NIP terdiri dari 18 angka.',
            'identitas_kampus.unique'   => 'NIM/NIP ini sudah terdaftar. Silakan masuk dengan akun tersebut.',
            'surel.regex'               => 'Gunakan surel kampus (berakhiran unhas.ac.id).',
            'surel.unique'              => 'Surel ini sudah dipakai akun lain.',
            'password.confirmed'        => 'Konfirmasi kata sandi tidak sama.',
            'setuju.accepted'           => 'Centang pernyataan ini untuk melanjutkan.',
        ], [
            'nama' => 'nama lengkap', 'jenis_pengguna' => 'status', 'identitas_kampus' => 'NIM/NIP',
            'surel' => 'surel kampus', 'unit' => 'prodi/unit', 'password' => 'kata sandi',
        ]);

        $pengguna = Pengguna::create([
            'nama'             => $data['nama'],
            'identitas_kampus' => $data['identitas_kampus'],
            'surel'            => $data['surel'],
            'password'         => $data['password'],
            'id_peran'         => Peran::where('nama_peran', 'pelapor')->value('id_peran'),
            'jenis_pengguna'   => $data['jenis_pengguna'],
            'unit'             => $data['unit'] ?: null,
            'status_aktif'     => true,
        ]);

        Auth::login($pengguna);
        $request->session()->regenerate();

        return redirect()->route('beranda')
            ->with('sukses', "Akun berhasil dibuat. Selamat datang, {$pengguna->nama}!");
    }
}
