<?php

namespace Tests\Feature;

use App\Models\Peran;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pendaftaran mandiri akun pelapor dari halaman masuk. */
class DaftarAkunTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function data(array $o = []): array
    {
        return array_merge([
            'jenis_pengguna' => 'mahasiswa',
            'nama' => 'Andi Pratama',
            'identitas_kampus' => 'd121241099',
            'surel' => 'Andi.Pratama@student.unhas.ac.id',
            'unit' => 'T. Informatika',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'setuju' => '1',
        ], $o);
    }

    public function test_halaman_daftar_tampil_dan_ditautkan_dari_masuk(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('daftar'));
        $this->get(route('daftar'))->assertOk()->assertSee('Daftar Akun Pelapor');
    }

    public function test_daftar_berhasil_langsung_masuk_sebagai_pelapor(): void
    {
        $this->post(route('daftar.proses'), $this->data())
            ->assertRedirect(route('beranda'))
            ->assertSessionHas('sukses');

        $p = Pengguna::where('identitas_kampus', 'D121241099')->firstOrFail();
        $this->assertSame('pelapor', $p->nama_peran);
        $this->assertSame('andi.pratama@student.unhas.ac.id', $p->surel); // dinormalisasi
        $this->assertTrue($p->status_aktif);
        $this->assertAuthenticatedAs($p);

        // Bisa keluar lalu masuk lagi dengan NIM & kata sandi baru.
        $this->post(route('logout'));
        $this->post(route('login.proses'), ['identitas_kampus' => 'D121241099', 'password' => 'rahasia123'])
            ->assertRedirect(route('beranda'));
    }

    public function test_tidak_bisa_mendaftar_sebagai_admin(): void
    {
        $admin = Peran::where('nama_peran', 'admin')->value('id_peran');
        $this->post(route('daftar.proses'), $this->data(['id_peran' => $admin, 'peran' => 'admin']));

        $this->assertSame('pelapor', Pengguna::where('identitas_kampus', 'D121241099')->first()->nama_peran);
    }

    public function test_nim_atau_surel_yang_sudah_terdaftar_ditolak(): void
    {
        $this->post(route('daftar.proses'), $this->data(['identitas_kampus' => 'D121241073']))
            ->assertSessionHasErrors(['identitas_kampus']);
        $this->post(route('daftar.proses'), $this->data(['surel' => 'chelsea.elysia@student.unhas.ac.id']))
            ->assertSessionHasErrors(['surel']);
        $this->assertGuest();
    }

    public function test_validasi_format(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->post(route('daftar.proses'), $this->data(['identitas_kampus' => '12345']))->assertSessionHasErrors('identitas_kampus');
        // Dosen/staf wajib NIP 18 digit, bukan NIM.
        $this->post(route('daftar.proses'), $this->data(['jenis_pengguna' => 'dosen']))->assertSessionHasErrors('identitas_kampus');
        $this->post(route('daftar.proses'), $this->data(['surel' => 'andi@gmail.com']))->assertSessionHasErrors('surel');
        $this->post(route('daftar.proses'), $this->data(['password' => 'pendek1', 'password_confirmation' => 'pendek1']))->assertSessionHasErrors('password');
        $this->post(route('daftar.proses'), $this->data(['password_confirmation' => 'beda12345']))->assertSessionHasErrors('password');
        $this->post(route('daftar.proses'), $this->data(['setuju' => null]))->assertSessionHasErrors('setuju');
        $this->assertDatabaseMissing('pengguna', ['identitas_kampus' => 'D121241099']);
    }

    public function test_dosen_dengan_nip_berhasil(): void
    {
        $this->post(route('daftar.proses'), $this->data([
            'jenis_pengguna' => 'dosen', 'identitas_kampus' => '198801012015041002', 'surel' => 'budi@unhas.ac.id', 'nama' => 'Dr. Budi Santoso',
        ]))->assertRedirect(route('beranda'));
        $this->assertDatabaseHas('pengguna', ['identitas_kampus' => '198801012015041002', 'jenis_pengguna' => 'dosen']);
    }

    public function test_percobaan_berulang_dibatasi(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post(route('daftar.proses'), $this->data(['identitas_kampus' => '1']));
        }
        $this->post(route('daftar.proses'), $this->data())->assertStatus(429);
    }

    public function test_pengguna_yang_sudah_masuk_tidak_bisa_buka_daftar(): void
    {
        $this->actingAs(Pengguna::first())->get(route('daftar'))->assertRedirect();
    }
}
