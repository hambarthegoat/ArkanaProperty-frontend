<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Controller;
use App\Services\ArkanaApi;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Management pages only read data from the API's management endpoints;
 * there are no forms that change anything.
 */
class MonitoringController extends Controller
{
    public function __construct(private ArkanaApi $api) {}

    public function leads(Request $request)
    {
        $filters = $request->only(['status', 'status_progres', 'id_marketing', 'search']);
        $leads = collect($this->api->get('management/leads', $filters));

        return view('pages.management.leads', [
            'leads' => $leads,
            'marketing' => $this->api->get('management/marketing'),
            'filters' => $filters,
        ]);
    }

    /**
     * Streams the private transfer receipt so the token never reaches the browser.
     */
    public function buktiTransfer(int $id)
    {
        $response = $this->api->download("management/leads/{$id}/bukti-transfer");

        return response($response->body(), 200, [
            'Content-Type' => $response->header('Content-Type') ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="bukti-transfer-'.$id.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function units(Request $request)
    {
        $filters = array_filter($request->only(['id_perumahan', 'status', 'search']), fn ($v) => filled($v));
        $all = collect($this->api->get('management/rumah'));
        $search = mb_strtolower((string) ($filters['search'] ?? ''));

        $rumah = $all
            ->when($filters['id_perumahan'] ?? null, fn ($c, $id) => $c->filter(fn ($r) => (string) ($r['tipe_rumah']['perumahan']['id'] ?? '') === (string) $id))
            ->when($filters['status'] ?? null, fn ($c, $status) => $c->where('status', $status))
            ->when($search !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower(implode(' ', [
                $r['kode_rumah'], $r['nomor_kavling'] ?? '', $r['blok'] ?? '', $r['leads']['nama_calon'] ?? '',
            ])), $search)))
            ->values();

        return view('pages.management.units', [
            'rumah' => $rumah,
            'perumahan' => $this->api->get('management/perumahan'),
            'filters' => $filters,
            'counts' => $all->countBy('status')->all() + ['total' => $all->count()],
        ]);
    }

    /**
     * Agenda of every marketing grouped per day; default today and the next 6 days.
     */
    public function agenda(Request $request)
    {
        $from = rescue(fn () => Carbon::createFromFormat('Y-m-d', (string) $request->query('from')), null, false) ?? now();
        $to = rescue(fn () => Carbon::createFromFormat('Y-m-d', (string) $request->query('to')), null, false) ?? $from->copy()->addDays(6);

        $agenda = collect($this->api->get('management/calendar', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'id_marketing' => $request->query('id_marketing'),
        ]));

        return view('pages.management.agenda', [
            'days' => $agenda->groupBy(fn ($item) => Format::carbon($item['tanggal_kegiatan'])->toDateString())->sortKeys(),
            'total' => $agenda->count(),
            'marketing' => $this->api->get('management/marketing'),
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'id_marketing' => $request->query('id_marketing')],
        ]);
    }

    public function reports(Request $request)
    {
        $filters = $request->only(['id_marketing', 'from', 'to']);
        $reports = collect($this->api->get('management/reports', $filters));

        return view('pages.admin.marketing-reports', [
            'panel' => 'management',
            'reports' => $reports,
            'marketing' => $this->api->get('management/marketing'),
            'filters' => $filters,
            'stats' => ReportController::stats($reports),
        ]);
    }

    public function exportReports(Request $request)
    {
        return ReportController::csv($this->api->get('management/reports', $request->only(['id_marketing', 'from', 'to'])));
    }
}
