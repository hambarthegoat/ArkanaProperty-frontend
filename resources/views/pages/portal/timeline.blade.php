@extends('layouts.dashboard', ['role' => 'user'])

@section('title', 'Timeline Progres - ArkanaProperty')

@php
    $badgeClasses = [
        'completed' => 'bg-emerald-100 text-emerald-600',
        'current' => 'bg-accent text-white',
        'upcoming' => 'bg-slate-200 text-slate-500',
    ];

    $statusLabels = ['completed' => 'Selesai', 'current' => 'Sedang Berjalan', 'upcoming' => 'Belum'];

    $iconCircleClasses = [
        'completed' => 'bg-emerald-500 text-white',
        'current' => 'bg-accent text-white ring-4 ring-accent/20',
        'upcoming' => 'bg-white text-primary/30 border-2 border-border-subtle',
    ];

    $cardClasses = [
        'completed' => 'border-border-subtle bg-white',
        'current' => 'border-accent bg-accent/5',
        'upcoming' => 'border-border-subtle bg-surface-soft/50',
    ];
@endphp

@section('main')
<div class="max-w-4xl mx-auto space-y-8">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-primary">Timeline Progres</h1>
            <p class="text-primary/60">Pantau setiap tahapan kepemilikan hunian Anda.</p>
        </div>
        @if ($lead)
            <span class="px-4 py-2 bg-white border border-border-subtle rounded-full font-bold text-xs text-primary/60">
                {{ $lead['perumahan']['nama_perumahan'] ?? '' }}{{ $lead['rumah'] ? ' · '.$lead['rumah']['kode_rumah'] : '' }}
            </span>
        @endif
    </div>

    <div class="bg-white p-6 md:p-10 rounded-[40px] border border-border-subtle shadow-sm">
        <p class="text-xs text-primary/50 mb-6">Tahapan berjalan dari atas ke bawah. Status tiap tahap diperbarui oleh marketing Anda.</p>
        <ol class="max-w-2xl" data-timeline>
            @foreach ($steps as $index => $step)
                <li class="flex gap-4 md:gap-6" data-timeline-step="{{ $step['status'] }}">
                    <div class="flex flex-col items-center shrink-0">
                        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm {{ $iconCircleClasses[$step['status']] }}">
                            <i data-lucide="{{ $step['status'] === 'completed' ? 'check' : $step['icon'] }}" class="size-5"></i>
                        </div>
                        @unless ($loop->last)
                            <div class="flex-1 flex flex-col items-center py-1 min-h-10" aria-hidden="true">
                                <span class="w-0.5 flex-1 {{ $step['status'] === 'completed' ? 'bg-emerald-400' : 'bg-border-subtle' }}"></span>
                                <i data-lucide="arrow-down" class="size-4 -mt-1 {{ $step['status'] === 'completed' ? 'text-emerald-500' : 'text-primary/30' }}"></i>
                            </div>
                        @endunless
                    </div>

                    <div class="flex-1 min-w-0 {{ $loop->last ? '' : 'pb-6' }}">
                        <div class="p-5 rounded-3xl border {{ $cardClasses[$step['status']] }}">
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <span class="text-[10px] font-black text-primary/40 uppercase tracking-widest">Tahap {{ $index + 1 }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest {{ $badgeClasses[$step['status']] }}">{{ $statusLabels[$step['status']] }}</span>
                            </div>
                            <h3 class="text-lg font-black text-primary">{{ $step['title'] }}</h3>
                            <p class="text-sm text-primary/60 leading-relaxed">{{ $step['desc'] }}</p>
                            @if ($step['date'])
                                <p class="mt-3 flex items-center gap-2 text-xs font-bold text-primary/50">
                                    <i data-lucide="calendar-check" class="size-3.5"></i> Selesai {{ $step['date'] }}
                                </p>
                            @endif
                            @if ($step['note'])
                                <p class="mt-3 text-sm text-primary/70 bg-surface-soft rounded-xl px-4 py-3 break-words"><span class="font-bold text-primary/50">Catatan marketing:</span> {{ $step['note'] }}</p>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>

    <div class="bg-primary text-white p-8 rounded-[32px] flex flex-col md:flex-row items-center gap-6">
        <div class="w-16 h-16 bg-white/10 rounded-2xl flex items-center justify-center shrink-0">
            <i data-lucide="shield-check" class="size-8 text-accent"></i>
        </div>
        <div class="flex-grow text-center md:text-left">
            <h4 class="font-black text-lg mb-1">Jaminan Kualitas Bangunan</h4>
            <p class="text-white/60 text-sm">Setiap unit Arkanaproperty melalui proses QC ketat dan memiliki garansi konstruksi selama 12 bulan setelah serah terima.</p>
        </div>
        @if ($lead && $lead['id_tipe'])
            <a href="{{ route('property.show', $lead['id_tipe']) }}" class="px-6 py-3 bg-white text-primary rounded-xl font-bold text-sm whitespace-nowrap hover:bg-accent hover:text-white transition-colors">
                Lihat Spesifikasi Teknis
            </a>
        @endif
    </div>
</div>
@endsection
