<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArkanaApi;
use Illuminate\Http\Request;

class LeadsController extends Controller
{
    public function __construct(private ArkanaApi $api) {}

    public function index(Request $request)
    {
        $filters = array_filter($request->only(['status', 'status_progres', 'search']), fn ($v) => filled($v));

        return view('pages.admin.leads', [
            'leads' => $this->api->get('admin/leads', $filters),
            'stats' => $this->api->get('admin/dashboard')['leads'],
            'marketing' => $this->api->get('admin/marketing'),
            'perumahan' => $this->api->get('admin/perumahan'),
            'filters' => $filters,
        ]);
    }

    /**
     * Lead typed in by the admin (walk-in, phone, referral) for the house
     * type the admin picks; a marketing can be assigned right away.
     */
    public function store(Request $request)
    {
        $request->validate([
            'id_tipe' => 'required|integer',
            'nama_calon' => 'required|string|max:255',
            'no_telp' => 'required|string|max:20',
            'pesan' => 'nullable|string|max:2000',
            'id_marketing' => 'nullable|integer',
        ], [
            'id_tipe.required' => 'Pilih tipe rumah yang diminati.',
        ]);

        $lead = $this->api->post('admin/leads', array_filter([
            'id_tipe' => $request->integer('id_tipe'),
            'nama_calon' => $request->input('nama_calon'),
            'no_telp' => $request->input('no_telp'),
            'pesan' => $request->input('pesan'),
            'id_marketing' => $request->filled('id_marketing') ? $request->integer('id_marketing') : null,
        ], fn ($value) => $value !== null && $value !== ''));

        $message = "Lead {$lead['nama_calon']} ditambahkan untuk {$lead['tipe_rumah']['nama_tipe']} · {$lead['perumahan']['nama_perumahan']}.";
        $message .= $lead['marketing']
            ? " Ditugaskan ke {$lead['marketing']['nama']}, yang akan mengunggah bukti transfer."
            : ' Tugaskan marketing agar bukti transfer dapat diunggah.';

        return redirect()->route('admin.leads')->with('success', $message);
    }

    public function assign(Request $request, int $id)
    {
        $request->validate(['id_marketing' => 'required|integer']);

        $lead = $this->api->post("admin/leads/{$id}/assign", [
            'id_marketing' => (int) $request->input('id_marketing'),
        ]);

        return back()->with('success', "Lead {$lead['nama_calon']} ditugaskan ke {$lead['marketing']['nama']}. Marketing akan mengunggah bukti transfer.");
    }

    public function validateLead(Request $request, int $id)
    {
        $request->validate(['id_marketing' => 'nullable|integer']);

        $result = $this->api->post("admin/leads/{$id}/validate", array_filter([
            'is_valid' => true,
            'id_marketing' => $request->filled('id_marketing') ? (int) $request->input('id_marketing') : null,
        ], fn ($value) => $value !== null));

        $kredensial = $result['kredensial'];
        $message = "Lead {$result['lead']['nama_calon']} tervalidasi dan ditugaskan ke {$result['lead']['marketing']['nama']}.";
        $message .= $kredensial['akun_baru']
            ? "\nAkun portal konsumen: username {$kredensial['username']} / password {$kredensial['password']} (hanya ditampilkan sekali, kirimkan ke konsumen)."
            : "\nLead dihubungkan ke akun portal yang sudah ada ({$kredensial['username']}).";

        return back()->with('success', $message);
    }

    public function reject(int $id)
    {
        $lead = $this->api->post("admin/leads/{$id}/validate", ['is_valid' => false]);

        return back()->with('success', "Lead {$lead['nama_calon']} ditolak.");
    }

    /**
     * Streams the private transfer receipt through the frontend so the admin
     * never needs the API token in the browser.
     */
    public function buktiTransfer(int $id)
    {
        $response = $this->api->download("admin/leads/{$id}/bukti-transfer");

        return response($response->body(), 200, [
            'Content-Type' => $response->header('Content-Type') ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="bukti-transfer-'.$id.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
