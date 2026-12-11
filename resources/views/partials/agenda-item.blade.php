{{--
    One agenda row: time, type, title, consumer, location and notes.
    $item: Kalender from the API. $showMarketing: also show who made it. $showDate: also show the date.
--}}
@php
    $at = \App\Support\Format::carbon($item['tanggal_kegiatan']);
@endphp

<div class="flex gap-4 p-4 rounded-2xl border border-border-subtle bg-white" data-agenda-item>
    <div class="shrink-0 w-16 rounded-xl bg-surface-soft flex flex-col items-center justify-center py-2 text-primary">
        @if ($showDate ?? false)
            <span class="text-[10px] font-black uppercase text-primary/50 leading-none">{{ $at->isoFormat('D MMM') }}</span>
        @else
            <span class="text-[10px] font-black uppercase text-primary/50 leading-none">Pukul</span>
        @endif
        <span class="text-base font-black leading-tight">{{ $at->format('H:i') }}</span>
    </div>
    <div class="min-w-0 flex-1 space-y-1">
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wide {{ \App\Support\Badge::agenda($item['jenis'] ?? null) }}">{{ $item['jenis_label'] ?? 'Agenda' }}</span>
            @if ($at->isPast())
                <span class="text-[10px] font-bold text-primary/40 uppercase">Sudah lewat</span>
            @endif
        </div>
        <p class="font-bold text-primary text-sm break-words">{{ $item['judul'] }}</p>
        {{-- One label/value pair per row, so long names never run into each other. --}}
        <dl class="grid grid-cols-[auto_1fr] gap-x-2 gap-y-0.5 text-xs text-primary/60">
            <dt class="font-bold text-primary/40">Konsumen:</dt><dd class="min-w-0 break-words">{{ $item['leads']['nama'] ?? '-' }}</dd>
            <dt class="font-bold text-primary/40">Lokasi:</dt><dd class="min-w-0 break-words">{{ $item['lokasi'] ?: '-' }}</dd>
            @if ($showMarketing ?? false)
                <dt class="font-bold text-primary/40">Marketing:</dt><dd class="min-w-0 break-words">{{ $item['marketing']['nama'] ?? '-' }}</dd>
            @endif
        </dl>
        @if (! empty($item['deskripsi_agenda']))
            <p class="text-xs text-primary/70 bg-surface-soft rounded-lg px-3 py-2 break-words"><span class="font-bold text-primary/50">Catatan:</span> {{ $item['deskripsi_agenda'] }}</p>
        @endif
    </div>
</div>
