@extends('layouts.dashboard', ['role' => 'management'])

@section('title', 'Dashboard Management - ArkanaProperty')

@php
    use App\Support\Badge;
    use App\Support\Format;
    use App\Support\Period;

    $r = $summary['ringkasan'];
    $leadTiles = [
        ['label' => 'Total Leads', 'value' => $r['total'], 'icon' => 'users', 'color' => 'text-blue-600', 'status' => null],
        ['label' => 'Progres', 'value' => $r['progres'], 'icon' => 'loader', 'color' => 'text-blue-600', 'status' => 'progres'],
        ['label' => 'Closing', 'value' => $r['closing'], 'icon' => 'check-circle-2', 'color' => 'text-emerald-custom', 'status' => 'closing'],
        ['label' => 'Batal', 'value' => $r['batal'], 'icon' => 'x-circle', 'color' => 'text-red-500', 'status' => 'batal'],
        ['label' => 'Konversi', 'value' => $r['konversi'].'%', 'icon' => 'percent', 'color' => 'text-accent', 'status' => null],
    ];
    $unitTiles = [
        ['label' => 'Total Unit', 'value' => $summary['unit']['total']],
        ['label' => 'Terjual', 'value' => $summary['unit']['terjual']],
        ['label' => 'Booking', 'value' => $summary['unit']['booking']],
        ['label' => 'Tersedia', 'value' => $summary['unit']['tersedia']],
    ];
@endphp

