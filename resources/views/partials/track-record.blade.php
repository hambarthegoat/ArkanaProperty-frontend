{{--
    Monthly track record as grouped columns: leads in, closing, batal.
    $trackRecord: list of {bulan, label, leads, closing, batal} from the API.
    Palette validated for CVD separation; values are also in the table view.
--}}
@php
    $series = [
        'leads' => ['label' => 'Leads masuk', 'color' => '#257de0'],
        'closing' => ['label' => 'Closing', 'color' => '#00b894'],
        'batal' => ['label' => 'Batal', 'color' => '#f47230'],
    ];
    $max = max(1, collect($trackRecord)->flatMap(fn ($m) => [$m['leads'], $m['closing'], $m['batal']])->max());
    $top = $max <= 4 ? $max : (int) (ceil($max / 2) * 2);
@endphp

<div class="space-y-4" data-track-record>
    <div class="flex flex-wrap items-center gap-4 text-[11px] font-bold text-primary/60">
        @foreach ($series as $item)
            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm" style="background: {{ $item['color'] }}"></span>{{ $item['label'] }}</span>
        @endforeach
    </div>

    <div class="flex gap-3">
        <div class="flex flex-col justify-between text-[10px] font-bold text-primary/40 h-40 text-right w-5 shrink-0">
            <span>{{ $top }}</span>
            <span>{{ $top / 2 == (int) ($top / 2) ? $top / 2 : '' }}</span>
            <span>0</span>
        </div>
        <div class="flex-1 min-w-0">
            <div class="relative h-40 border-b border-border-subtle">
                <div class="absolute inset-x-0 top-0 border-t border-border-subtle"></div>
                <div class="absolute inset-x-0 top-1/2 border-t border-border-subtle"></div>
                <div class="relative h-full grid" style="grid-template-columns: repeat({{ count($trackRecord) }}, minmax(0, 1fr))">
                    @foreach ($trackRecord as $month)
                        <div class="relative group flex items-end justify-center gap-[2px] h-full cursor-default" tabindex="0">
                            @foreach ($series as $key => $item)
                                <div class="w-3 sm:w-4 rounded-t-[4px]" style="height: {{ $month[$key] > 0 ? max(2, $month[$key] / $top * 100) : 0 }}%; background: {{ $item['color'] }}"></div>
                            @endforeach
                            <div class="pointer-events-none absolute bottom-full mb-2 left-1/2 -translate-x-1/2 hidden group-hover:block group-focus:block z-10 bg-white border border-border-subtle shadow-lg rounded-xl px-3 py-2 text-[11px] whitespace-nowrap">
                                <p class="font-black text-primary mb-1">{{ $month['label'] }}</p>
                                @foreach ($series as $key => $item)
                                    <p class="flex items-center gap-1.5 text-primary/70"><span class="w-2 h-2 rounded-sm" style="background: {{ $item['color'] }}"></span>{{ $item['label'] }}: <span class="font-bold text-primary">{{ $month[$key] }}</span></p>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="grid mt-2" style="grid-template-columns: repeat({{ count($trackRecord) }}, minmax(0, 1fr))">
                @foreach ($trackRecord as $month)
                    <span class="text-center text-[10px] font-bold text-primary/50 truncate">{{ $month['label'] }}</span>
                @endforeach
            </div>
        </div>
    </div>

    <details class="text-xs">
        <summary class="cursor-pointer font-bold text-accent">Lihat tabel angka</summary>
        <table class="w-full mt-3 text-left">
            <thead>
                <tr class="text-[10px] uppercase tracking-widest text-primary/40">
                    <th class="py-1">Bulan</th>
                    @foreach ($series as $item)
                        <th class="py-1 text-right">{{ $item['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle">
                @foreach ($trackRecord as $month)
                    <tr>
                        <td class="py-1.5 font-bold text-primary">{{ $month['label'] }}</td>
                        @foreach ($series as $key => $item)
                            <td class="py-1.5 text-right text-primary/70">{{ $month[$key] }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </details>
</div>
