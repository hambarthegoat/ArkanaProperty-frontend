<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ManagementPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-10-14 08:00:00');
    }

    private static function agenda(array $overrides = []): array
    {
        return array_merge([
            'id' => 5, 'judul' => 'Survey Lokasi: Bpk Ahmad', 'jenis' => 'survey', 'jenis_label' => 'Survey',
            'tanggal_kegiatan' => '2026-10-14T09:00:00+07:00', 'lokasi' => 'Blok A-01', 'deskripsi_agenda' => 'Bawa bukti transfer',
            'leads' => ['id' => 7, 'nama' => 'Ahmad Rizky'], 'marketing' => ['id' => 2, 'nama' => 'Dimas Marketing'],
        ], $overrides);
    }

    private static function lead(array $overrides = []): array
    {
        return array_merge([
            'id' => 3, 'nama_calon' => 'Budi Santoso', 'no_telp' => '081122334455', 'pesan' => 'Ingin survey',
            'sumber' => 'website', 'sumber_label' => 'Form Website',
            'status_keseriusan' => 'validated', 'status_label' => 'Tervalidasi', 'prioritas' => 'tinggi', 'prioritas_label' => 'Tinggi',
            'status_progres' => 'progres', 'status_progres_label' => 'Progres', 'keterangan_status' => null, 'tanggal_status' => null,
            'catatan' => 'Siap survey', 'has_bukti_transfer' => true, 'created_at' => '2026-10-01T09:00:00+07:00',
            'perumahan' => ['id' => 1, 'nama_perumahan' => 'Arkana Residence'], 'tipe_rumah' => ['id' => 1, 'nama_tipe' => 'Tipe 36/60'],
            'marketing' => ['id' => 2, 'nama' => 'Dimas Marketing'], 'akun_leads' => ['username' => '081122334455'],
            'rumah' => ['kode_rumah' => 'ARM-A01-1', 'status_label' => 'Booking'],
        ], $overrides);
    }

    private static function dashboard(): array
    {
        $ringkasan = ['total' => 10, 'progres' => 6, 'closing' => 3, 'batal' => 1, 'pending' => 2, 'validated' => 7, 'rejected' => 1, 'konversi' => 30.0];

        return [
            'periode' => ['from' => null, 'to' => null],
            'ringkasan' => $ringkasan,
            'unit' => ['total' => 20, 'tersedia' => 12, 'booking' => 5, 'terjual' => 3],
            'perumahan' => 3,
            'jumlah_marketing' => 2,
            'marketing' => [
                ['id' => 2, 'nama' => 'Dimas Marketing', 'username' => 'dimas', 'no_telp' => '081211112222', 'ringkasan' => ['total' => 6, 'closing' => 2, 'progres' => 3, 'batal' => 1, 'konversi' => 33.3] + $ringkasan, 'agenda_hari_ini' => 2, 'laporan' => 5],
                ['id' => 4, 'nama' => 'Santi Marketing', 'username' => 'santi', 'no_telp' => null, 'ringkasan' => ['total' => 4, 'closing' => 1, 'progres' => 3, 'batal' => 0, 'konversi' => 25.0] + $ringkasan, 'agenda_hari_ini' => 0, 'laporan' => 1],
            ],
            'track_record' => [['bulan' => '2026-10', 'label' => 'Okt 2026', 'leads' => 10, 'closing' => 3, 'batal' => 1]],
            'agenda_hari_ini' => [self::agenda()],
            'report_terbaru' => [['tanggal_report' => '2026-10-13', 'deskripsi_progres' => 'Survey Blok A', 'jenis_aktivitas' => 'survey_lokasi', 'jenis_aktivitas_label' => 'Survey Lokasi', 'marketing' => ['nama' => 'Dimas Marketing']]],
        ];
    }

    /**
     * The last page rendered has no POST form besides the logout button.
     */
    private function assertOnlyLogoutForm(TestResponse $response): void
    {
        $html = $response->getContent();

        $this->assertSame(1, substr_count($html, 'method="POST"'));
        $this->assertStringContainsString('<form method="POST" action="'.route('logout').'">', $html);
    }

    public function test_login_lands_management_on_its_dashboard(): void
    {
        Http::fake(['api.test/api/auth/login' => self::api(['token' => '3|secret', 'token_type' => 'Bearer', 'akun' => ['id' => 8, 'username' => 'manajemen', 'role' => 'management', 'nama' => 'Pimpinan']])]);

        $this->post('/login', ['username' => 'manajemen', 'password' => 'password'])
            ->assertRedirect(route('management.dashboard'));
    }

    public function test_dashboard_shows_whole_company_performance_read_only(): void
    {
        Http::fake(['api.test/api/management/dashboard*' => self::api(self::dashboard())]);

        $response = $this->loginAs('management')->get('/management?from=2026-10-01&to=2026-10-31')
            ->assertOk()
            ->assertSee('Dashboard Monitoring')
            ->assertSee('Mode monitoring (hanya lihat)')
            ->assertSeeInOrder(['Dimas Marketing', '33.3%', 'Santi Marketing', '25%'])
            ->assertSee('data-track-record', false)
            ->assertSee('Survey Lokasi: Bpk Ahmad')
            ->assertSee('Survey Blok A')
            ->assertSee(route('management.leads', ['status_progres' => 'batal']), false);

        $this->assertOnlyLogoutForm($response);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'management/dashboard') && $r['from'] === '2026-10-01' && $r['to'] === '2026-10-31');
    }

    public function test_leads_page_lists_everything_with_filters_and_no_forms(): void
    {
        Http::fake([
            'api.test/api/management/leads*' => self::api([
                self::lead(),
                self::lead(['id' => 4, 'nama_calon' => 'Rudi', 'status_progres' => 'batal', 'status_progres_label' => 'Batal', 'keterangan_status' => 'Sudah DP, pindah kota', 'tanggal_status' => '2026-10-12T10:00:00+07:00', 'has_bukti_transfer' => false]),
            ]),
            'api.test/api/management/marketing' => self::api([['id' => 2, 'nama' => 'Dimas Marketing']]),
        ]);

        $response = $this->loginAs('management')->get('/management/leads?status_progres=batal&id_marketing=2&search=ru')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Sudah DP, pindah kota')
            ->assertSee(route('management.leads.bukti-transfer', 3), false)
            ->assertSee('Belum diunggah')
            ->assertSee('<option value="2" selected>Dimas Marketing</option>', false)
            ->assertDontSee('type="file"', false);

        $this->assertOnlyLogoutForm($response);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'management/leads?')
            && $r['status_progres'] === 'batal' && $r['id_marketing'] === '2' && $r['search'] === 'ru');
    }

    public function test_bukti_transfer_proxy(): void
    {
        Http::fake(['api.test/api/management/leads/3/bukti-transfer' => Http::response('PDFDATA', 200, ['Content-Type' => 'application/pdf'])]);

        $this->loginAs('management')->get('/management/leads/3/bukti-transfer')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertSee('PDFDATA');
    }

    public function test_units_page_filters_houses_and_counts_all(): void
    {
        $tipe = fn ($perumahan) => ['id' => 1, 'nama_tipe' => 'Tipe 36/60', 'perumahan' => $perumahan];
        $arkana = ['id' => 1, 'nama_perumahan' => 'Arkana Residence'];
        $griya = ['id' => 2, 'nama_perumahan' => 'Griya Kanigaran'];

        Http::fake([
            'api.test/api/management/rumah' => self::api([
                ['id' => 10, 'kode_rumah' => 'ARM-A01-1', 'blok' => 'Blok A', 'nomor_kavling' => 'A-01', 'status' => 'booking', 'status_label' => 'Booking', 'leads' => ['id' => 3, 'nama_calon' => 'Budi Santoso'], 'tipe_rumah' => $tipe($arkana)],
                ['id' => 11, 'kode_rumah' => 'ARM-A02-1', 'blok' => 'Blok A', 'nomor_kavling' => 'A-02', 'status' => 'tersedia', 'status_label' => 'Tersedia', 'leads' => null, 'tipe_rumah' => $tipe($arkana)],
                ['id' => 12, 'kode_rumah' => 'GKN-B01-1', 'blok' => 'Blok B', 'nomor_kavling' => 'B-01', 'status' => 'terjual', 'status_label' => 'Terjual', 'leads' => ['id' => 4, 'nama_calon' => 'Rina'], 'tipe_rumah' => $tipe($griya)],
            ]),
            'api.test/api/management/perumahan' => self::api([$arkana, $griya]),
        ]);

        $this->loginAs('management')->get('/management/units?id_perumahan=1')
            ->assertOk()
            ->assertSee('ARM-A01-1')
            ->assertSee('ARM-A02-1')
            ->assertDontSee('GKN-B01-1')
            ->assertSee('Menampilkan 2 dari 3 unit');

        $this->loginAs('management')->get('/management/units?search=budi')
            ->assertOk()
            ->assertSee('ARM-A01-1')
            ->assertDontSee('ARM-A02-1');

        $this->loginAs('management')->get('/management/units?status=terjual')
            ->assertOk()
            ->assertSee('GKN-B01-1')
            ->assertDontSee('ARM-A01-1');
    }

    public function test_agenda_page_groups_days_with_marketing_and_notes(): void
    {
        Http::fake([
            'api.test/api/management/calendar*' => self::api([
                self::agenda(['id' => 6, 'judul' => 'Tanda Tangan Akad', 'jenis' => 'closing', 'jenis_label' => 'Closing', 'tanggal_kegiatan' => '2026-10-15T14:00:00+07:00', 'deskripsi_agenda' => 'Siapkan berkas']),
                self::agenda(),
            ]),
            'api.test/api/management/marketing' => self::api([['id' => 2, 'nama' => 'Dimas Marketing']]),
        ]);

        $this->loginAs('management')->get('/management/agenda')
            ->assertOk()
            ->assertSeeInOrder(['Rabu, 14 Oktober 2026', 'Hari ini', 'Survey Lokasi: Bpk Ahmad', 'Kamis, 15 Oktober 2026', '14:00', 'Tanda Tangan Akad', 'Siapkan berkas'])
            ->assertSee('Marketing:')
            ->assertSee('2 agenda');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'management/calendar') && $r['from'] === '2026-10-14' && $r['to'] === '2026-10-20');
    }

    public function test_reports_page_reuses_admin_layout_with_management_routes(): void
    {
        Http::fake([
            'api.test/api/management/reports*' => self::api([['tanggal_report' => '2026-10-13', 'created_at' => '2026-10-13T10:30:00+07:00', 'deskripsi_progres' => 'Survey Blok A', 'jenis_aktivitas' => 'survey_lokasi', 'jenis_aktivitas_label' => 'Survey Lokasi', 'marketing' => ['nama' => 'Dimas'], 'leads' => ['nama_calon' => 'Ahmad']]]),
            'api.test/api/management/marketing' => self::api([['id' => 2, 'nama' => 'Dimas']]),
        ]);

        $this->loginAs('management')->get('/management/reports')
            ->assertOk()
            ->assertSee('Survey Blok A')
            ->assertSee(route('management.reports.export'), false)
            ->assertDontSee(route('admin.reports'), false);

        $csv = $this->loginAs('management')->get('/management/reports/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Dimas,Ahmad', $csv);
    }

    public function test_every_management_route_only_reads(): void
    {
        $methods = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->getName() ?? '', 'management.'))
            ->flatMap(fn ($route) => $route->methods())
            ->unique()
            ->values()
            ->all();

        $this->assertEqualsCanonicalizing(['GET', 'HEAD'], $methods);
    }

    public function test_management_cannot_open_other_panels_and_others_cannot_open_management(): void
    {
        Http::fake();

        $this->loginAs('management')->get('/admin/leads')->assertRedirect(route('management.dashboard'));
        $this->loginAs('management')->post('/admin/leads', ['id_tipe' => 1])->assertRedirect(route('management.dashboard'));
        $this->loginAs('management')->get('/marketing')->assertRedirect(route('management.dashboard'));
        $this->loginAs('admin')->get('/management')->assertRedirect(route('admin.dashboard'));
        $this->loginAs('marketing')->get('/management/leads')->assertRedirect(route('marketing.dashboard'));
        $this->loginAs('leads')->get('/management/units')->assertRedirect(route('portal.dashboard'));

        Http::assertNothingSent();
    }
}
