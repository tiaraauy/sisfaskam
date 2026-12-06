<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pengaman untuk server publik (Railway). */
class ProduksiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function sandiAwal(string $env): string
    {
        $m = new \ReflectionMethod(DatabaseSeeder::class, 'sandiAwal');

        return $m->invoke(new DatabaseSeeder, $env);
    }

    public function test_tombol_demo_tersembunyi_bila_dimatikan(): void
    {
        config(['app.demo_login' => false]);
        $this->get(route('login'))->assertOk()->assertDontSee('Akun demo')->assertDontSee('data-demo', false);

        config(['app.demo_login' => true]);
        $this->get(route('login'))->assertSee('Akun demo');
    }

    public function test_produksi_menolak_kata_sandi_awal_kosong_atau_lemah(): void
    {
        $this->app['env'] = 'production';
        try {
            putenv('SEED_PASSWORD_STAF');
            $this->assertThrows(fn () => $this->sandiAwal('SEED_PASSWORD_STAF'), \RuntimeException::class);
            putenv('SEED_PASSWORD_STAF=pendek');
            $this->assertThrows(fn () => $this->sandiAwal('SEED_PASSWORD_STAF'), \RuntimeException::class);
            putenv('SEED_PASSWORD_STAF=StafSangatKuat#2026');
            $this->assertSame('StafSangatKuat#2026', $this->sandiAwal('SEED_PASSWORD_STAF'));
        } finally {
            putenv('SEED_PASSWORD_STAF');
        }
    }

    public function test_lokal_tetap_memakai_sandi_demo(): void
    {
        putenv('SEED_PASSWORD_STAF');
        $this->assertSame('password', $this->sandiAwal('SEED_PASSWORD_STAF'));
    }

    public function test_data_awal_tidak_mengisi_ulang_bila_sudah_ada(): void
    {
        $jumlah = Pengguna::count();
        $this->assertGreaterThan(0, $jumlah);
        $this->artisan('app:data-awal')->expectsOutput('Data awal sudah ada, dilewati.')->assertSuccessful();
        $this->assertSame($jumlah, Pengguna::count());
    }
}
