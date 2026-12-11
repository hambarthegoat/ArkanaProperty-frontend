<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Services\ArkanaApi;
use App\Support\Format;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Performance dashboard of the logged-in marketing: lead and closing
 * figures for a period, the monthly track record, leads filtered by
 * progres / closing / batal, and the agenda of a chosen day (default today).
 */
class DashboardController extends Controller
{
    public const PROGRESS = ['progres' => 'Progres', 'closing' => 'Closing', 'batal' => 'Batal'];

    public function __invoke(Request $request, ArkanaApi $api)
    {
        $period = Period::fromRequest($request);
        $status = array_key_exists((string) $request->query('status_progres'), self::PROGRESS) ? $request->query('status_progres') : null;
        $tanggal = rescue(fn () => Carbon::createFromFormat('Y-m-d', (string) $request->query('tanggal'))->toDateString(), null, false);

        $data = $api->get('marketing/dashboard', array_filter([
            ...$period,
            'status_progres' => $status,
            'tanggal' => $tanggal,
        ]));

        return view('pages.marketing.dashboard', [
            'data' => $data,
            'period' => $period,
            'status' => $status,
            'day' => Carbon::parse($data['agenda']['tanggal'])->locale('id'),
            'upcoming' => collect($data['agenda']['mendatang'])
                ->groupBy(fn ($item) => Format::carbon($item['tanggal_kegiatan'])->toDateString()),
        ]);
    }
}
