@extends('layouts.dashboard', ['role' => 'admin'])

@section('title', 'Manajemen Leads - ArkanaProperty')

@php
    use App\Support\Badge;
    use App\Support\Format;

    $statTiles = [
        ['label' => 'Total Prospek', 'value' => $stats['total'], 'icon' => 'user-plus', 'color' => 'text-blue-600'],
        ['label' => 'Menunggu Validasi', 'value' => $stats['pending'], 'icon' => 'clock', 'color' => 'text-orange-600'],
        ['label' => 'Tervalidasi', 'value' => $stats['validated'], 'icon' => 'check-circle-2', 'color' => 'text-emerald-custom'],
        ['label' => 'Ditolak', 'value' => $stats['rejected'], 'icon' => 'ban', 'color' => 'text-red-500'],
    ];
    $progressTiles = [
        ['key' => 'progres', 'label' => 'Progres', 'value' => $stats['progres'] ?? 0],
        ['key' => 'closing', 'label' => 'Closing', 'value' => $stats['closing'] ?? 0],
        ['key' => 'batal', 'label' => 'Batal', 'value' => $stats['batal'] ?? 0],
    ];
    $currentProgress = $filters['status_progres'] ?? '';
    $tipeOptions = collect($perumahan)->flatMap(fn ($p) => collect($p['tipe_rumah'] ?? [])->map(fn ($t) => [
        'id' => $t['id'],
        'label' => $p['nama_perumahan'].' — '.$t['nama_tipe'],
        'perumahan' => $p['nama_perumahan'],
    ]))->groupBy('perumahan');

    $statuses = ['' => 'Semua', 'pending' => 'Menunggu', 'validated' => 'Tervalidasi', 'rejected' => 'Ditolak'];
    $currentStatus = $filters['status'] ?? '';
@endphp