@section('main')
<div class="space-y-8" data-management-dashboard>
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-primary">Dashboard Monitoring</h1>
            <p class="text-primary/60">
                Ringkasan seluruh data penjualan · {{ Period::label($period) }}.
                {{ $summary['perumahan'] }} perumahan, {{ $summary['jumlah_marketing'] }} marketing aktif.
            </p>
        </div>
    </div>

    @include('partials.period-filter', ['route' => 'management.dashboard', 'period' => $period])

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        @foreach ($leadTiles as $tile)
            <a href="{{ route('management.leads', array_filter(['status_progres' => $tile['status']])) }}" class="bg-white p-5 rounded-2xl border border-border-subtle shadow-sm flex items-center gap-4 hover:border-accent transition-colors">
                <div class="p-3 rounded-xl bg-surface-soft {{ $tile['color'] }}"><i data-lucide="{{ $tile['icon'] }}" class="size-5"></i></div>
                <div>
                    <p class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">{{ $tile['label'] }}</p>
                    <p class="text-2xl font-black text-primary">{{ $tile['value'] }}</p>
                </div>
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {{-- Marketing performance --}}
        <div class="lg:col-span-2 bg-white rounded-3xl border border-border-subtle shadow-sm overflow-hidden">
            <div class="p-6 border-b border-border-subtle">
                <h3 class="font-black text-primary flex items-center gap-2"><i data-lucide="trophy" class="size-[18px] text-accent"></i> Performa Marketing</h3>
                <p class="text-xs text-primary/50 mt-1">Leads yang masuk pada periode ini per marketing, diurutkan dari closing terbanyak.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-surface-soft border-b border-border-subtle text-[10px] font-bold text-primary/40 uppercase tracking-widest">
                            <th class="px-6 py-3">Marketing</th>
                            <th class="px-3 py-3 text-right">Leads</th>
                            <th class="px-3 py-3 text-right">Progres</th>
                            <th class="px-3 py-3 text-right">Closing</th>
                            <th class="px-3 py-3 text-right">Batal</th>
                            <th class="px-3 py-3 text-right">Konversi</th>
                            <th class="px-3 py-3 text-right">Agenda Hari Ini</th>
                            <th class="px-6 py-3 text-right">Laporan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @forelse ($summary['marketing'] as $m)
                            <tr class="hover:bg-surface-soft/40" data-marketing-row>
                                <td class="px-6 py-4">
                                    <a href="{{ route('management.leads', ['id_marketing' => $m['id']]) }}" class="font-bold text-primary hover:text-accent">{{ $m['nama'] }}</a>
                                    <div class="text-[10px] text-primary/40">{{ $m['no_telp'] ?? $m['username'] }}</div>
                                </td>
                                <td class="px-3 py-4 text-right font-black text-primary">{{ $m['ringkasan']['total'] }}</td>
                                <td class="px-3 py-4 text-right text-primary/70">{{ $m['ringkasan']['progres'] }}</td>
                                <td class="px-3 py-4 text-right font-bold text-emerald-600">{{ $m['ringkasan']['closing'] }}</td>
                                <td class="px-3 py-4 text-right font-bold text-red-500">{{ $m['ringkasan']['batal'] }}</td>
                                <td class="px-3 py-4 text-right text-primary/70">{{ $m['ringkasan']['konversi'] }}%</td>
                                <td class="px-3 py-4 text-right text-primary/70">{{ $m['agenda_hari_ini'] }}</td>
                                <td class="px-6 py-4 text-right text-primary/70">{{ $m['laporan'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-6 py-10 text-center text-primary/40">Belum ada akun marketing.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Stock --}}
        <div class="bg-white rounded-3xl border border-border-subtle shadow-sm p-6 space-y-4">
            <h3 class="font-black text-primary flex items-center gap-2"><i data-lucide="home" class="size-[18px] text-accent"></i> Stok Unit</h3>
            <div class="grid grid-cols-2 gap-3">
                @foreach ($unitTiles as $tile)
                    <div class="p-4 rounded-2xl bg-surface-soft">
                        <p class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">{{ $tile['label'] }}</p>
                        <p class="text-2xl font-black text-primary">{{ $tile['value'] }}</p>
                    </div>
                @endforeach
            </div>
            <a href="{{ route('management.units') }}" class="inline-block text-accent text-xs font-bold hover:underline">Lihat semua unit</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 bg-white rounded-3xl border border-border-subtle shadow-sm p-6 space-y-4">
            <div>
                <h3 class="font-black text-primary flex items-center gap-2"><i data-lucide="bar-chart-3" class="size-[18px] text-accent"></i> Track Record 6 Bulan</h3>
                <p class="text-xs text-primary/50 mt-1">Leads masuk, closing, dan batal per bulan untuk seluruh marketing.</p>
            </div>
            @include('partials.track-record', ['trackRecord' => $summary['track_record']])
        </div>

        <div class="bg-white rounded-3xl border border-border-subtle shadow-sm p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-black text-primary flex items-center gap-2"><i data-lucide="calendar" class="size-[18px] text-accent"></i> Agenda Hari Ini</h3>
                <span class="text-xs font-bold text-primary/40">{{ now()->locale('id')->isoFormat('dddd, D MMM') }}</span>
            </div>
            <div class="space-y-3">
                @forelse ($summary['agenda_hari_ini'] as $item)
                    @include('partials.agenda-item', ['item' => $item, 'showMarketing' => true])
                @empty
                    <p class="text-xs text-primary/40">Tidak ada agenda hari ini.</p>
                @endforelse
            </div>
            <a href="{{ route('management.agenda') }}" class="inline-block text-accent text-xs font-bold hover:underline">Agenda 7 hari ke depan</a>
        </div>
    </div>

    <div class="bg-white rounded-3xl border border-border-subtle shadow-sm p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-black text-primary flex items-center gap-2"><i data-lucide="file-text" class="size-[18px] text-accent"></i> Laporan Marketing Terbaru</h3>
            <a href="{{ route('management.reports') }}" class="text-accent text-xs font-bold hover:underline">Semua laporan</a>
        </div>
        <div class="divide-y divide-border-subtle">
            @forelse ($summary['report_terbaru'] as $report)
                <div class="py-3 flex flex-col md:flex-row md:items-center gap-2 md:gap-6">
                    <div class="md:w-48 shrink-0">
                        <p class="text-sm font-bold text-primary">{{ $report['marketing']['nama'] ?? '-' }}</p>
                        <p class="text-[10px] text-primary/40">{{ Format::date($report['tanggal_report']) }}</p>
                    </div>
                    @if ($report['jenis_aktivitas'])
                        <span class="self-start md:self-center px-2 py-0.5 text-[10px] font-bold rounded {{ Badge::activity($report['jenis_aktivitas']) }}">{{ $report['jenis_aktivitas_label'] }}</span>
                    @endif
                    <p class="text-sm text-primary/60">{{ $report['deskripsi_progres'] }}</p>
                </div>
            @empty
                <p class="text-xs text-primary/40">Belum ada laporan.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
