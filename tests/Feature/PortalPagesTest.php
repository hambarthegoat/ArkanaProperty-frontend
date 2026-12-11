<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortalPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-10-14 08:00:00');
    }

    private static function profile(array $lead = []): array
    {
        $timeline = [
            ['key' => 'pengajuan', 'judul' => 'Form Minat Dikirim', 'deskripsi' => 'Diterima.', 'selesai' => true, 'status' => 'completed', 'tanggal' => '2026-10-01T10:00:00+07:00', 'catatan' => null],
            ['key' => 'validasi', 'judul' => 'Verifikasi Bukti Transfer', 'deskripsi' => 'Diverifikasi.', 'selesai' => true, 'status' => 'completed', 'tanggal' => null, 'catatan' => 'Bukti transfer booking sudah kami terima'],
            ['key' => 'marketing', 'judul' => 'Pendampingan Marketing', 'deskripsi' => 'Didampingi.', 'selesai' => true, 'status' => 'completed', 'tanggal' => null, 'catatan' => null],
            ['key' => 'booking', 'judul' => 'Booking Unit', 'deskripsi' => 'Tanda jadi.', 'selesai' => false, 'status' => 'current', 'tanggal' => null, 'catatan' => null],
            ['key' => 'terjual', 'judul' => 'Akad & Serah Terima', 'deskripsi' => 'Akad.', 'selesai' => false, 'status' => 'upcoming', 'tanggal' => null, 'catatan' => null],
        ];

        return [
            'akun' => ['id' => 7, 'username' => '081234567890', 'role' => 'leads', 'nama' => 'Ahmad Rizky'],
            'lead' => $lead + [
                'id' => 1, 'id_tipe' => 1, 'status_progres' => 'progres', 'keterangan_status' => null, 'perumahan' => ['nama_perumahan' => 'Arkana Residence', 'lokasi' => 'Kec. Mayangan'],
                'tipe_rumah' => ['nama_tipe' => 'Tipe 36/60'],
                'rumah' => ['kode_rumah' => 'ARM-A01-1', 'blok' => 'Blok A', 'nomor_kavling' => 'A-01', 'status_label' => 'Booking', 'tipe_rumah' => ['nama_tipe' => 'Tipe 36/60']],
            ],
            'timeline' => $timeline,
        ];
    }

    private function fakePortal(bool $withMarketing = true, array $lead = []): void
    {
        Http::fake([
            'api.test/api/leads/profile' => self::api(self::profile($lead)),
            'api.test/api/leads/calendar*' => self::api([
                ['judul' => 'Konsultasi KPR', 'jenis' => 'follow_up', 'jenis_label' => 'Follow Up', 'tanggal_kegiatan' => '2026-10-10T09:00:00+07:00', 'lokasi' => null, 'deskripsi_agenda' => null, 'marketing' => ['nama' => 'Dimas']],
                ['judul' => 'Tanda Tangan Akad', 'jenis' => 'closing', 'jenis_label' => 'Closing', 'tanggal_kegiatan' => '2026-10-20T13:30:00+07:00', 'lokasi' => 'Kantor Arkana', 'deskripsi_agenda' => 'Bawa buku tabungan.', 'marketing' => ['nama' => 'Dimas']],
                ['judul' => 'Survey Lokasi', 'jenis' => 'survey', 'jenis_label' => 'Survey', 'tanggal_kegiatan' => '2026-10-15T09:00:00+07:00', 'lokasi' => 'Blok A-01', 'deskripsi_agenda' => 'Bawa bukti transfer.', 'marketing' => ['nama' => 'Dimas']],
            ]),
            'api.test/api/leads/marketing-contact' => $withMarketing
                ? self::api(['nama' => 'Dimas Marketing', 'no_wa' => '081211112222', 'wa_link' => 'https://wa.me/6281211112222'])
                : self::api(null, 404, 'No marketing has been assigned to your account yet'),
        ]);
    }

    public function test_dashboard_shows_profile_agenda_and_contact(): void
    {
        $this->fakePortal();

        $this->loginAs('leads')->get('/portal')
            ->assertOk()
            ->assertSee('Halo, Ahmad Rizky!')
            ->assertSee('Blok A · Kavling A-01 · ARM-A01-1')
            ->assertSee('Booking Unit')
            ->assertSee('https://wa.me/6281211112222')
            ->assertDontSee('data-progress-notice', false);
    }

    public function test_dashboard_lists_agenda_clearly_upcoming_first(): void
    {
        $this->fakePortal();

        $this->loginAs('leads')->get('/portal')
            ->assertOk()
            // Soonest upcoming first, then the past ones.
            ->assertSeeInOrder(['Akan Datang (2)', 'Survey Lokasi', 'Tanda Tangan Akad', 'Sudah Lewat (1)', 'Konsultasi KPR'])
            ->assertSeeInOrder(['Survey', 'Survey Lokasi', 'Kamis, 15 Oktober 2026', '09:00 WIB', 'Blok A-01', 'Bersama Dimas', 'Catatan:', 'Bawa bukti transfer.'])
            ->assertSeeInOrder(['Closing', 'Tanda Tangan Akad', 'Selasa, 20 Oktober 2026', '13:30 WIB', 'Kantor Arkana', 'Bawa buku tabungan.'])
            ->assertSee('Lokasi akan dikabarkan marketing');
    }

    public function test_dashboard_tells_consumer_the_purchase_was_cancelled(): void
    {
        $this->fakePortal(lead: ['status_progres' => 'batal', 'keterangan_status' => 'Pindah tugas ke luar kota']);

        $this->loginAs('leads')->get('/portal')->assertOk()
            ->assertSee('tercatat <span class="font-black">batal</span>: Pindah tugas ke luar kota', false)
            ->assertDontSee('Selamat!');
    }

    public function test_dashboard_congratulates_a_closed_purchase(): void
    {
        $this->fakePortal(lead: ['status_progres' => 'closing']);

        $this->loginAs('leads')->get('/portal')->assertOk()->assertSee('Selamat! Pembelian Anda sudah tercatat');
    }

    public function test_dashboard_without_assigned_marketing(): void
    {
        $this->fakePortal(withMarketing: false);

        $this->loginAs('leads')->get('/portal')->assertOk()->assertDontSee('data-contact-marketing', false);
        $this->loginAs('leads')->get('/portal/support')->assertOk()->assertSee('Marketing pendamping belum ditugaskan');
    }

    public function test_timeline_maps_api_steps(): void
    {
        $this->fakePortal();

        $this->loginAs('leads')->get('/portal/reminders')
            ->assertOk()
            ->assertSeeInOrder(['Tahap 1', 'Form Minat Dikirim', 'Tahap 2', 'Verifikasi Bukti Transfer', 'Tahap 3', 'Tahap 4', 'Booking Unit', 'Tahap 5', 'Akad & Serah Terima'])
            ->assertSee('Sedang Berjalan')
            ->assertSee('Selesai Kamis, 1 Oktober 2026')
            ->assertSee('Catatan marketing:')
            ->assertSee('Bukti transfer booking sudah kami terima')
            ->assertSee('data-lucide="arrow-down"', false)
            ->assertDontSee('sm:flex-row-reverse', false)
            ->assertSee(route('property.show', 1));
    }

    public function test_support_shows_marketing_contact(): void
    {
        $this->fakePortal();

        $this->loginAs('leads')->get('/portal/support')->assertOk()->assertSee('Dimas Marketing')->assertSee('081211112222');
    }

    public function test_marketing_cannot_open_portal(): void
    {
        $this->loginAs('marketing')->get('/portal')->assertRedirect(route('marketing.dashboard'));
    }
}
