<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    private static function tipe(array $overrides = []): array
    {
        return array_merge([
            'id' => 1, 'id_perumahan' => 1, 'nama_tipe' => 'Tipe 36/60', 'jenis_rumah' => 'subsidi', 'jenis_rumah_label' => 'Subsidi',
            'harga' => 162000000, 'dp' => 5000000, 'cicilan' => 900000, 'luas_tanah' => 60, 'luas_bangunan' => 36,
            'kamar_tidur' => 2, 'kamar_mandi' => 1, 'spesifikasi' => '2 KT, 1 KM, Dapur, Carport', 'gambar_url' => null, 'unit_tersedia' => 3,
        ], $overrides);
    }

    private static function perumahan(array $tipe = []): array
    {
        return [
            'id' => 1, 'nama_perumahan' => 'Arkana Residence Mayangan', 'lokasi' => 'Kec. Mayangan, Probolinggo',
            'deskripsi' => 'Hunian subsidi ternyaman.', 'gambar_url' => 'https://img.test/a.jpg', 'status' => 'aktif',
            'tipe_rumah' => $tipe ?: [self::tipe()],
        ];
    }

    private function fakeCatalog(): void
    {
        Http::fake([
            'api.test/api/public/perumahan*' => self::api([self::perumahan()]),
            'api.test/api/public/filters' => self::api([
                'lokasi' => ['Kec. Mayangan, Probolinggo'],
                'jenis_rumah' => [['value' => 'subsidi', 'label' => 'Subsidi'], ['value' => 'premium', 'label' => 'Premium']],
                'harga' => ['min' => 162000000, 'max' => 162000000],
            ]),
        ]);
    }

    public function test_landing_renders_catalog_from_api(): void
    {
        $this->fakeCatalog();

        $this->get('/')
            ->assertOk()
            ->assertSee('Arkana Residence Mayangan - Tipe 36/60')
            ->assertSee('Rp 162.000.000')
            ->assertSee('900rb-an')
            ->assertSee('Kec. Mayangan, Probolinggo')
            ->assertSee('1 tipe rumah ditemukan');
    }

    public function test_landing_forwards_filters_to_api(): void
    {
        $this->fakeCatalog();

        $this->get('/?lokasi=Kec.+Mayangan%2C+Probolinggo&jenis_rumah=subsidi&max_cicilan=1000000&min_budget=')->assertOk();

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'public/perumahan')
            && $r['jenis_rumah'] === 'subsidi'
            && $r['max_cicilan'] === '1000000'
            && ! isset($r['min_budget']));
    }

    public function test_budget_is_a_dropdown_with_ranges(): void
    {
        $this->fakeCatalog();

        $this->get('/')
            ->assertOk()
            ->assertSee('id="filter-budget"', false)
            ->assertSee('Semua Budget')
            ->assertSee('Rp 200 - 300 juta')
            ->assertSee('≥ Rp 500 juta')
            ->assertDontSee('name="min_budget"', false)
            ->assertDontSee('name="max_budget"', false);
    }

    public function test_selected_budget_range_is_kept_and_sent_as_min_and_max(): void
    {
        $this->fakeCatalog();

        $this->get('/?budget=200000000-300000000')
            ->assertOk()
            ->assertSee('<option value="200000000-300000000" selected>', false);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'public/perumahan')
            && $r['min_budget'] === '200000000'
            && $r['max_budget'] === '300000000'
            && ! isset($r['budget']));
    }

    public function test_open_ended_budget_ranges_send_only_one_bound(): void
    {
        $this->fakeCatalog();

        $this->get('/?budget=0-200000000')->assertOk();
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'public/perumahan') && ($r['max_budget'] ?? null) === '200000000' && ! isset($r['min_budget']));

        $this->get('/?budget=500000000-')->assertOk();
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'public/perumahan') && ($r['min_budget'] ?? null) === '500000000' && ! isset($r['max_budget']));
    }

    public function test_unknown_budget_value_is_ignored(): void
    {
        $this->fakeCatalog();

        $this->get('/?budget=1-2')->assertOk()->assertDontSee('selected>Semua', false);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'public/perumahan')
            && ! isset($r['min_budget']) && ! isset($r['max_budget']) && ! isset($r['budget']));
    }

    public function test_landing_survives_api_outage(): void
    {
        Http::fake(['api.test/*' => fn () => throw new ConnectionException('down')]);

        $this->get('/')->assertOk()->assertSee('Katalog belum bisa dimuat');
    }

    public function test_property_detail_uses_tipe_endpoint(): void
    {
        Http::fake(['api.test/api/public/tipe-rumah/1' => self::api(self::tipe([
            'perumahan' => self::perumahan(),
            'rumah' => [
                ['id' => 1, 'kode_rumah' => 'ARM-A01-1', 'blok' => 'Blok A', 'nomor_kavling' => 'A-01', 'status' => 'terjual', 'status_label' => 'Terjual'],
                ['id' => 2, 'kode_rumah' => 'ARM-A02-1', 'blok' => 'Blok A', 'nomor_kavling' => 'A-02', 'status' => 'tersedia', 'status_label' => 'Tersedia'],
            ],
        ]))]);

        $this->get('/property/1')
            ->assertOk()
            ->assertSee('Tipe 36/60')
            ->assertSee('60 m²')
            ->assertSee('ARM-A02-1 · Tersedia')
            ->assertSee('Hunian subsidi ternyaman.');
    }

    public function test_property_detail_shows_the_code_of_each_house_on_a_shared_kavling(): void
    {
        Http::fake(['api.test/api/public/tipe-rumah/1' => self::api(self::tipe([
            'perumahan' => self::perumahan(),
            'rumah' => [
                ['id' => 1, 'kode_rumah' => 'ARM-B03-1', 'blok' => 'Blok B', 'nomor_kavling' => 'B-03', 'nomor_rumah' => 1, 'status' => 'tersedia', 'status_label' => 'Tersedia'],
                ['id' => 2, 'kode_rumah' => 'ARM-B03-2', 'blok' => 'Blok B', 'nomor_kavling' => 'B-03', 'nomor_rumah' => 2, 'status' => 'booking', 'status_label' => 'Booking'],
            ],
        ]))]);

        $this->get('/property/1')
            ->assertOk()
            ->assertSee('ARM-B03-1 · Tersedia')
            ->assertSee('ARM-B03-2 · Booking');
    }

    public function test_unknown_property_is_404(): void
    {
        Http::fake(['api.test/api/public/tipe-rumah/99' => self::api(null, 404, 'Tipe rumah not found')]);

        $this->get('/property/99')->assertNotFound();
    }

    public function test_interest_form_does_not_send_ktp(): void
    {
        Http::fake(['api.test/api/public/leads' => self::api(['id' => 10], 201)]);

        $this->from('/property/1')
            ->post('/leads', [
                'id_tipe' => 1,
                'nama_calon' => 'Budi',
                'no_telp' => '081234567890',
                'file_ktp' => UploadedFile::fake()->image('ktp.jpg'),
            ])
            ->assertRedirect('/property/1')
            ->assertSessionHas('lead_success.id_tipe', 1);

        Http::assertSent(fn (Request $r) => ! $r->isMultipart()
            && $r['nama_calon'] === 'Budi'
            && ! isset($r['file_ktp']));
    }

    public function test_public_forms_have_no_ktp_input(): void
    {
        Http::fake([
            'api.test/api/public/filters' => self::api(['lokasi' => [], 'jenis_rumah' => [], 'cicilan' => []]),
            'api.test/api/public/perumahan*' => self::api([]),
            'api.test/api/public/tipe-rumah/1' => self::api(self::tipe(['perumahan' => self::perumahan(), 'rumah' => []])),
        ]);

        $this->get('/')->assertOk()->assertDontSee('file_ktp', false)->assertDontSee('Foto KTP');
        $this->get('/property/1')->assertOk()->assertDontSee('file_ktp', false)->assertDontSee('Foto KTP');
    }

    public function test_interest_form_shows_api_validation_errors(): void
    {
        Http::fake(['api.test/api/public/leads' => self::api(['no_telp' => ['Format nomor tidak valid.']], 422, 'Validation failed')]);

        $this->from('/')
            ->post('/leads', ['id_tipe' => 1, 'nama_calon' => 'Budi', 'no_telp' => 'abc'])
            ->assertRedirect('/')
            ->assertSessionHasErrors(['no_telp' => 'Format nomor tidak valid.'])
            ->assertSessionHasInput('id_tipe', 1);
    }
}
