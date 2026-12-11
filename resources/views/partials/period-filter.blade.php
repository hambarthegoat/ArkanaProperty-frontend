{{--
    Period filter: quick presets plus a custom from/to range.
    $route: route name, $period: ['from', 'to'], $keep: other query params to keep.
--}}
@php
    $keep = array_filter($keep ?? [], fn ($v) => $v !== null && $v !== '');
    $active = \App\Support\Period::activePreset($period);
@endphp

<div class="bg-white rounded-3xl border border-border-subtle shadow-sm p-4 flex flex-col xl:flex-row gap-4 xl:items-end justify-between" data-period-filter>
    <div class="space-y-2">
        <p class="text-[10px] font-bold text-primary/40 uppercase tracking-widest px-1">Periode lead masuk</p>
        <div class="flex flex-wrap gap-2">
            @foreach (\App\Support\Period::presets() as $key => $preset)
                <a href="{{ route($route, array_filter([...$keep, 'from' => $preset['from'], 'to' => $preset['to']])) }}"
                   class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all {{ $active === $key ? 'bg-primary text-white shadow-lg shadow-primary/20' : 'bg-surface-soft text-primary/60 hover:bg-border-subtle' }}">
                    {{ $preset['label'] }}
                </a>
            @endforeach
        </div>
    </div>
    <form method="GET" action="{{ route($route) }}" class="flex flex-col sm:flex-row gap-2 sm:items-end">
        @foreach ($keep as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}" />
        @endforeach
        <label class="space-y-1">
            <span class="block text-[10px] font-bold text-primary/40 uppercase tracking-widest px-1">Dari</span>
            <input type="date" name="from" value="{{ $period['from'] }}" class="bg-surface-soft rounded-xl px-3 py-2 text-sm font-bold outline-none" />
        </label>
        <label class="space-y-1">
            <span class="block text-[10px] font-bold text-primary/40 uppercase tracking-widest px-1">Sampai</span>
            <input type="date" name="to" value="{{ $period['to'] }}" class="bg-surface-soft rounded-xl px-3 py-2 text-sm font-bold outline-none" />
        </label>
        <button type="submit" class="flex items-center justify-center gap-2 px-4 py-2.5 bg-white border border-border-subtle rounded-xl font-bold text-xs hover:border-accent transition-colors">
            <i data-lucide="filter" class="size-4"></i> Terapkan
        </button>
    </form>
</div>
