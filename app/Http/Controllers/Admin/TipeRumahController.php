<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArkanaApi;
use Illuminate\Http\Request;

/**
 * House types of a project, managed from the Kelola Perumahan page. One
 * project can have many types; after saving, the page reopens that
 * project's type list.
 */
class TipeRumahController extends Controller
{
    private const FIELDS = ['nama_tipe', 'jenis_rumah', 'harga', 'dp', 'cicilan', 'luas_tanah', 'luas_bangunan', 'kamar_tidur', 'kamar_mandi', 'spesifikasi'];

    public function __construct(private ArkanaApi $api) {}

    public function store(Request $request, int $idPerumahan)
    {
        $request->validate(['gambar' => 'nullable|image|max:5120']);

        $tipe = $this->api->postMultipart("admin/perumahan/{$idPerumahan}/tipe-rumah", [
            ...$request->only(self::FIELDS),
            'gambar' => $request->file('gambar'),
        ]);

        return redirect()->route('admin.perumahan', ['tipe' => $idPerumahan])
            ->with('success', "{$tipe['nama_tipe']} berhasil ditambahkan.");
    }

    /**
     * Multipart goes as POST with _method=PUT because PHP ignores PUT bodies.
     * Empty optional fields are sent as "" so the API clears them.
     */
    public function update(Request $request, int $id)
    {
        $request->validate(['gambar' => 'nullable|image|max:5120']);

        $fields = collect(self::FIELDS)->mapWithKeys(fn ($f) => [$f => $request->input($f) ?? ''])->all();

        $tipe = $this->api->postMultipart("admin/tipe-rumah/{$id}", [
            '_method' => 'PUT',
            ...$fields,
            'gambar' => $request->file('gambar'),
        ]);

        return redirect()->route('admin.perumahan', ['tipe' => $tipe['id_perumahan']])
            ->with('success', "{$tipe['nama_tipe']} berhasil diperbarui.");
    }

    /**
     * The API refuses types that still have booked or sold houses; that
     * message comes back as a form error.
     */
    public function destroy(Request $request, int $id)
    {
        $this->api->delete("admin/tipe-rumah/{$id}");

        return redirect()->route('admin.perumahan', array_filter(['tipe' => $request->integer('perumahan')]))
            ->with('success', 'Tipe rumah berhasil dihapus.');
    }
}
