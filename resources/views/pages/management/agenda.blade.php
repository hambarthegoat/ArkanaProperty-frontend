@extends('layouts.dashboard', ['role' => 'management'])

@section('title', 'Agenda Marketing - ArkanaProperty')

@php
    use Illuminate\Support\Carbon;
@endphp

@section('main')
<div class="space-y-6" data-management-agenda>
    <div>
        <h1 class="text-2xl font-black text-primary">Agenda Marketing</h1>
        <p class="text-primary/60">Jadwal survey, follow up, dan closing seluruh marketing. Halaman ini hanya untuk melihat data.</p>
    </div>

    <form method="GET" action="{{ route('management.agenda') }}" class="bg-white rounded-2xl border border-border-subtle shadow-sm p-4 flex flex-col md:flex-row md:items-end gap-3">
        <label class="flex flex-col gap-1 text-[10px] font-bold text-primary/40 uppercase tracking-widest">
            Dari
            <input type="date" name="from" value="{{ $filters['from'] }}" class="bg-surface-soft border-none rounded-xl px-4 py-2.5 text-sm font-bold text-primary normal-case tracking-normal" />
        </label>
        <label class="flex flex-col gap-1 text-[10px] font-bold text-primary/40 uppercase tracking-widest">
            Sampai
            <input type="date" name="to" value="{{ $filters['to'] }}" class="bg-surface-soft border-none rounded-xl px-4 py-2.5 text-sm font-bold text-primary normal-case tracking-normal" />
        </label>
        <label class="flex flex-col gap-1 text-[10px] font-bold text-primary/40 uppercase tracking-widest md:w-64">
            Marketing
            <select name="id_marketing" class="bg-surface-soft border-none rounded-xl px-4 py-2.5 text-sm font-bold text-primary normal-case tracking-normal">
                <option value="">Semua marketing</option>
                @foreach ($marketing as $m)
                    <option value="{{ $m['id'] }}" @selected((string) ($filters['id_marketing'] ?? '') === (string) $m['id'])>{{ $m['nama'] }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="px-5 py-2.5 bg-primary text-white rounded-xl text-sm font-bold">Tampilkan</button>
        <span class="md:ml-auto text-xs font-bold text-primary/40">{{ $total }} agenda</span>
    </form>

    <div class="space-y-8">
        @forelse ($days as $date => $items)
            @php $day = Carbon::parse($date)->locale('id'); @endphp
            <section class="space-y-3" data-agenda-day="{{ $date }}">
                <h2 class="flex items-center gap-2 font-black text-primary">
                    <i data-lucide="calendar-days" class="size-[18px] text-accent"></i>
                    {{ $day->isoFormat('dddd, D MMMM YYYY') }}
                    @if ($day->isToday())
                        <span class="px-2 py-0.5 rounded bg-accent text-white text-[10px] font-black uppercase">Hari ini</span>
                    @endif
                    <span class="text-xs font-bold text-primary/40">· {{ count($items) }} agenda</span>
                </h2>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
                    @foreach ($items->sortBy('tanggal_kegiatan') as $item)
                        @include('partials.agenda-item', ['item' => $item, 'showMarketing' => true])
                    @endforeach
                </div>
            </section>
        @empty
            <div class="bg-white rounded-2xl border border-border-subtle p-12 text-center text-primary/40">Tidak ada agenda pada rentang tanggal ini.</div>
        @endforelse
    </div>
</div>
@endsection
