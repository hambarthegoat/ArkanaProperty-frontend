<?php

namespace Tests\Feature;

use App\Services\ArkanaApi;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketingPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-10-14 08:00:00');
    }

    private static function lead(array $overrides = []): array
    {
        return array_merge([
            'id' => 1, 'nama_calon' => 'Ahmad Rizky', 'no_telp' => '081234567890', 'pesan' => 'Mau survey',
            'sumber' => 'website', 'sumber_label' => 'Form Website',
            'status_keseriusan' => 'validated', 'status_label' => 'Tervalidasi', 'prioritas' => 'tinggi', 'prioritas_label' => 'Tinggi',
            'status_progres' => 'progres', 'status_progres_label' => 'Progres', 'keterangan_status' => null, 'tanggal_status' => null,
            'catatan' => 'Siap survey', 'has_bukti_transfer' => true,
            'created_at' => '2026-10-01T09:00:00+07:00', 'updated_at' => '2026-10-14T06:00:00+07:00',
            'perumahan' => ['id' => 1, 'nama_perumahan' => 'Arkana Residence'], 'tipe_rumah' => ['id' => 1, 'nama_tipe' => 'Tipe 36/60'],
            'rumah' => ['kode_rumah' => 'ARM-A01-1', 'nomor_kavling' => 'A-01', 'status' => 'booking', 'status_label' => 'Booking'],
            'timeline' => self::timeline(),
        ], $overrides);
    }

    private static function timeline(): array
    {
        $steps = [
            ['pengajuan', 'Form Minat Dikirim', true],
            ['validasi', 'Verifikasi Bukti Transfer', true],
            ['marketing', 'Pendampingan Marketing', true],
            ['booking', 'Booking Unit', false],
            ['terjual', 'Akad & Serah Terima', false],
        ];

        return collect($steps)->map(fn ($s) => [
            'key' => $s[0], 'judul' => $s[1], 'deskripsi' => 'Deskripsi '.$s[1], 'selesai' => $s[2],
            'status' => $s[2] ? 'completed' : ($s[0] === 'booking' ? 'current' : 'upcoming'),
            'tanggal' => $s[2] ? '2026-10-02T00:00:00+07:00' : null, 'catatan' => null, 'diatur_marketing' => false,
        ])->all();
    }

    private static function agenda(array $overrides = []): array
    {
        return array_merge([
            'id' => 5, 'judul' => 'Survey Lokasi: Bpk Ahmad', 'jenis' => 'survey', 'jenis_label' => 'Survey',
            'tanggal_kegiatan' => '2026-10-14T09:00:00+07:00', 'lokasi' => 'Blok A-01', 'deskripsi_agenda' => 'Bawa bukti transfer',
            'leads' => ['id' => 7, 'nama' => 'Ahmad Rizky'],
        ], $overrides);
    }

    private static function dashboard(array $overrides = []): array
    {
        return array_merge([
            'periode' => ['from' => null, 'to' => null],
            'ringkasan' => ['total' => 3, 'progres' => 1, 'closing' => 1, 'batal' => 1, 'pending' => 0, 'validated' => 3, 'rejected' => 0, 'konversi' => 33.3],
            'track_record' => [
                ['bulan' => '2026-09', 'label' => 'Sep 2026', 'leads' => 1, 'closing' => 0, 'batal' => 0],
                ['bulan' => '2026-10', 'label' => 'Okt 2026', 'leads' => 2, 'closing' => 1, 'batal' => 1],
            ],
            'laporan' => 4,
            'leads' => [
                self::lead(),
                self::lead(['id' => 2, 'nama_calon' => 'Siti Closing', 'status_progres' => 'closing', 'status_progres_label' => 'Closing']),
                self::lead(['id' => 3, 'nama_calon' => 'Rudi Batal', 'status_progres' => 'batal', 'status_progres_label' => 'Batal', 'keterangan_status' => 'Sudah DP tapi pindah kota']),
            ],
            'agenda' => [
                'tanggal' => '2026-10-14',
                'hari_ini' => [
                    self::agenda(),
                    self::agenda(['id' => 6, 'judul' => 'Tanda Tangan Akad', 'jenis' => 'closing', 'jenis_label' => 'Closing', 'tanggal_kegiatan' => '2026-10-14T14:00:00+07:00', 'deskripsi_agenda' => 'Siapkan berkas akad']),
                ],
                'mendatang' => [self::agenda(['id' => 7, 'judul' => 'Follow Up Siti', 'jenis' => 'follow_up', 'jenis_label' => 'Follow Up', 'tanggal_kegiatan' => '2026-10-16T10:00:00+07:00'])],
            ],
        ], $overrides);
    }

    public function test_dashboard_shows_performance_track_record_and_today_agenda(): void
    {
        Http::fake(['api.test/api/marketing/dashboard*' => self::api(self::dashboard())]);

        $this->loginAs('marketing')->get('/marketing')
            ->assertOk()
            ->assertSee('Dashboard Performa')
            ->assertSee('data-track-record', false)
            ->assertSee('Okt 2026')
            ->assertSee('33.3%')
            ->assertSeeInOrder(['09:00', 'Survey Lokasi: Bpk Ahmad', '14:00', 'Tanda Tangan Akad'])
            ->assertSee('Catatan:')
            ->assertSee('Siapkan berkas akad')
            ->assertSee('Follow Up Siti')
            ->assertSee('Rudi Batal')
            ->assertSee('Sudah DP tapi pindah kota')
            ->assertSee('Semua (3)')
            ->assertSee('Batal (1)');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'marketing/dashboard') && ! isset($r['from']) && ! isset($r['status_progres']));
    }

    public function test_dashboard_forwards_period_status_and_day_filters(): void
    {
        Http::fake(['api.test/api/marketing/dashboard*' => self::api(self::dashboard([
            'periode' => ['from' => '2026-10-01', 'to' => '2026-10-31'],
            'agenda' => ['tanggal' => '2026-10-20', 'hari_ini' => [], 'mendatang' => []],
        ]))]);

        $this->loginAs('marketing')->get('/marketing?from=2026-10-01&to=2026-10-31&status_progres=batal&tanggal=2026-10-20')
            ->assertOk()
            ->assertSee('Tidak ada agenda pada tanggal ini.')
            ->assertSee('Selasa, 20 Oktober 2026');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'marketing/dashboard')
            && $r['from'] === '2026-10-01' && $r['to'] === '2026-10-31'
            && $r['status_progres'] === 'batal' && $r['tanggal'] === '2026-10-20');
    }

    public function test_dashboard_ignores_invalid_filters(): void
    {
        Http::fake(['api.test/api/marketing/dashboard*' => self::api(self::dashboard())]);

        $this->loginAs('marketing')->get('/marketing?from=kemarin&status_progres=hapus&tanggal=x')->assertOk();

        Http::assertSent(fn (Request $r) => ! isset($r['from']) && ! isset($r['status_progres']) && ! isset($r['tanggal']));
    }

    public function test_leads_page_has_status_timeline_and_bukti_transfer_panels(): void
    {
        Http::fake([
            'api.test/api/marketing/leads' => self::api([
                self::lead(),
                self::lead(['id' => 4, 'nama_calon' => 'Citra Baru', 'status_keseriusan' => 'pending', 'status_label' => 'Menunggu Validasi', 'has_bukti_transfer' => false, 'prioritas' => null, 'prioritas_label' => null, 'rumah' => null]),
            ]),
        ]);

        $this->loginAs('marketing')->get('/marketing/leads')
            ->assertOk()
            ->assertSee('Citra Baru')
            ->assertSee('Menunggu Bukti Transfer')
            ->assertSee('1 menunggu bukti transfer')
            ->assertSee('action="'.route('marketing.leads.bukti-transfer.upload', 4).'"', false)
            ->assertSee('name="file_bukti_transfer"', false)
            ->assertSee('action="'.route('marketing.leads.status', 1).'"', false)
            ->assertSee('action="'.route('marketing.leads.timeline', 1).'"', false)
            ->assertDontSee('action="'.route('marketing.leads.timeline', 4).'"', false)
            ->assertSee('Timeline dapat diperbarui setelah lead divalidasi admin.')
            ->assertSee('name="tahapan[3][selesai]"', false)
            ->assertSee('unit ARM-A01-1 yang sedang dibooking akan dilepas', false)
            ->assertDontSee('KTP');
    }

    public function test_leads_page_filters_by_progress(): void
    {
        Http::fake([
            'api.test/api/marketing/leads' => self::api([
                self::lead(),
                self::lead(['id' => 3, 'nama_calon' => 'Rudi Batal', 'status_progres' => 'batal', 'status_progres_label' => 'Batal']),
            ]),
        ]);

        $this->loginAs('marketing')->get('/marketing/leads?status_progres=batal')
            ->assertOk()
            ->assertSee('Rudi Batal')
            ->assertDontSee('data-lead-card="1"', false)
            ->assertSee('Batal (1)')
            ->assertSee('Semua (2)');
    }

    public function test_update_status_sends_progress_and_reports_released_unit(): void
    {
        Http::fake(['api.test/api/marketing/leads/3/status' => self::api([
            'lead' => self::lead(['id' => 3, 'nama_calon' => 'Rudi', 'status_progres' => 'batal']),
            'rumah_dilepas' => ['ARM-A01-1'],
        ])]);

        $this->loginAs('marketing')->from('/marketing/leads')
            ->patch('/marketing/leads/3/status', ['status_progres' => 'batal', 'keterangan_status' => 'Sudah DP, batal pindah kota'])
            ->assertRedirect('/marketing/leads#lead-3')
            ->assertSessionHas('success', fn ($msg) => str_contains($msg, 'Rudi diubah menjadi Batal') && str_contains($msg, 'ARM-A01-1 dilepas'));

        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH' && str_contains($r->url(), 'marketing/leads/3/status')
            && $r['status_progres'] === 'batal' && $r['keterangan_status'] === 'Sudah DP, batal pindah kota');
    }

    public function test_batal_requires_a_reason_before_calling_the_api(): void
    {
        Http::fake();

        $this->loginAs('marketing')->from('/marketing/leads')
            ->patch('/marketing/leads/3/status', ['status_progres' => 'batal', 'keterangan_status' => ''])
            ->assertSessionHasErrors(['keterangan_status' => 'Alasan pembatalan wajib diisi.']);

        $this->loginAs('marketing')->from('/marketing/leads')
            ->patch('/marketing/leads/3/status', ['status_progres' => 'hilang'])
            ->assertSessionHasErrors('status_progres');

        Http::assertNothingSent();
    }

    public function test_closing_refused_by_api_comes_back_as_form_error(): void
    {
        Http::fake(['api.test/api/marketing/leads/4/status' => self::api(null, 422, 'Lead harus tervalidasi admin sebelum ditandai closing.')]);

        $this->loginAs('marketing')->from('/marketing/leads')
            ->patch('/marketing/leads/4/status', ['status_progres' => 'closing'])
            ->assertSessionHasErrors(['api' => 'Lead harus tervalidasi admin sebelum ditandai closing.']);
    }

    public function test_update_timeline_sends_every_step(): void
    {
        Http::fake(['api.test/api/marketing/leads/1/timeline' => self::api(self::lead())]);

        $this->loginAs('marketing')->from('/marketing/leads')
            ->put('/marketing/leads/1/timeline', ['tahapan' => [
                ['tahap' => 'pengajuan', 'selesai' => '1', 'tanggal' => '2026-10-01', 'catatan' => ''],
                ['tahap' => 'booking', 'selesai' => '1', 'tanggal' => '', 'catatan' => 'Booking fee diterima'],
                ['tahap' => 'terjual', 'selesai' => '0', 'tanggal' => '2026-10-30', 'catatan' => ''],
            ]])
            ->assertRedirect('/marketing/leads#lead-1')
            ->assertSessionHas('success', fn ($msg) => str_contains($msg, 'Timeline Ahmad Rizky diperbarui'));

        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r['tahapan'] === [
            ['tahap' => 'pengajuan', 'selesai' => true, 'tanggal' => '2026-10-01', 'catatan' => null],
            ['tahap' => 'booking', 'selesai' => true, 'tanggal' => null, 'catatan' => 'Booking fee diterima'],
            ['tahap' => 'terjual', 'selesai' => false, 'tanggal' => null, 'catatan' => null],
        ]);
    }

    public function test_upload_bukti_transfer_posts_multipart_to_marketing_endpoint(): void
    {
        Http::fake(['api.test/api/marketing/leads/4/bukti-transfer' => self::api(self::lead(['id' => 4, 'nama_calon' => 'Citra Baru']))]);

        $this->loginAs('marketing')->from('/marketing/leads')
            ->post('/marketing/leads/4/bukti-transfer', ['file_bukti_transfer' => UploadedFile::fake()->image('bukti.jpg')])
            ->assertRedirect('/marketing/leads#lead-4')
            ->assertSessionHas('success', fn ($msg) => str_contains($msg, 'Bukti transfer Citra Baru'));

        Http::assertSent(fn (Request $r) => $r->isMultipart()
            && str_contains($r->url(), 'marketing/leads/4/bukti-transfer')
            && collect($r->data())->contains(fn ($part) => $part['name'] === 'file_bukti_transfer'));
    }

    public function test_upload_bukti_transfer_validates_the_file_before_calling_the_api(): void
    {
        Http::fake();

        $this->loginAs('marketing')->from('/marketing/leads')
            ->post('/marketing/leads/4/bukti-transfer', [])
            ->assertSessionHasErrors('file_bukti_transfer');

        $this->loginAs('marketing')->from('/marketing/leads')
            ->post('/marketing/leads/4/bukti-transfer', ['file_bukti_transfer' => UploadedFile::fake()->create('x.exe', 10)])
            ->assertSessionHasErrors('file_bukti_transfer');

        Http::assertNothingSent();
    }

    public function test_lead_changes_are_marketing_only(): void
    {
        Http::fake();

        $this->loginAs('admin')
            ->post('/marketing/leads/4/bukti-transfer', ['file_bukti_transfer' => UploadedFile::fake()->image('bukti.jpg')])
            ->assertRedirect(route('admin.dashboard'));

        $this->loginAs('management')
            ->patch('/marketing/leads/4/status', ['status_progres' => 'batal', 'keterangan_status' => 'x'])
            ->assertRedirect(route('management.dashboard'));

        Http::assertNothingSent();
    }

    public function test_update_lead_notes(): void
    {
        Http::fake(['api.test/api/marketing/leads/1' => self::api(self::lead(['prioritas' => 'sedang']))]);

        $this->loginAs('marketing')->from('/marketing/leads')
            ->patch('/marketing/leads/1', ['prioritas' => 'sedang', 'catatan' => 'Follow up Jumat'])
            ->assertRedirect('/marketing/leads#lead-1')
            ->assertSessionHas('success');

        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH' && $r['prioritas'] === 'sedang' && $r['catatan'] === 'Follow up Jumat');
    }

    public function test_calendar_month_view_and_create_agenda(): void
    {
        Http::fake([
            'api.test/api/marketing/calendar*' => function (Request $r) {
                return $r->method() === 'POST' ? self::api(self::agenda(), 201) : self::api([self::agenda()]);
            },
            'api.test/api/marketing/leads' => self::api([self::lead(), self::lead(['id' => 2, 'nama_calon' => 'Budi', 'status_keseriusan' => 'rejected'])]),
        ]);

        $this->loginAs('marketing')->get('/marketing/calendar?month=2026-10&date=2026-10-14')
            ->assertOk()
            ->assertSee('Oktober 2026')
            ->assertSee('Survey Lokasi: Bpk Ahmad')
            ->assertSee('data-event-dot', false)
            ->assertDontSee('<option value="2"', false);

        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && str_contains($r->url(), 'marketing/calendar') && $r['from'] === '2026-10-01' && $r['to'] === '2026-10-31');

        $this->loginAs('marketing')
            ->post('/marketing/calendar', ['id_lead' => 1, 'judul' => 'Survey', 'jenis' => 'survey', 'tanggal' => '2026-10-20', 'jam' => '10:30', 'lokasi' => 'Blok A'])
            ->assertRedirect(route('marketing.calendar', ['month' => '2026-10', 'date' => '2026-10-20']));

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['id_lead'] === 1 && $r['tanggal_kegiatan'] === '2026-10-20 10:30:00');
    }

    public function test_reports_page_and_submit(): void
    {
        Http::fake([
            'api.test/api/marketing/leads' => self::api([self::lead()]),
            'api.test/api/marketing/reports' => function (Request $r) {
                return $r->method() === 'POST'
                    ? self::api(['id' => 9], 201)
                    : self::api([['tanggal_report' => '2026-10-13', 'jenis_aktivitas_label' => 'Survey Lokasi', 'deskripsi_progres' => 'Klien tertarik hook', 'leads' => ['nama_calon' => 'Ahmad Rizky']]]);
            },
        ]);

        $this->loginAs('marketing')->get('/marketing/reports')
            ->assertOk()
            ->assertSee('Survey Lokasi: Ahmad Rizky')
            ->assertSee('Ahmad Rizky (ARM-A01-1)');

        $this->loginAs('marketing')->from('/marketing/reports')
            ->post('/marketing/reports', ['id_lead' => 1, 'jenis_aktivitas' => 'survey_lokasi', 'deskripsi_progres' => 'Survey selesai'])
            ->assertRedirect('/marketing/reports')
            ->assertSessionHas('success');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['tanggal_report'] === '2026-10-14' && $r['id_lead'] === 1);
    }

    public function test_expired_token_redirects_to_login(): void
    {
        Http::fake(['api.test/api/*' => self::api(null, 401, 'Unauthenticated.')]);

        $this->loginAs('marketing')
            ->get('/marketing')
            ->assertRedirect(route('login'))
            ->assertSessionMissing(ArkanaApi::SESSION_TOKEN);
    }

    public function test_api_outage_renders_friendly_page(): void
    {
        Http::fake(['api.test/api/*' => fn () => throw new ConnectionException('down')]);

        $this->loginAs('marketing')->get('/marketing')->assertStatus(503)->assertSee('Server API tidak dapat dihubungi');
    }
}
