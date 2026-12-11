@extends('layouts.dashboard', ['role' => 'marketing'])

@section('title', 'Dashboard Marketing - ArkanaProperty')

@php
    use App\Support\Badge;
    use App\Support\Format;
    use App\Support\Period;
    use Illuminate\Support\Carbon;

    $r = $data['ringkasan'];
    $tiles = [
        ['label' => 'Total Leads', 'value' => $r['total'], 'icon' => 'users', 'color' => 'text-blue-600'],
        ['label' => 'Progres', 'value' => $r['progres'], 'icon' => 'loader', 'color' => 'text-blue-600'],
        ['label' => 'Closing', 'value' => $r['closing'], 'icon' => 'check-circle-2', 'color' => 'text-emerald-custom'],
        ['label' => 'Batal', 'value' => $r['batal'], 'icon' => 'x-circle', 'color' => 'text-red-500'],
        ['label' => 'Konversi', 'value' => $r['konversi'].'%', 'icon' => 'percent', 'color' => 'text-accent'],
        ['label' => 'Laporan', 'value' => $data['laporan'], 'icon' => 'clipboard-list', 'color' => 'text-primary'],
    ];
    $tabs = ['' => 'Semua ('.$r['total'].')', 'progres' => 'Progres ('.$r['progres'].')', 'closing' => 'Closing ('.$r['closing'].')', 'batal' => 'Batal ('.$r['batal'].')'];
    $keepPeriod = array_filter($period);
@endphp

