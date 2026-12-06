<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\Penugasan;
use App\Support\Ref;
use Illuminate\Http\Request;

class ProfilController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user()->load('peran');

        $ringkas = match ($user->nama_peran) {
            'teknisi' => [
                'Tugas aktif'   => $user->jumlahTugasAktif(),
                'Tugas selesai' => Penugasan::where('id_teknisi', $user->id_pengguna)->where('aktif', true)
                    ->whereHas('laporan', fn ($q) => $q->whereIn('status', Ref::STATUS_TUNTAS))->count(),
            ],
            default => [
                'Laporan dikirim' => Laporan::where('id_pengguna', $user->id_pengguna)->where('sumber', 'pelaporan')->count(),
                'Laporan tuntas'  => Laporan::where('id_pengguna', $user->id_pengguna)->whereIn('status', Ref::STATUS_TUNTAS)->count(),
            ],
        };

        return view('profil', compact('user', 'ringkas'));
    }
}
