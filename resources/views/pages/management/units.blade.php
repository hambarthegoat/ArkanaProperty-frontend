@extends('layouts.dashboard', ['role' => 'management'])

@section('title', 'Unit Rumah - ArkanaProperty')

@php
    use App\Support\Badge;

    $tiles = [
        ['label' => 'Total Unit', 'value' => $counts['total'] ?? 0, 'status' => null],
        ['label' => 'Tersedia', 'value' => $counts['tersedia'] ?? 0, 'status' => 'tersedia'],
        ['label' => 'Booking', 'value' => $counts['booking'] ?? 0, 'status' => 'booking'],
        ['label' => 'Terjual', 'value' => $counts['terjual'] ?? 0, 'status' => 'terjual'],
    ];
@endphp

@section('main')
<div class="space-y-6" data-management-units>
    <div>
        <h1 class="text-2xl font-black text-primary">Unit Rumah</h1>
        <p class="text-primary/60">Stok seluruh unit di semua perumahan beserta pemiliknya. Halaman ini hanya untuk melihat data.</p>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach ($tiles as $tile)
            <a href="{{ route('management.units', array_filter([...$filters, 'status' => $tile['status']])) }}" class="bg-white p-5 rounded-2xl border shadow-sm hover:border-accent transition-colors {{ ($filters['status'] ?? null) === $tile['status'] ? 'border-accent' : 'border-border-subtle' }}">
                <p class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">{{ $tile['label'] }}</p>
                <p class="text-2xl font-black text-primary">{{ $tile['value'] }}</p>
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-[32px] border border-border-subtle shadow-sm overflow-hidden">
        <form method="GET" action="{{ route('management.units') }}" class="p-6 border-b border-border-subtle grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="relative md:col-span-2">
                <i data-lucide="search" class="size-[18px] absolute left-4 top-1/2 -translate-y-1/2 text-primary/30"></i>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari kode, kavling, blok, atau nama pemilik..." class="w-full bg-surface-soft border-none rounded-xl py-3 pl-12 pr-4 focus:ring-2 focus:ring-accent outline-none font-medium" />
            </div>
            <select name="id_perumahan" class="bg-surface-soft border-none rounded-xl px-4 py-3 text-sm font-bold text-primary" onchange="this.form.submit()">
                <option value="">Semua perumahan</option>
                @foreach ($perumahan as $p)
                    <option value="{{ $p['id'] }}" @selected((string) ($filters['id_perumahan'] ?? '') === (string) $p['id'])>{{ $p['nama_perumahan'] }}</option>
                @endforeach
            </select>
            <select name="status" class="bg-surface-soft border-none rounded-xl px-4 py-3 text-sm font-bold text-primary" onchange="this.form.submit()">
                <option value="">Semua status</option>
                @foreach (['tersedia' => 'Tersedia', 'booking' => 'Booking', 'terjual' => 'Terjual'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-surface-soft border-b border-border-subtle text-[10px] font-bold text-primary/40 uppercase tracking-widest">
                        <th class="px-6 py-4">Kode Unit</th>
                        <th class="px-6 py-4">Perumahan</th>
                        <th class="px-6 py-4">Tipe</th>
                        <th class="px-6 py-4">Blok / Kavling</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Pemilik</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($rumah as $unit)
                        <tr class="hover:bg-surface-soft/30" data-unit-row>
                            <td class="px-6 py-4 font-bold text-primary">{{ $unit['kode_rumah'] }}</td>
                            <td class="px-6 py-4 text-sm text-primary/70">{{ $unit['tipe_rumah']['perumahan']['nama_perumahan'] ?? '-' }}</td>
                            <td class="px-6 py-4 text-sm text-primary/70">{{ $unit['tipe_rumah']['nama_tipe'] ?? '-' }}</td>
                            <td class="px-6 py-4 text-sm text-primary/70">{{ $unit['blok'] ?? '-' }} / {{ $unit['nomor_kavling'] ?? '-' }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded-md text-[9px] font-black uppercase tracking-tighter {{ Badge::rumah($unit['status']) }}">{{ $unit['status_label'] }}</span>
                            </td>
                            <td class="px-6 py-4 text-sm text-primary/70">{{ $unit['leads']['nama_calon'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-12 text-center text-primary/40">Tidak ada unit yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-6 border-t border-border-subtle bg-surface-soft/30">
            <p class="text-xs text-primary/40 font-medium">Menampilkan {{ $rumah->count() }} dari {{ $counts['total'] ?? 0 }} unit</p>
        </div>
    </div>
</div>
@endsection