@section('main')
<div class="space-y-8" data-marketing-dashboard>
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-primary">Dashboard Performa</h1>
            <p class="text-primary/60">
                {{ Period::label($period) }} · {{ $r['total'] }} lead, {{ $r['closing'] }} closing, {{ count($data['agenda']['hari_ini']) }} agenda {{ $day->isToday() ? 'hari ini' : 'pada '.$day->isoFormat('D MMM') }}.
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('marketing.leads') }}" class="px-4 py-2 bg-white border border-border-subtle rounded-xl text-xs font-bold flex items-center gap-2 hover:border-accent">
                <i data-lucide="users" class="size-4"></i> Kelola Leads
            </a>
            <a href="{{ route('marketing.calendar') }}" class="btn-primary !py-2 !px-4 text-xs flex items-center gap-2">
                <i data-lucide="plus" class="size-4"></i> Buat Agenda
            </a>
        </div>
    </div>

    @include('partials.period-filter', ['route' => 'marketing.dashboard', 'period' => $period, 'keep' => ['status_progres' => $status]])

    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
        @foreach ($tiles as $tile)
            <div class="bg-white p-5 rounded-2xl border border-border-subtle shadow-sm flex items-center gap-3" data-stat="{{ $tile['label'] }}">
                <div class="p-3 rounded-xl bg-surface-soft {{ $tile['color'] }}"><i data-lucide="{{ $tile['icon'] }}" class="size-5"></i></div>
                <div>
                    <p class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">{{ $tile['label'] }}</p>
                    <p class="text-2xl font-black text-primary">{{ $tile['value'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-8">
        {{-- Agenda --}}
        <div class="lg:col-span-2 bg-white rounded-3xl border border-border-subtle shadow-sm p-6 space-y-5" data-agenda>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="font-black text-primary flex items-center gap-2">
                    <i data-lucide="calendar-check" class="size-[18px] text-accent"></i>
                    Agenda {{ $day->isToday() ? 'Hari Ini' : $day->isoFormat('dddd') }}
                </h3>
                <form method="GET" action="{{ route('marketing.dashboard') }}" class="flex items-center gap-2">
                    @foreach (array_filter([...$keepPeriod, 'status_progres' => $status]) as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}" />
                    @endforeach
                    <input type="date" name="tanggal" value="{{ $day->toDateString() }}" onchange="this.form.submit()" class="bg-surface-soft rounded-xl px-3 py-2 text-xs font-bold outline-none" aria-label="Pilih tanggal agenda" />
                    @unless ($day->isToday())
                        <a href="{{ route('marketing.dashboard', array_filter([...$keepPeriod, 'status_progres' => $status])) }}" class="text-[10px] font-bold text-accent hover:underline whitespace-nowrap">Hari ini</a>
                    @endunless
                </form>
            </div>
            <p class="text-xs font-bold text-primary/50">{{ $day->isoFormat('dddd, D MMMM YYYY') }} · {{ count($data['agenda']['hari_ini']) }} agenda</p>

            <div class="space-y-3">
                @forelse ($data['agenda']['hari_ini'] as $item)
                    @include('partials.agenda-item', ['item' => $item])
                @empty
                    <div class="p-6 rounded-2xl bg-surface-soft text-center text-xs text-primary/50">
                        Tidak ada agenda pada tanggal ini.
                        <a href="{{ route('marketing.calendar', ['date' => $day->toDateString(), 'month' => $day->format('Y-m')]) }}" class="block mt-2 font-bold text-accent hover:underline">Buat agenda</a>
                    </div>
                @endforelse
            </div>

            <div class="pt-5 border-t border-border-subtle space-y-4">
                <h4 class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Agenda 14 hari berikutnya</h4>
                @forelse ($upcoming as $date => $items)
                    <div class="space-y-2" data-upcoming-day="{{ $date }}">
                        <p class="text-xs font-black text-primary">{{ Carbon::parse($date)->locale('id')->isoFormat('dddd, D MMMM') }}</p>
                        @foreach ($items as $item)
                            @include('partials.agenda-item', ['item' => $item])
                        @endforeach
                    </div>
                @empty
                    <p class="text-xs text-primary/40">Belum ada agenda berikutnya.</p>
                @endforelse
            </div>
        </div>

        {{-- Track record --}}
        <div class="lg:col-span-3 space-y-8">
            <div class="bg-white rounded-3xl border border-border-subtle shadow-sm p-6 space-y-4">
                <div>
                    <h3 class="font-black text-primary flex items-center gap-2"><i data-lucide="bar-chart-3" class="size-[18px] text-accent"></i> Track Record 6 Bulan</h3>
                    <p class="text-xs text-primary/50 mt-1">Leads yang Anda tangani per bulan masuk, serta closing dan batal per bulan statusnya diubah.</p>
                </div>
                @include('partials.track-record', ['trackRecord' => $data['track_record']])
            </div>

            {{-- Leads by outcome --}}
            <div class="bg-white rounded-3xl border border-border-subtle shadow-sm overflow-hidden" data-dashboard-leads>
                <div class="p-6 border-b border-border-subtle space-y-4">
                    <h3 class="font-black text-primary flex items-center gap-2"><i data-lucide="list-filter" class="size-[18px] text-accent"></i> Leads Periode Ini</h3>
                    <div class="flex gap-2 overflow-x-auto pb-1">
                        @foreach ($tabs as $value => $label)
                            <a href="{{ route('marketing.dashboard', array_filter([...$keepPeriod, 'status_progres' => $value])) }}"
                               class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all {{ ($status ?? '') === $value ? 'bg-primary text-white shadow-lg shadow-primary/20' : 'bg-surface-soft text-primary/60 hover:bg-border-subtle' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-surface-soft border-b border-border-subtle text-[10px] font-bold text-primary/40 uppercase tracking-widest">
                                <th class="px-6 py-3">Konsumen</th>
                                <th class="px-4 py-3">Unit</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @forelse ($data['leads'] as $lead)
                                <tr data-dashboard-lead>
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-primary">{{ $lead['nama_calon'] }}</div>
                                        <div class="text-[10px] text-primary/40">Masuk {{ Format::date($lead['created_at']) }}</div>
                                    </td>
                                    <td class="px-4 py-4 text-xs text-primary/70">
                                        {{ $lead['tipe_rumah']['nama_tipe'] ?? '-' }} · {{ $lead['perumahan']['nama_perumahan'] ?? '-' }}
                                        @if ($lead['rumah'] ?? null)
                                            <div class="text-[10px] text-primary/40">{{ $lead['rumah']['kode_rumah'] }} ({{ $lead['rumah']['status_label'] }})</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 space-y-1">
                                        <span class="inline-block px-2 py-0.5 rounded text-[9px] font-black uppercase {{ Badge::progress($lead['status_progres']) }}">{{ $lead['status_progres_label'] }}</span>
                                        <span class="inline-block px-2 py-0.5 rounded text-[9px] font-black uppercase {{ Badge::leadStatus($lead['status_keseriusan']) }}">{{ $lead['status_label'] }}</span>
                                        @if ($lead['keterangan_status'])
                                            <p class="text-[10px] text-primary/50 max-w-56">{{ $lead['keterangan_status'] }}</p>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="{{ route('marketing.leads') }}#lead-{{ $lead['id'] }}" class="text-xs font-bold text-accent hover:underline">Kelola</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-10 text-center text-sm text-primary/40">Tidak ada lead pada filter ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