@section('main')
<div class="space-y-6" data-leads>
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-primary">Manajemen Leads</h1>
            <p class="text-primary/60">Tambah lead manual, tugaskan marketing, validasi bukti transfer, dan pantau seluruh prospek konsumen.</p>
        </div>
        <button type="button" class="flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-xl font-bold text-xs shadow-lg shadow-primary/20 hover:scale-105 transition-all self-start" data-toggle-create>
            <i data-lucide="user-plus" class="size-4"></i> Tambah Lead
        </button>
    </div>

    <form method="POST" action="{{ route('admin.leads.store') }}" class="{{ old('nama_calon') !== null ? '' : 'hidden' }} bg-white rounded-[32px] border border-border-subtle shadow-sm p-8 space-y-6" data-create-lead>
        @csrf
        <div>
            <h3 class="font-black text-primary text-lg">Tambah Lead Manual</h3>
            <p class="text-xs text-primary/50">Untuk konsumen yang datang langsung, menelepon, atau dari referensi. Pilih tipe rumah yang diminati konsumen.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <label class="space-y-1">
                <span class="block text-[10px] font-bold text-primary/40 uppercase tracking-widest px-1">Nama calon pembeli</span>
                <input name="nama_calon" value="{{ old('nama_calon') }}" required maxlength="255" class="w-full bg-surface-soft rounded-xl p-3 font-semibold outline-none focus:ring-2 focus:ring-accent" />
            </label>
            <label class="space-y-1">
                <span class="block text-[10px] font-bold text-primary/40 uppercase tracking-widest px-1">Nomor WhatsApp</span>
                <input name="no_telp" type="tel" value="{{ old('no_telp') }}" required maxlength="20" placeholder="0812..." class="w-full bg-surface-soft rounded-xl p-3 font-semibold outline-none focus:ring-2 focus:ring-accent" />
            </label>
            <label class="space-y-1">
                <span class="block text-[10px] font-bold text-primary/40 uppercase tracking-widest px-1">Tipe rumah yang diminati</span>
                <select name="id_tipe" required class="w-full bg-surface-soft rounded-xl p-3 font-semibold outline-none focus:ring-2 focus:ring-accent">
                    <option value="">Pilih perumahan & tipe</option>
                    @foreach ($tipeOptions as $namaPerumahan => $options)
                        <optgroup label="{{ $namaPerumahan }}">
                            @foreach ($options as $option)
                                <option value="{{ $option['id'] }}" @selected((string) old('id_tipe') === (string) $option['id'])>{{ $option['label'] }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </label>
            <label class="space-y-1">
                <span class="block text-[10px] font-bold text-primary/40 uppercase tracking-widest px-1">Tugaskan marketing (opsional)</span>
                <select name="id_marketing" class="w-full bg-surface-soft rounded-xl p-3 font-semibold outline-none focus:ring-2 focus:ring-accent">
                    <option value="">Nanti saja</option>
                    @foreach ($marketing as $m)
                        <option value="{{ $m['id'] }}" @selected((string) old('id_marketing') === (string) $m['id'])>{{ $m['nama'] }}</option>
                    @endforeach
                </select>
            </label>
            <label class="space-y-1 md:col-span-2">
                <span class="block text-[10px] font-bold text-primary/40 uppercase tracking-widest px-1">Catatan / pesan konsumen</span>
                <textarea name="pesan" rows="2" maxlength="2000" class="w-full bg-surface-soft rounded-xl p-3 font-semibold outline-none focus:ring-2 focus:ring-accent">{{ old('pesan') }}</textarea>
            </label>
        </div>
        <div class="flex justify-end gap-3">
            <button type="button" class="btn-gold-outline" data-toggle-create>Batal</button>
            <button type="submit" class="btn-primary">Simpan Lead</button>
        </div>
    </form>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach ($statTiles as $stat)
            <div class="bg-white p-5 rounded-2xl border border-border-subtle shadow-sm flex items-center gap-4">
                <div class="p-3 rounded-xl bg-surface-soft {{ $stat['color'] }}">
                    <i data-lucide="{{ $stat['icon'] }}" class="size-5"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">{{ $stat['label'] }}</p>
                    <p class="text-xl font-black text-primary">{{ $stat['value'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-3 gap-4" data-progress-tiles>
        @foreach ($progressTiles as $tile)
            <a href="{{ route('admin.leads', array_filter([...$filters, 'status_progres' => $currentProgress === $tile['key'] ? null : $tile['key']])) }}"
               class="bg-white p-4 rounded-2xl border shadow-sm flex items-center justify-between gap-3 transition-colors {{ $currentProgress === $tile['key'] ? 'border-accent' : 'border-border-subtle hover:border-accent' }}">
                <span class="px-2 py-1 rounded-md text-[10px] font-black uppercase {{ Badge::progress($tile['key']) }}">{{ $tile['label'] }}</span>
                <span class="text-xl font-black text-primary">{{ $tile['value'] }}</span>
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-[32px] border border-border-subtle shadow-sm overflow-hidden">
        <div class="p-6 border-b border-border-subtle flex flex-col md:flex-row gap-4 justify-between items-center">
            <form method="GET" action="{{ route('admin.leads') }}" class="relative w-full md:w-96">
                <input type="hidden" name="status" value="{{ $currentStatus }}" />
                <input type="hidden" name="status_progres" value="{{ $currentProgress }}" />
                <i data-lucide="search" class="size-[18px] absolute left-4 top-1/2 -translate-y-1/2 text-primary/30"></i>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama atau nomor telepon..." class="w-full bg-surface-soft border-none rounded-xl py-3 pl-12 pr-4 focus:ring-2 focus:ring-accent outline-none font-medium" />
            </form>
            <div class="flex gap-2 w-full md:w-auto overflow-x-auto pb-2 md:pb-0">
                @foreach ($statuses as $value => $label)
                    <a href="{{ route('admin.leads', array_filter(['status' => $value, 'status_progres' => $currentProgress, 'search' => $filters['search'] ?? null])) }}"
                       class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all {{ $currentStatus === $value ? 'bg-primary text-white shadow-lg shadow-primary/20' : 'bg-surface-soft text-primary/60 hover:bg-border-subtle' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-surface-soft border-b border-border-subtle">
                        <th class="px-6 py-4 text-[10px] font-bold text-primary/40 uppercase tracking-widest">Konsumen</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-primary/40 uppercase tracking-widest">Minat Unit</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-primary/40 uppercase tracking-widest">Marketing</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-primary/40 uppercase tracking-widest">Validasi</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-primary/40 uppercase tracking-widest">Penjualan</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-primary/40 uppercase tracking-widest text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($leads as $lead)
                        <tr class="hover:bg-surface-soft/30 transition-colors group">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-surface-soft border border-border-subtle flex items-center justify-center font-black text-primary text-xs shrink-0">
                                        {{ Format::initials($lead['nama_calon']) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-primary group-hover:text-accent transition-colors">{{ $lead['nama_calon'] }}</div>
                                        <div class="text-[10px] text-primary/40">{{ $lead['no_telp'] }}</div>
                                        @if (($lead['sumber'] ?? null) === 'admin')
                                            <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-primary/10 text-primary text-[8px] font-black uppercase">Input Admin</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-xs font-bold text-primary/70">{{ $lead['tipe_rumah']['nama_tipe'] ?? '-' }} · {{ $lead['perumahan']['nama_perumahan'] ?? '-' }}</div>
                                <div class="text-[9px] text-primary/40 uppercase tracking-tighter">Terdaftar: {{ Format::date($lead['created_at']) }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-xs font-medium text-primary/60">{{ $lead['marketing']['nama'] ?? '-' }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded-md text-[9px] font-black uppercase tracking-tighter {{ Badge::leadStatus($lead['status_keseriusan']) }}">
                                    {{ $lead['status_label'] }}
                                </span>
                                @unless ($lead['has_bukti_transfer'])
                                    <div class="text-[9px] text-orange-500 font-bold mt-1">Bukti transfer belum ada</div>
                                @endunless
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded-md text-[9px] font-black uppercase tracking-tighter {{ Badge::progress($lead['status_progres'] ?? null) }}">{{ $lead['status_progres_label'] ?? 'Progres' }}</span>
                                @if (! empty($lead['keterangan_status']))
                                    <div class="text-[9px] text-primary/50 mt-1 max-w-40 truncate" title="{{ $lead['keterangan_status'] }}">{{ $lead['keterangan_status'] }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex justify-end gap-1">
                                    <a href="https://wa.me/{{ preg_replace('/^0/', '62', $lead['no_telp']) }}" target="_blank" rel="noopener" class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors" title="WhatsApp">
                                        <i data-lucide="message-circle" class="size-[18px]"></i>
                                    </a>
                                    <button type="button" class="p-2 text-primary/40 hover:bg-surface-soft rounded-lg transition-colors" title="Kelola" data-toggle-row="{{ $lead['id'] }}">
                                        <i data-lucide="more-horizontal" class="size-[18px]"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr class="hidden bg-surface-soft/40" data-manage-row="{{ $lead['id'] }}">
                            <td colspan="6" class="px-6 py-6">
                                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                                    <div class="space-y-2">
                                        <p class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Pesan</p>
                                        <p class="text-sm text-primary/70">{{ $lead['pesan'] ?: '-' }}</p>
                                        @if ($lead['akun_leads'])
                                            <p class="text-[10px] font-bold text-primary/40 uppercase tracking-widest pt-2">Akun Portal</p>
                                            <p class="text-sm font-bold text-primary">{{ $lead['akun_leads']['username'] }}</p>
                                        @endif
                                    </div>

                                    <div class="space-y-3">
                                        <p class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Bukti Transfer</p>
                                        @if ($lead['has_bukti_transfer'])
                                            <a href="{{ route('admin.leads.bukti-transfer', $lead['id']) }}" target="_blank" class="inline-flex items-center gap-2 text-sm font-bold text-accent hover:underline">
                                                <i data-lucide="receipt" class="size-4"></i> Lihat Bukti Transfer
                                            </a>
                                        @else
                                            <p class="text-sm text-primary/50">Belum diunggah. Bukti transfer diunggah oleh marketing.</p>
                                        @endif
                                        @if (! empty($lead['keterangan_status']))
                                            <p class="text-[10px] font-bold text-primary/40 uppercase tracking-widest pt-2">Keterangan {{ $lead['status_progres_label'] }}</p>
                                            <p class="text-sm text-primary/70">{{ $lead['keterangan_status'] }}</p>
                                        @endif
                                    </div>

                                    <div class="space-y-3">
                                        @if ($lead['status_keseriusan'] !== 'validated')
                                            @if ($lead['status_keseriusan'] === 'pending')
                                                <p class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Tugaskan Marketing</p>
                                                <form method="POST" action="{{ route('admin.leads.assign', $lead['id']) }}" class="flex gap-2">
                                                    @csrf
                                                    <select name="id_marketing" required class="w-full bg-white border border-border-subtle rounded-lg px-3 py-2 text-xs font-bold">
                                                        <option value="">Pilih marketing</option>
                                                        @foreach ($marketing as $m)
                                                            <option value="{{ $m['id'] }}" @selected(($lead['id_marketing'] ?? null) === $m['id'])>{{ $m['nama'] }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="px-3 py-2 bg-white border border-border-subtle rounded-lg text-xs font-bold hover:border-accent shrink-0">{{ ($lead['id_marketing'] ?? null) ? 'Ubah' : 'Tugaskan' }}</button>
                                                </form>
                                            @endif
                                            <p class="text-[10px] font-bold text-primary/40 uppercase tracking-widest pt-1">Validasi</p>
                                            <form method="POST" action="{{ route('admin.leads.validate', $lead['id']) }}" class="flex gap-2 items-center">
                                                @csrf
                                                <button type="submit" class="px-3 py-2 bg-emerald-custom text-white rounded-lg text-xs font-bold shrink-0" @disabled(! $lead['has_bukti_transfer'] || ! ($lead['id_marketing'] ?? null))>Validasi</button>
                                                @if (! ($lead['id_marketing'] ?? null))
                                                    <span class="text-[10px] text-orange-500 font-bold">Tugaskan marketing terlebih dahulu</span>
                                                @elseif (! $lead['has_bukti_transfer'])
                                                    <span class="text-[10px] text-orange-500 font-bold">Menunggu marketing mengunggah bukti transfer</span>
                                                @endif
                                            </form>
                                            @if ($lead['status_keseriusan'] === 'pending')
                                                <form method="POST" action="{{ route('admin.leads.reject', $lead['id']) }}" onsubmit="return confirm('Tolak lead ini?')">
                                                    @csrf
                                                    <button type="submit" class="text-xs font-bold text-red-500 hover:underline">Tolak lead</button>
                                                </form>
                                            @endif
                                        @else
                                            <p class="text-sm text-emerald-600 font-bold">Sudah divalidasi · {{ $lead['prioritas_label'] ?? 'Prioritas belum diatur' }}</p>
                                            @if ($lead['catatan'])
                                                <p class="text-xs text-primary/60">Catatan marketing: {{ $lead['catatan'] }}</p>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-12 text-center text-primary/40">Tidak ada lead yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-6 border-t border-border-subtle bg-surface-soft/30">
            <p class="text-xs text-primary/40 font-medium">Menampilkan {{ count($leads) }} dari {{ $stats['total'] }} leads</p>
        </div>
    </div>
</div>

<script>
    (function () {
        var createForm = document.querySelector('[data-create-lead]');
        document.querySelectorAll('[data-toggle-create]').forEach(function (btn) {
            btn.addEventListener('click', function () { createForm.classList.toggle('hidden'); });
        });
        document.querySelectorAll('[data-toggle-row]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var row = document.querySelector('[data-manage-row="' + btn.getAttribute('data-toggle-row') + '"]');
                row.classList.toggle('hidden');
            });
        });
    })();
</script>
@endsection
