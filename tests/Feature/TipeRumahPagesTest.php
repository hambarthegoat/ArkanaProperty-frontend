<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TipeRumahPagesTest extends TestCase
{
    private static function perumahan(): array
    {
        $tipe = fn (int $id, string $nama, string $jenis, int $harga) => [
            'id' => $id, 'id_perumahan' => 1, 'nama_tipe' => $nama, 'jenis_rumah' => $jenis, 'jenis_rumah_label' => ucfirst($jenis),
            'harga' => $harga, 'dp' => 5000000, 'cicilan' => 900000, 'luas_tanah' => 60, 'luas_bangunan' => 36,
            'kamar_tidur' => 2, 'kamar_mandi' => 1, 'spesifikasi' => '2 KT', 'jumlah_rumah' => 3,
        ];

        return [[
            'id' => 1, 'nama_perumahan' => 'Arkana Residence', 'lokasi' => 'Kec. Mayangan', 'deskripsi' => null,
            'gambar_url' => null, 'status' => 'aktif', 'status_label' => 'Aktif', 'harga_mulai' => 162000000,
            'unit' => ['total' => 6, 'tersedia' => 4, 'booking' => 1, 'terjual' => 1],
            'tipe_rumah' => [$tipe(1, 'Tipe 36/60', 'subsidi', 162000000), $tipe(2, 'Tipe 45/84', 'premium', 285000000)],
        ]];
    }

    public function test_project_card_lists_every_house_type_and_opens_the_type_manager(): void
    {
        Http::fake(['api.test/api/admin/perumahan' => self::api(self::perumahan())]);

        $this->loginAs('admin')->get('/admin/perumahan')
            ->assertOk()
            ->assertSee('Tipe 36/60')
            ->assertSee('Tipe 45/84')
            ->assertSee('2 tipe')
            ->assertSee('data-tipe-project', false)
            ->assertSee('data-tipe-modal', false)
            ->assertSee('data-open-project=""', false);
    }

    public function test_page_reopens_the_type_manager_of_a_project(): void
    {
        Http::fake(['api.test/api/admin/perumahan' => self::api(self::perumahan())]);

        $this->loginAs('admin')->get('/admin/perumahan?tipe=1')
            ->assertOk()
            ->assertSee('data-open-project="1"', false);
    }

    public function test_add_house_type_to_a_project(): void
    {
        Http::fake(['api.test/api/admin/perumahan/1/tipe-rumah' => self::api(['id' => 3, 'id_perumahan' => 1, 'nama_tipe' => 'Tipe 60/100'], 201)]);

        $this->loginAs('admin')
            ->post('/admin/perumahan/1/tipe', ['nama_tipe' => 'Tipe 60/100', 'jenis_rumah' => 'premium', 'harga' => '450000000', 'dp' => '45000000'])
            ->assertRedirect(route('admin.perumahan', ['tipe' => 1]))
            ->assertSessionHas('success', 'Tipe 60/100 berhasil ditambahkan.');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->isMultipart()
            && str_contains($r->url(), 'admin/perumahan/1/tipe-rumah')
            && collect($r->data())->contains(fn ($p) => $p['name'] === 'nama_tipe' && $p['contents'] === 'Tipe 60/100')
            && collect($r->data())->contains(fn ($p) => $p['name'] === 'jenis_rumah' && $p['contents'] === 'premium'));
    }

    public function test_edit_house_type_sends_put_override_and_clears_empty_fields(): void
    {
        Http::fake(['api.test/api/admin/tipe-rumah/2' => self::api(['id' => 2, 'id_perumahan' => 1, 'nama_tipe' => 'Tipe 45/90'])]);

        $this->loginAs('admin')
            ->put('/admin/tipe/2', ['nama_tipe' => 'Tipe 45/90', 'jenis_rumah' => 'premium', 'harga' => '290000000', 'dp' => ''])
            ->assertRedirect(route('admin.perumahan', ['tipe' => 1]))
            ->assertSessionHas('success', 'Tipe 45/90 berhasil diperbarui.');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_contains($r->url(), 'admin/tipe-rumah/2')
            && collect($r->data())->contains(fn ($p) => $p['name'] === '_method' && $p['contents'] === 'PUT')
            && collect($r->data())->contains(fn ($p) => $p['name'] === 'dp' && $p['contents'] === ''));
    }

    public function test_delete_house_type_and_show_api_refusal(): void
    {
        Http::fake(['api.test/api/admin/tipe-rumah/2' => self::api(null)]);

        $this->loginAs('admin')->delete('/admin/tipe/2', ['perumahan' => 1])
            ->assertRedirect(route('admin.perumahan', ['tipe' => 1]))
            ->assertSessionHas('success');

        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_contains($r->url(), 'admin/tipe-rumah/2'));
    }

    public function test_delete_house_type_refused_by_api(): void
    {
        Http::fake(['api.test/api/admin/tipe-rumah/2' => self::api(null, 422, 'Tipe 45/84 memiliki 1 rumah booking atau terjual sehingga tidak bisa dihapus.')]);

        $this->loginAs('admin')->from('/admin/perumahan?tipe=1')->delete('/admin/tipe/2', ['perumahan' => 1])
            ->assertRedirect('/admin/perumahan?tipe=1')
            ->assertSessionHasErrors(['api' => 'Tipe 45/84 memiliki 1 rumah booking atau terjual sehingga tidak bisa dihapus.']);
    }

    public function test_type_routes_are_admin_only(): void
    {
        Http::fake();

        $this->loginAs('marketing')->post('/admin/perumahan/1/tipe', ['nama_tipe' => 'X'])->assertRedirect();
        Http::assertNothingSent();
    }
}
