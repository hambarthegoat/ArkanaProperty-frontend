<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Services\ArkanaApi;
use App\Support\Period;
use Illuminate\Http\Request;

/**
 * Read-only overview for management: stock, lead outcomes and the
 * performance of every marketing for the chosen period.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ArkanaApi $api)
    {
        $period = Period::fromRequest($request);

        return view('pages.management.dashboard', [
            'summary' => $api->get('management/dashboard', $period),
            'period' => $period,
        ]);
    }
}
