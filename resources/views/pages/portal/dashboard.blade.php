@extends('layouts.dashboard', ['role' => 'user'])

@section('title', 'Portal Konsumen - ArkanaProperty')

@php
    use App\Support\Badge;

    $lead = $profile['lead'];
    $rumah = $lead['rumah'] ?? null;
    $progress = $lead['status_progres'] ?? 'progres';
@endphp

@section('main')
<div class="max-w-4xl mx-auto space-y-10 relative pb-24" data-portal-dashboard>
    {{-- Welcome Section --}}
    <div class="flex flex-col md:flex-row items-center gap-8 bg-white p-8 rounded-[40px] border border-border-subtle shadow-sm">
        <div class="w-24 h-24 bg-surface-soft rounded-full overflow-hidden border-2 border-accent shrink-0">
            <img src="https://api.dicebear.com/7.x/avataaars/svg?seed={{ urlencode($profile['akun']['username']) }}" alt="User" />
        </div>
        <div class="text-center md:text-left flex-grow">
            <h1 class="text-3xl font-black text-primary mb-1">Halo, {{ $profile['akun']['nama'] }}!</h1>
            <p class="text-primary/60">
                Selamat datang di portal Arkanaproperty.
                @if ($rumah)
                    Unit Anda di <span class="font-bold text-accent">{{ $rumah['blok'] ? $rumah['blok'].' · ' : '' }}Kavling {{ $rumah['nomor_kavling'] }} · {{ $rumah['kode_rumah'] }}</span> berstatus {{ strtolower($rumah['status_label']) }}.
                @elseif ($lead)
                    Anda terdaftar untuk {{ $lead['perumahan']['nama_perumahan'] ?? 'perumahan kami' }}.
                @endif
                @if ($currentStep)
                    Tahap saat ini: <span class="font-bold text-primary">{{ $currentStep['judul'] }}</span>.
                @endif
            </p>
        </div>
        <div class="hidden lg:flex gap-4">
            <div class="text-center p-4 bg-surface-soft rounded-2xl min-w-[120px]">
                <p class="text-[10px] font-bold text-primary/40 uppercase tracking-widest mb-1">Unit Type</p>
                <p class="font-black text-primary">{{ $rumah['tipe_rumah']['nama_tipe'] ?? $lead['tipe_rumah']['nama_tipe'] ?? '-' }}</p>
            </div>
        </div>
    </div>

    @if ($lead && $progress === 'closing')
        <div class="p-5 rounded-3xl bg-emerald-50 border border-emerald-100 text-emerald-700 flex items-start gap-3" data-progress-notice>
            <i data-lucide="party-popper" class="size-5 shrink-0 mt-0.5"></i>
            <p class="text-sm font-semibold">Selamat! Pembelian Anda sudah tercatat <span class="font-black">closing</span>. {{ $lead['keterangan_status'] }}</p>
        </div>
    @elseif ($lead && $progress === 'batal')
        <div class="p-5 rounded-3xl bg-red-50 border border-red-100 text-red-600 flex items-start gap-3" data-progress-notice>
            <i data-lucide="alert-circle" class="size-5 shrink-0 mt-0.5"></i>
            <p class="text-sm font-semibold">Pembelian Anda tercatat <span class="font-black">batal</span>{{ $lead['keterangan_status'] ? ': '.$lead['keterangan_status'] : '.' }} Hubungi marketing Anda jika ini tidak sesuai.</p>
        </div>
    @endif

    {{-- Agenda --}}
    <section class="space-y-6" data-portal-agenda>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-black text-primary flex items-center gap-2">
                <i data-lucide="calendar-days" class="size-5 text-accent"></i> Agenda Anda
            </h2>
            <a href="{{ route('portal.reminders') }}" class="text-xs font-bold text-accent uppercase tracking-widest hover:underline">Lihat Timeline Progres</a>
        </div>

        @if ($upcoming->isEmpty() && $past->isEmpty())
            <div class="p-8 bg-white rounded-3xl border border-border-subtle text-center text-primary/40 text-sm">
                Belum ada agenda. Marketing Anda akan menjadwalkan survey, pertemuan, atau closing di sini.
            </div>
        @endif

        @foreach ([['title' => 'Akan Datang', 'items' => $upcoming], ['title' => 'Sudah Lewat', 'items' => $past]] as $group)
            @if ($group['items']->isNotEmpty())
                <div class="space-y-3">
                    <h3 class="text-[10px] font-black text-primary/40 uppercase tracking-widest">{{ $group['title'] }} ({{ $group['items']->count() }})</h3>
                    <ul class="space-y-3">
                        @foreach ($group['items'] as $item)
                            <li class="flex gap-4 p-5 bg-white rounded-3xl border shadow-sm {{ $item['hari_ini'] ? 'border-accent' : 'border-border-subtle' }} {{ $item['lewat'] ? 'opacity-75' : '' }}" data-portal-agenda-item>
                                <div class="shrink-0 w-16 rounded-2xl flex flex-col items-center justify-center py-2 {{ $item['lewat'] ? 'bg-surface-soft text-primary/50' : 'bg-primary text-white' }}">
                                    <span class="text-2xl font-black leading-none">{{ $item['tgl'] }}</span>
                                    <span class="text-[10px] font-bold uppercase">{{ $item['bulan'] }}</span>
                                </div>
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wide {{ Badge::agenda($item['jenis']) }}">{{ $item['jenis_label'] }}</span>
                                        @if ($item['hari_ini'])
                                            <span class="px-2 py-0.5 rounded bg-accent text-white text-[10px] font-black uppercase">Hari ini</span>
                                        @elseif ($item['lewat'])
                                            <span class="text-[10px] font-bold text-primary/40 uppercase">Selesai</span>
                                        @endif
                                    </div>
                                    <p class="font-bold text-primary break-words">{{ $item['judul'] }}</p>
                                    <dl class="space-y-1 text-sm text-primary/70">
                                        <div class="flex items-start gap-2">
                                            <dt class="sr-only">Waktu</dt>
                                            <i data-lucide="clock" class="size-4 shrink-0 mt-0.5 text-primary/40"></i>
                                            <dd>{{ $item['tanggal'] }} · <span class="font-bold text-primary">{{ $item['jam'] }}</span></dd>
                                        </div>
                                        <div class="flex items-start gap-2">
                                            <dt class="sr-only">Lokasi</dt>
                                            <i data-lucide="map-pin" class="size-4 shrink-0 mt-0.5 text-primary/40"></i>
                                            <dd class="break-words">{{ $item['lokasi'] ?: 'Lokasi akan dikabarkan marketing' }}</dd>
                                        </div>
                                        @if ($item['marketing'])
                                            <div class="flex items-start gap-2">
                                                <dt class="sr-only">Marketing</dt>
                                                <i data-lucide="user" class="size-4 shrink-0 mt-0.5 text-primary/40"></i>
                                                <dd>Bersama {{ $item['marketing'] }}</dd>
                                            </div>
                                        @endif
                                    </dl>
                                    @if ($item['catatan'])
                                        <p class="text-sm text-primary/70 bg-surface-soft rounded-xl px-4 py-3 break-words"><span class="font-bold text-primary/50">Catatan:</span> {{ $item['catatan'] }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </section>

    {{-- Resource Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-primary text-white p-8 rounded-[32px] relative overflow-hidden group cursor-pointer shadow-xl">
            <div class="relative z-10">
                <i data-lucide="file-text" class="text-accent mb-4 size-8"></i>
                <h4 class="font-black text-xl mb-2">Dokumen Digital</h4>
                <p class="text-white/60 text-sm mb-6">Unduh brosur, denah unit, dan salinan berkas verifikasi Anda di sini.</p>
                <div class="inline-flex items-center gap-2 text-xs font-bold py-2 px-4 bg-white/10 rounded-full group-hover:bg-accent transition-colors">
                    Lihat Dokumen <i data-lucide="chevron-right" class="size-4"></i>
                </div>
            </div>
            <div class="absolute bottom-0 right-0 w-40 h-40 bg-white/5 rounded-full translate-y-1/2 translate-x-1/2 group-hover:scale-110 transition-transform"></div>
        </div>

        <a href="https://www.google.com/maps/search/{{ urlencode(($lead['perumahan']['nama_perumahan'] ?? 'ArkanaProperty').' '.($lead['perumahan']['lokasi'] ?? 'Probolinggo')) }}" target="_blank" rel="noopener" class="block bg-white border border-border-subtle p-8 rounded-[32px] group cursor-pointer shadow-sm hover:shadow-xl transition-all">
            <i data-lucide="map-pin" class="text-accent mb-4 size-8"></i>
            <h4 class="font-black text-xl text-primary mb-2">Lokasi Unit Anda</h4>
            <p class="text-primary/60 text-sm mb-6">{{ $lead['perumahan']['nama_perumahan'] ?? 'Perumahan' }} — {{ $lead['perumahan']['lokasi'] ?? 'Probolinggo' }}.</p>
            <div class="inline-flex items-center gap-2 text-xs font-bold py-2 px-4 bg-surface-soft text-primary rounded-full group-hover:bg-primary group-hover:text-white transition-colors">
                Buka Maps <i data-lucide="chevron-right" class="size-4"></i>
            </div>
        </a>
    </div>

    <div class="pt-10 flex items-center justify-center gap-4 text-primary/40">
        <i data-lucide="info" class="size-4"></i>
        <p class="text-[10px] font-bold uppercase tracking-widest">
            Butuh bantuan lain? Hubungi marketing agent Anda{{ $contact ? ': '.$contact['nama'] : '' }}.
        </p>
    </div>

    {{-- Floating Action Button --}}
    @if ($contact && $contact['wa_link'])
    <a href="{{ $contact['wa_link'] }}" target="_blank" rel="noopener" class="fixed bottom-10 right-10 w-16 h-16 bg-emerald-custom text-white rounded-full flex items-center justify-center shadow-2xl shadow-emerald-custom/40 z-[99] group hover:scale-110 active:scale-90 transition-transform" data-contact-marketing>
        <i data-lucide="message-circle" class="size-8"></i>
        <div class="absolute right-full mr-4 bg-white text-primary px-4 py-2 rounded-xl border border-border-subtle shadow-xl opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap text-sm font-bold pointer-events-none">
            Hubungi {{ $contact['nama'] }}
        </div>
    </a>
    @endif
</div>
@endsection
