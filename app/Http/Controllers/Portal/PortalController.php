<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Services\ArkanaApi;
use App\Support\Format;

class PortalController extends Controller
{
    private const STEP_ICONS = [
        'pengajuan' => 'file-text',
        'validasi' => 'shield-check',
        'marketing' => 'users',
        'booking' => 'key',
        'terjual' => 'home',
    ];

    public function __construct(private ArkanaApi $api) {}

    public function dashboard()
    {
        $profile = $this->api->get('leads/profile');

        $agenda = collect($this->api->get('leads/calendar', ['semua' => 1]))
            ->map(function ($item) {
                $at = Format::carbon($item['tanggal_kegiatan']);

                return [
                    'judul' => $item['judul'],
                    'jenis' => $item['jenis'] ?? null,
                    'jenis_label' => $item['jenis_label'] ?? 'Agenda',
                    'tanggal' => $at->isoFormat('dddd, D MMMM YYYY'),
                    'tgl' => $at->format('d'),
                    'bulan' => $at->isoFormat('MMM'),
                    'jam' => $at->format('H:i').' WIB',
                    'lokasi' => $item['lokasi'] ?? null,
                    'catatan' => $item['deskripsi_agenda'] ?? null,
                    'marketing' => $item['marketing']['nama'] ?? null,
                    'hari_ini' => $at->isToday(),
                    'lewat' => $at->isPast(),
                    'timestamp' => $at->getTimestamp(),
                ];
            });

        return view('pages.portal.dashboard', [
            'profile' => $profile,
            // Upcoming first (soonest on top), then the ones already past (latest on top).
            'upcoming' => $agenda->where('lewat', false)->sortBy('timestamp')->values(),
            'past' => $agenda->where('lewat', true)->sortByDesc('timestamp')->values(),
            'contact' => $this->contact(),
            'currentStep' => collect($profile['timeline'])->firstWhere('status', 'current'),
        ]);
    }

    public function timeline()
    {
        $profile = $this->api->get('leads/profile');

        $steps = collect($profile['timeline'])->map(fn ($step) => [
            'title' => $step['judul'],
            'desc' => $step['deskripsi'],
            'status' => $step['status'],
            'date' => $step['tanggal'] ? Format::date($step['tanggal'], 'dddd, D MMMM YYYY') : null,
            'note' => $step['catatan'] ?? null,
            'icon' => self::STEP_ICONS[$step['key']] ?? 'circle',
        ]);

        return view('pages.portal.timeline', ['steps' => $steps, 'lead' => $profile['lead']]);
    }

    public function support()
    {
        return view('pages.portal.support', ['contact' => $this->contact()]);
    }

    /**
     * Marketing contact, or null while no marketing is assigned (API 404).
     */
    private function contact(): ?array
    {
        try {
            return $this->api->get('leads/marketing-contact');
        } catch (ApiException $e) {
            if ($e->status === 404) {
                return null;
            }

            throw $e;
        }
    }
}
