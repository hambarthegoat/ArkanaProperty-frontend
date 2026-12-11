<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Services\ArkanaApi;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Leads assigned to the logged-in marketing. Each lead has its own panel
 * to upload the transfer receipt, set the sales outcome (progres / closing
 * / batal), tick the steps of the timeline the consumer sees, and keep
 * priority and notes.
 */
class LeadController extends Controller
{
    public function __construct(private ArkanaApi $api) {}

    public function index(Request $request)
    {
        $status = array_key_exists((string) $request->query('status_progres'), DashboardController::PROGRESS) ? $request->query('status_progres') : null;
        $all = collect($this->api->get('marketing/leads'));

        $leads = $all
            ->when($status, fn ($c) => $c->where('status_progres', $status))
            ->map(fn ($lead) => $lead + [
                'initials' => Format::initials($lead['nama_calon']),
                'wa' => preg_replace('/^0/', '62', $lead['no_telp']),
                'needs_bukti' => ! ($lead['has_bukti_transfer'] ?? false) && $lead['status_keseriusan'] === 'pending',
                'last_update' => Format::carbon($lead['updated_at'])->diffForHumans(),
            ])
            ->values();

        return view('pages.marketing.leads', [
            'leads' => $leads,
            'status' => $status,
            'counts' => $all->countBy('status_progres')->all() + ['total' => $all->count()],
            'needsBukti' => $all->filter(fn ($l) => ! ($l['has_bukti_transfer'] ?? false) && $l['status_keseriusan'] === 'pending')->count(),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $lead = $this->api->patch("marketing/leads/{$id}", [
            'prioritas' => $request->input('prioritas') ?: null,
            'catatan' => $request->input('catatan'),
        ]);

        return $this->backToLead($id)->with('success', "Catatan untuk {$lead['nama_calon']} disimpan.");
    }

    /**
     * Closing or batal (with a reason); batal also releases a booked house.
     */
    public function updateStatus(Request $request, int $id)
    {
        $request->validate([
            'status_progres' => ['required', Rule::in(array_keys(DashboardController::PROGRESS))],
            'keterangan_status' => 'nullable|string|max:1000|required_if:status_progres,batal',
        ], [
            'keterangan_status.required_if' => 'Alasan pembatalan wajib diisi.',
        ]);

        $result = $this->api->patch("marketing/leads/{$id}/status", [
            'status_progres' => $request->input('status_progres'),
            'keterangan_status' => $request->input('keterangan_status'),
        ]);

        $label = DashboardController::PROGRESS[$request->input('status_progres')];
        $message = "Status {$result['lead']['nama_calon']} diubah menjadi {$label}.";
        if (! empty($result['rumah_dilepas'])) {
            $message .= "\nUnit ".implode(', ', $result['rumah_dilepas']).' dilepas dan kembali tersedia.';
        }

        return $this->backToLead($id)->with('success', $message);
    }

    /**
     * Steps of the consumer timeline: done or not, date and a short note.
     */
    public function updateTimeline(Request $request, int $id)
    {
        $request->validate([
            'tahapan' => 'required|array',
            'tahapan.*.tahap' => 'required|string',
            'tahapan.*.selesai' => 'nullable|boolean',
            'tahapan.*.tanggal' => 'nullable|date_format:Y-m-d',
            'tahapan.*.catatan' => 'nullable|string|max:500',
        ]);

        $tahapan = collect($request->input('tahapan'))->map(fn ($step) => [
            'tahap' => $step['tahap'],
            'selesai' => (bool) ($step['selesai'] ?? false),
            'tanggal' => ($step['selesai'] ?? false) ? (($step['tanggal'] ?? null) ?: null) : null,
            'catatan' => ($step['catatan'] ?? null) ?: null,
        ])->values()->all();

        $lead = $this->api->put("marketing/leads/{$id}/timeline", ['tahapan' => $tahapan]);

        return $this->backToLead($id)->with('success', "Timeline {$lead['nama_calon']} diperbarui. Konsumen langsung melihat perubahannya di portal.");
    }

    /**
     * The transfer receipt is collected by the marketing the admin assigned the lead to.
     */
    public function uploadBuktiTransfer(Request $request, int $id)
    {
        $request->validate(['file_bukti_transfer' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120']);

        $lead = $this->api->postMultipart("marketing/leads/{$id}/bukti-transfer", [
            'file_bukti_transfer' => $request->file('file_bukti_transfer'),
        ]);

        return $this->backToLead($id)->with('success', "Bukti transfer {$lead['nama_calon']} berhasil diunggah. Admin dapat memvalidasi lead ini.");
    }

    /**
     * Back to the leads page with the lead's panel open again.
     */
    private function backToLead(int $id): RedirectResponse
    {
        return redirect()->to(strtok(url()->previous(), '#').'#lead-'.$id);
    }
}
