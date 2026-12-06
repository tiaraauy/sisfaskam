<?php

namespace Tests\Feature;

use App\Models\Aset;
use App\Models\JadwalPreventif;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\Pengguna;
use App\Models\Ruangan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Skenario pengujian black-box sesuai Tabel 4.1 & 4.2 proposal (UJI-01 s.d. UJI-19).
 */
class SkenarioUjiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
    }

    private function user(string $nim): Pengguna
    {
        return Pengguna::where('identitas_kampus', $nim)->firstOrFail();
    }

    private function pelapor(): Pengguna  { return $this->user('D121241073'); }
    private function admin(): Pengguna    { return $this->user('198705122015041001'); }
    private function rudi(): Pengguna     { return $this->user('199001012019031002'); }
    private function pimpinan(): Pengguna { return $this->user('197501011999031001'); }

    private function dataLaporan(array $override = []): array
    {
        $ruangan = Ruangan::where('nama_ruangan', 'Ruang 202')->firstOrFail();

        return array_merge([
            'jenis_kerusakan' => 'furnitur',
            'id_gedung'  => $ruangan->id_gedung,
            'id_ruangan' => $ruangan->id_ruangan,
            'judul'      => 'Kursi goyang',
            'deskripsi'  => 'Kaki kursi barisan depan goyang.',
            'foto'       => [UploadedFile::fake()->image('kursi.jpg', 800, 600)],
        ], $override);
    }

    /** UJI-01: laporan lengkap tersimpan, bernomor tiket unik, status Baru. */
    public function test_uji01_kirim_laporan_lengkap(): void
    {
        $res = $this->actingAs($this->pelapor())->post(route('laporan.store'), $this->dataLaporan());

        $l = Laporan::latest('id_laporan')->first();
        $res->assertRedirect(route('laporan.show', $l));
        $this->assertSame('baru', $l->status);
        $this->assertMatchesRegularExpression('/^TK-\d{4}$/', $l->nomor_tiket);
        $this->assertSame(1, Laporan::where('nomor_tiket', $l->nomor_tiket)->count());
        $this->assertDatabaseHas('riwayat_status', ['id_laporan' => $l->id_laporan, 'status_baru' => 'baru']);
        Storage::disk('uploads')->assertExists($l->foto()->first()->alamat_berkas);
    }

    /** UJI-02: tanpa gedung & ruangan ditolak dengan pesan kesalahan. */
    public function test_uji02_tanpa_gedung_ruangan_ditolak(): void
    {
        $jumlah = Laporan::where('sumber', 'pelaporan')->count();
        $this->actingAs($this->pelapor())
            ->from(route('laporan.create'))
            ->post(route('laporan.store'), $this->dataLaporan(['id_gedung' => '', 'id_ruangan' => '']))
            ->assertRedirect(route('laporan.create'))
            ->assertSessionHasErrors(['id_gedung' => 'Gedung wajib dipilih.', 'id_ruangan' => 'Ruangan wajib dipilih.']);
        $this->assertSame($jumlah, Laporan::where('sumber', 'pelaporan')->count());
    }

    /** UJI-03: lebih dari tiga foto ditolak. */
    public function test_uji03_lebih_dari_tiga_foto_ditolak(): void
    {
        $foto = collect(range(1, 4))->map(fn ($i) => UploadedFile::fake()->image("f{$i}.jpg"))->all();
        $this->actingAs($this->pelapor())
            ->post(route('laporan.store'), $this->dataLaporan(['foto' => $foto]))
            ->assertSessionHasErrors(['foto' => 'Maksimal 3 foto per laporan.']);
    }

    /** UJI-04: masuk dengan akun kampus & memperoleh peran sesuai data. */
    public function test_uji04_masuk_sso(): void
    {
        $this->post(route('login.proses'), ['identitas_kampus' => 'D121241073', 'password' => 'password'])
            ->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($this->pelapor());
        $this->assertSame('pelapor', auth()->user()->nama_peran);

        auth()->logout();
        $this->post(route('login.proses'), ['identitas_kampus' => '198705122015041001', 'password' => 'password']);
        $this->get(route('beranda'))->assertRedirect(route('admin.antrian.index'));

        auth()->logout();
        $this->post(route('login.proses'), ['identitas_kampus' => 'D121241073', 'password' => 'salah'])
            ->assertSessionHasErrors('identitas_kampus');
    }

    /** UJI-05: verifikasi & penugasan -> status Ditugaskan + tercatat di riwayat. */
    public function test_uji05_verifikasi_dan_tugaskan(): void
    {
        $l = Laporan::where('status', 'baru')->firstOrFail();

        $this->actingAs($this->admin())->post(route('admin.antrian.tugaskan', $l), [
            'id_teknisi' => $this->rudi()->id_pengguna, 'prioritas' => 'darurat', 'catatan' => 'Bawa tangga.',
        ])->assertRedirect(route('admin.antrian.index'));

        $l->refresh();
        $this->assertSame('ditugaskan', $l->status);
        $this->assertSame('darurat', $l->prioritas);
        $this->assertDatabaseHas('riwayat_status', ['id_laporan' => $l->id_laporan, 'status_lama' => 'baru', 'status_baru' => 'terverifikasi']);
        $this->assertDatabaseHas('riwayat_status', ['id_laporan' => $l->id_laporan, 'status_lama' => 'terverifikasi', 'status_baru' => 'ditugaskan']);
        $this->assertEquals($this->rudi()->id_pengguna, $l->penugasanAktif->id_teknisi);
        $this->assertTrue(Notifikasi::where('id_pengguna', $this->rudi()->id_pengguna)->where('id_laporan', $l->id_laporan)->exists());
    }

    /** UJI-06: peringatan indikasi duplikat beserta nomor tiket pembanding. */
    public function test_uji06_peringatan_duplikat(): void
    {
        $ac = Aset::where('kode_inventaris', 'AST-0417')->firstOrFail();
        $baru = Laporan::where('status', 'baru')->where('id_aset', $ac->id_aset)->firstOrFail();
        $pembanding = Laporan::aktif()->where('id_aset', $ac->id_aset)->where('id_laporan', '!=', $baru->id_laporan)->firstOrFail();

        $this->actingAs($this->admin())->get(route('admin.antrian.show', $baru))
            ->assertOk()
            ->assertSee('Terindikasi duplikat')
            ->assertSee('#' . $pembanding->nomor_tiket);
    }

    /** UJI-07: teknisi ubah ke Dikerjakan -> waktu tercatat & notifikasi ke pelapor. */
    public function test_uji07_teknisi_mulai_kerjakan(): void
    {
        $l = Laporan::where('status', 'ditugaskan')->whereHas('penugasanAktif', fn ($q) => $q->where('id_teknisi', $this->rudi()->id_pengguna))->firstOrFail();

        $this->actingAs($this->rudi())->post(route('tugas.progres', $l), ['status' => 'dikerjakan'])->assertRedirect();

        $this->assertSame('dikerjakan', $l->fresh()->status);
        $this->assertDatabaseHas('riwayat_status', ['id_laporan' => $l->id_laporan, 'status_baru' => 'dikerjakan', 'id_pengguna' => $this->rudi()->id_pengguna]);
        $this->assertTrue(Notifikasi::where('id_pengguna', $l->id_pengguna)->where('id_laporan', $l->id_laporan)->where('judul', 'Sedang dikerjakan')->exists());
    }

    /** UJI-08: selesai tanpa foto bukti ditolak. */
    public function test_uji08_selesai_tanpa_foto_ditolak(): void
    {
        $l = Laporan::where('status', 'dikerjakan')->with('penugasanAktif.teknisi')->firstOrFail();
        $teknisi = $l->penugasanAktif->teknisi;

        $this->actingAs($teknisi)->post(route('tugas.progres', $l), ['status' => 'selesai', 'tindakan' => 'Diperbaiki.'])
            ->assertSessionHasErrors(['foto' => 'Unggah foto bukti penyelesaian terlebih dahulu.']);
        $this->assertSame('dikerjakan', $l->fresh()->status);

        $this->actingAs($teknisi)->post(route('tugas.progres', $l), [
            'status' => 'selesai', 'tindakan' => 'Diperbaiki.', 'foto' => [UploadedFile::fake()->image('bukti.jpg')],
        ])->assertSessionHasNoErrors();
        $this->assertSame('selesai', $l->fresh()->status);
        $this->assertDatabaseHas('riwayat_perbaikan', ['id_laporan' => $l->id_laporan, 'tindakan' => 'Diperbaiki.']);
    }

    /** UJI-09: halaman pelacakan menampilkan garis waktu, teknisi, dan target. */
    public function test_uji09_halaman_pelacakan(): void
    {
        $l = Laporan::where('id_pengguna', $this->pelapor()->id_pengguna)->where('status', 'ditugaskan')->firstOrFail();

        $this->actingAs($this->pelapor())->get(route('laporan.show', $l))
            ->assertOk()
            ->assertSee('Penelusuran Status')
            ->assertSee('Ditugaskan ke teknisi')
            ->assertSee($l->penugasanAktif->teknisi->nama)
            ->assertSee('Target penyelesaian');
    }

    /** UJI-10: penilaian tersimpan & status Dinilai. */
    public function test_uji10_penilaian(): void
    {
        $l = Laporan::where('id_pengguna', $this->pelapor()->id_pengguna)->where('status', 'selesai')->firstOrFail();

        $this->actingAs($this->pelapor())->post(route('penilaian.store', $l), ['nilai' => 4, 'tag' => ['Cepat', 'Rapi'], 'ulasan' => 'Perbaikan cepat dan rapi.'])
            ->assertRedirect(route('laporan.show', $l));

        $this->assertSame('dinilai', $l->fresh()->status);
        $this->assertDatabaseHas('penilaian', ['id_laporan' => $l->id_laporan, 'nilai' => 4]);
    }

    /** UJI-11: aset baru tersimpan dan dapat dipilih pada formulir pelaporan. */
    public function test_uji11_tambah_aset(): void
    {
        $r = Ruangan::where('nama_ruangan', 'Ruang 304')->firstOrFail();

        $this->actingAs($this->admin())->post(route('admin.aset.store'), [
            'id_ruangan' => $r->id_ruangan, 'nama_aset' => 'Smart TV 55"', 'kategori' => 'lainnya',
            'kode_inventaris' => 'AST-9999', 'tahun_perolehan' => 2026, 'kondisi' => 'baik',
        ])->assertRedirect(route('admin.ruangan.show', $r));

        $this->actingAs($this->pelapor())->getJson(route('lokasi.aset', ['ruangan' => $r->id_ruangan]))
            ->assertOk()->assertJsonFragment(['kode_inventaris' => 'AST-9999']);
    }

    /** UJI-12: indikator dashboard diperbarui sesuai periode. */
    public function test_uji12_dashboard_periode(): void
    {
        $a = $this->actingAs($this->pimpinan())->get(route('dashboard', ['periode' => '7h']))->assertOk()->viewData('d');
        $b = $this->actingAs($this->pimpinan())->get(route('dashboard', ['periode' => '12b']))->assertOk()->viewData('d');

        $this->assertGreaterThan($a['total'], $b['total']);
        $this->assertArrayHasKey('respons_jam', $b);
        $this->assertArrayHasKey('kepuasan', $b);
    }

    /** UJI-13: ekspor menghasilkan berkas sesuai penyaringan. */
    public function test_uji13_ekspor(): void
    {
        $q = ['dari' => now()->subMonths(6)->toDateString(), 'sampai' => now()->toDateString()];

        $this->actingAs($this->pimpinan())->get(route('ekspor.unduh', $q + ['format' => 'pdf']))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->pimpinan())->get(route('ekspor.unduh', $q + ['format' => 'excel']))
            ->assertOk()->assertDownload();

        $semua = $this->actingAs($this->pimpinan())->getJson(route('ekspor.hitung', $q))->json('jumlah');
        $tuntas = $this->actingAs($this->pimpinan())->getJson(route('ekspor.hitung', $q + ['status' => 'dinilai']))->json('jumlah');
        $this->assertGreaterThan($tuntas, $semua);
    }

    /** UJI-14: jadwal preventif membentuk tugas otomatis pada tanggalnya. */
    public function test_uji14_jadwal_preventif(): void
    {
        $aset = Aset::where('kode_inventaris', 'AST-0522')->firstOrFail();

        $this->actingAs($this->admin())->post(route('jadwal.store'), [
            'id_aset' => $aset->id_aset, 'id_teknisi' => $this->rudi()->id_pengguna, 'judul' => 'Uji servis proyektor',
            'periode' => 'bulanan', 'tanggal_berikutnya' => today()->toDateString(), 'jam' => '09:00',
        ])->assertRedirect();

        $tugas = Laporan::where('judul', 'Uji servis proyektor')->where('sumber', 'preventif')->first();
        $this->assertNotNull($tugas);
        $this->assertSame('ditugaskan', $tugas->status);
        $this->assertEquals($this->rudi()->id_pengguna, $tugas->penugasanAktif->id_teknisi);
        $this->assertTrue(JadwalPreventif::where('judul', 'Uji servis proyektor')->first()->tanggal_berikutnya->gt(today()));
    }

    /** UJI-15: pelapor membuka halaman verifikasi -> dialihkan. */
    public function test_uji15_pelapor_tidak_bisa_buka_verifikasi(): void
    {
        $this->actingAs($this->pelapor())->get(route('admin.antrian.index'))
            ->assertRedirect(route('beranda'))->assertSessionHas('error');
    }

    /** UJI-16: pelapor membuka laporan milik orang lain -> ditolak. */
    public function test_uji16_laporan_orang_lain(): void
    {
        $lain = Laporan::where('id_pengguna', '!=', $this->pelapor()->id_pengguna)->where('sumber', 'pelaporan')->firstOrFail();

        $this->actingAs($this->pelapor())->get(route('laporan.show', $lain))
            ->assertRedirect(route('laporan.index'))->assertSessionHas('error');
    }

    /** UJI-17: teknisi membuka laporan yang tidak ditugaskan kepadanya. */
    public function test_uji17_teknisi_laporan_bukan_miliknya(): void
    {
        $lain = Laporan::whereHas('penugasanAktif', fn ($q) => $q->where('id_teknisi', '!=', $this->rudi()->id_pengguna))->firstOrFail();

        $this->actingAs($this->rudi())->get(route('tugas.show', $lain))->assertRedirect(route('tugas.index'))->assertSessionHas('error');
        $this->actingAs($this->rudi())->get(route('tugas.index', ['tab' => 'semua']))->assertDontSee('#' . $lain->nomor_tiket . '<');
    }

    /** UJI-18: pimpinan tidak dapat mengubah status laporan. */
    public function test_uji18_pimpinan_hanya_baca(): void
    {
        $l = Laporan::where('status', 'baru')->firstOrFail();

        $this->actingAs($this->pimpinan())->post(route('admin.antrian.verifikasi', $l), ['aksi' => 'terverifikasi'])
            ->assertRedirect(route('beranda'));
        $this->assertSame('baru', $l->fresh()->status);
    }

    /** UJI-19: akses tanpa autentikasi dialihkan ke halaman masuk. */
    public function test_uji19_tanpa_login(): void
    {
        foreach (['beranda', 'laporan.index', 'dashboard', 'admin.antrian.index', 'tugas.index'] as $r) {
            $this->get(route($r))->assertRedirect(route('login'));
        }
    }

    /** NF-07: transisi status tidak sah ditolak. */
    public function test_transisi_tidak_sah_ditolak(): void
    {
        $l = Laporan::where('status', 'dinilai')->firstOrFail();
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(\App\Services\LaporanWorkflow::class)->ubahStatus($l, 'dikerjakan', $this->admin());
    }

    /** Sinkron antar peran: laporan baru pelapor langsung terlihat di admin & pimpinan. */
    public function test_sinkron_laporan_baru_terlihat_di_peran_lain(): void
    {
        $vAdmin = $this->actingAs($this->admin())->getJson(route('sinkron'))->assertOk()->json();
        $vPimpinan = $this->actingAs($this->pimpinan())->getJson(route('sinkron'))->json('versi');
        $vPelaporLain = $this->actingAs($this->user('D121241049'))->getJson(route('sinkron'))->json('versi');

        $this->actingAs($this->pelapor())->post(route('laporan.store'), $this->dataLaporan(['judul' => 'Laporan sinkron uji']));
        $l = Laporan::where('judul', 'like', 'Laporan sinkron uji%')->firstOrFail();

        // Admin: versi berubah, badge antrian bertambah, notifikasi masuk, muncul di antrian.
        $admin = $this->actingAs($this->admin())->getJson(route('sinkron'))->json();
        $this->assertNotSame($vAdmin['versi'], $admin['versi']);
        $this->assertSame($vAdmin['antrian'] + 1, $admin['antrian']);
        $this->assertSame($vAdmin['notif'] + 1, $admin['notif']);
        $this->actingAs($this->admin())->get(route('admin.antrian.index'))->assertSee('#' . $l->nomor_tiket);

        // Pimpinan: versi berubah, laporan muncul di daftar & dashboard (hanya baca).
        $this->assertNotSame($vPimpinan, $this->actingAs($this->pimpinan())->getJson(route('sinkron'))->json('versi'));
        $this->actingAs($this->pimpinan())->get(route('monitoring.laporan'))
            ->assertOk()->assertSee('#' . $l->nomor_tiket)->assertDontSee('Verifikasi &amp; Tugaskan', false);
        $this->actingAs($this->pimpinan())->get(route('dashboard'))->assertSee('#' . $l->nomor_tiket);
        $this->actingAs($this->pimpinan())->get(route('laporan.show', $l))->assertOk();

        // Pelapor lain tidak terpengaruh (hanya melihat laporannya sendiri).
        $this->assertSame($vPelaporLain, $this->actingAs($this->user('D121241049'))->getJson(route('sinkron'))->json('versi'));

        // Setelah ditugaskan, teknisi ikut tersinkron.
        $vTeknisi = $this->actingAs($this->rudi())->getJson(route('sinkron'))->json();
        $this->actingAs($this->admin())->post(route('admin.antrian.tugaskan', $l), ['id_teknisi' => $this->rudi()->id_pengguna, 'prioritas' => 'tinggi']);
        $tek = $this->actingAs($this->rudi())->getJson(route('sinkron'))->json();
        $this->assertNotSame($vTeknisi['versi'], $tek['versi']);
        $this->assertSame($vTeknisi['tugas'] + 1, $tek['tugas']);
        $this->actingAs($this->rudi())->get(route('tugas.index'))->assertSee('#' . $l->nomor_tiket);
    }

    /** Asap: semua halaman utama tiap peran dapat dirender. */
    public function test_semua_halaman_dapat_dibuka(): void
    {
        $laporan = Laporan::where('id_pengguna', $this->pelapor()->id_pengguna)->first();
        $aset = Aset::first();

        $this->get(route('login'))->assertOk()->assertSee('Masuk dengan Akun Kampus');

        foreach (['beranda', 'laporan.index', 'laporan.create', 'notifikasi.index', 'profil'] as $r) {
            $this->actingAs($this->pelapor())->get(route($r))->assertOk();
        }
        $this->actingAs($this->pelapor())->get(route('laporan.show', $laporan))->assertOk();

        foreach (['admin.antrian.index', 'admin.fasilitas.index', 'jadwal.index', 'jadwal.create', 'dashboard', 'ekspor.index', 'riwayat.index', 'admin.gedung.create', 'admin.ruangan.create', 'admin.aset.create'] as $r) {
            $this->actingAs($this->admin())->get(route($r))->assertOk();
        }
        $this->actingAs($this->admin())->get(route('admin.antrian.index', ['status' => 'semua', 'gedung' => 1, 'dari' => now()->subMonth()->toDateString()]))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.fasilitas.index', ['q' => 'AC']))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.fasilitas.index', ['tampil' => 'aset']))->assertOk();
        $this->actingAs($this->admin())->get(route('riwayat.show', $aset))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.ruangan.show', $aset->id_ruangan))->assertOk();
        $this->actingAs($this->admin())->get(route('jadwal.edit', JadwalPreventif::first()))->assertOk();
        foreach (Laporan::inRandomOrder()->limit(15)->get() as $l) {
            $this->actingAs($this->admin())->get(route('admin.antrian.show', $l))->assertOk();
        }

        foreach (['tugas.index', 'jadwal.index', 'riwayat.index', 'notifikasi.index'] as $r) {
            $this->actingAs($this->rudi())->get(route($r))->assertOk();
        }
        $tugas = Laporan::whereHas('penugasanAktif', fn ($q) => $q->where('id_teknisi', $this->rudi()->id_pengguna))->first();
        $this->actingAs($this->rudi())->get(route('tugas.show', $tugas))->assertOk();

        foreach (['dashboard', 'riwayat.index', 'ekspor.index', 'monitoring.laporan'] as $r) {
            $this->actingAs($this->pimpinan())->get(route($r))->assertOk();
        }
    }
}
