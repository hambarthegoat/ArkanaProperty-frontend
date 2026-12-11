@extends('layouts.dashboard', ['role' => 'management'])

@section('title', 'Data Leads - ArkanaProperty')

@php
    use App\Support\Badge;
    use App\Support\Format;

    $progressTabs = ['' => 'Semua', 'progres' => 'Progres', 'closing' => 'Closing', 'batal' => 'Batal'];
    $currentProgress = $filters['status_progres'] ?? '';
    $counts = $leads->countBy('status_progres');
@endphp

@section('main')
<div class="space-y-6" data-management-leads>
    <div>
        <h1 class="text-2xl font-black text-primary">Data Leads</h1>
        <p class="text-primary/60">Seluruh prospek konsumen beserta marketing yang menangani. Halaman ini hanya untuk melihat data.</p>
    </div>

    <div class="bg-white rounded-[32px] border border-border-subtle shadow-sm overflow-hidden">
        <div class="p-6 border-b border-border-subtle space-y-4">
            <div class="flex gap-2 overflow-x-auto pb-1">
                @foreach ($progressTabs as $value => $label)
                    <a href="{{ route('management.leads', array_filter([...$filters, 'status_progres' => $value])) }}"
                       class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all {{ $currentProgress === $value ? 'bg-primary text-white shadow-lg shadow-primary/20' : 'bg-surface-soft text-primary/60 hover:bg-border-subtle' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('management.leads') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3" data-leads-filter>
                <input type="hidden" name="status_progres" value="{{ $currentProgress }}" />
                <div class="relative md:col-span-2">
                    <i data-lucide="search" class="size-[18px] absolute left-4 top-1/2 -translate-y-1/2 text-primary/30"></i>
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama atau nomor telepon..." class="w-full bg-surface-soft border-none rounded-xl py-3 pl-12 pr-4 focus:ring-2 focus:ring-accent outline-none font-medium" />
                </div>
                <select name="id_marketing" class="bg-surface-soft border-none rounded-xl px-4 py-3 text-sm font-bold text-primary" onchange="this.form.submit()">
                    <option value="">Semua marketing</option>
                    @foreach ($marketing as $m)
                        <option value="{{ $m['id'] }}" @selected((string) ($filters['id_marketing'] ?? '') === (string) $m['id'])>{{ $m['nama'] }}</option>
                    @endforeach
                </select>
                <select name="status" class="bg-surface-soft border-none rounded-xl px-4 py-3 text-sm font-bold text-primary" onchange="this.form.submit()">
                    <option value="">Semua validasi</option>
                    @foreach (['pending' => 'Menunggu', 'validated' => 'Tervalidasi', 'rejected' => 'Ditolak'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-surface-soft border-b border-border-subtle text-[10px] font-bold text-primary/40 uppercase tracking-widest">
                        <th class="px-6 py-4">Konsumen</th>
                        <th class="px-6 py-4">Minat Unit</th>
                        <th class="px-6 py-4">Marketing</th>
                        <th class="px-6 py-4">Validasi</th>
                        <th class="px-6 py-4">Status Penjualan</th>
                        <th class="px-6 py-4 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($leads as $lead)
                        <tr class="hover:bg-surface-soft/30 transition-colors" data-lead-row>
                            <td class="px-6 py-4">
                                <div class="font-bold text-primary">{{ $lead['nama_calon'] }}</div>
                                <div class="text-[10px] text-primary/40">{{ $lead['no_telp'] }} · {{ $lead['sumber_label'] ?? 'Form Website' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-xs font-bold text-primary/70">{{ $lead['tipe_rumah']['nama_tipe'] ?? '-' }} · {{ $lead['perumahan']['nama_perumahan'] ?? '-' }}</div>
                                <div class="text-[9px] text-primary/40 uppercase tracking-tighter">Masuk: {{ Format::date($lead['created_at']) }}</div>
                            </td>
                            <td class="px-6 py-4 text-xs font-medium text-primary/60">{{ $lead['marketing']['nama'] ?? '-' }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded-md text-[9px] font-black uppercase tracking-tighter {{ Badge::leadStatus($lead['status_keseriusan']) }}">{{ $lead['status_label'] }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded-md text-[9px] font-black uppercase tracking-tighter {{ Badge::progress($lead['status_progres'] ?? null) }}">{{ $lead['status_progres_label'] ?? 'Progres' }}</span>
                                @if (! empty($lead['tanggal_status']) && ($lead['status_progres'] ?? 'progres') !== 'progres')
                                    <div class="text-[9px] text-primary/40 mt-1">{{ Format::date($lead['tanggal_status']) }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <button type="button" class="p-2 text-primary/40 hover:bg-surface-soft rounded-lg transition-colors" title="Lihat detail" data-toggle-row="{{ $lead['id'] }}">
                                    <i data-lucide="chevron-down" class="size-[18px]"></i>
                                </button>
                            </td>
                        </tr>
                        <tr class="hidden bg-surface-soft/40" data-detail-row="{{ $lead['id'] }}">
                            <td colspan="6" class="px-6 py-6">
                                <dl class="grid grid-cols-1 md:grid-cols-3 gap-6 text-sm">
                                    <div class="space-y-1">
                                        <dt class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Pesan Konsumen</dt>
                                        <dd class="text-primary/70">{{ $lead['pesan'] ?: '-' }}</dd>
                                        <dt class="text-[10px] font-bold text-primary/40 uppercase tracking-widest pt-2">Catatan Marketing</dt>
                                        <dd class="text-primary/70">{{ $lead['catatan'] ?: '-' }}</dd>
                                    </div>
                                    <div class="space-y-1">
                                        <dt class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Prioritas</dt>
                                        <dd class="text-primary/70">{{ $lead['prioritas_label'] ?? '-' }}</dd>
                                        <dt class="text-[10px] font-bold text-primary/40 uppercase tracking-widest pt-2">Unit</dt>
                                        <dd class="text-primary/70">{{ $lead['rumah']['kode_rumah'] ?? 'Belum memilih unit' }}@if (! empty($lead['rumah']['status_label'])) · {{ $lead['rumah']['status_label'] }}@endif</dd>
                                        <dt class="text-[10px] font-bold text-primary/40 uppercase tracking-widest pt-2">Akun Portal</dt>
                                        <dd class="text-primary/70">{{ $lead['akun_leads']['username'] ?? '-' }}</dd>
                                    </div>
                                    <div class="space-y-1">
                                        <dt class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Bukti Transfer</dt>
                                        <dd>
                                            @if ($lead['has_bukti_transfer'] ?? false)
                                                <a href="{{ route('management.leads.bukti-transfer', $lead['id']) }}" target="_blank" class="inline-flex items-center gap-2 font-bold text-accent hover:underline">
                                                    <i data-lucide="receipt" class="size-4"></i> Lihat bukti transfer
                                                </a>
                                            @else
                                                <span class="text-primary/50">Belum diunggah</span>
                                            @endif
                                        </dd>
                                        @if (! empty($lead['keterangan_status']))
                                            <dt class="text-[10px] font-bold text-primary/40 uppercase tracking-widest pt-2">Keterangan {{ $lead['status_progres_label'] ?? '' }}</dt>
                                            <dd class="text-primary/70">{{ $lead['keterangan_status'] }}</dd>
                                        @endif
                                    </div>
                                </dl>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-12 text-center text-primary/40">Tidak ada lead yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-6 border-t border-border-subtle bg-surface-soft/30 flex flex-wrap gap-4 text-xs text-primary/50 font-medium">
            <span>Menampilkan {{ $leads->count() }} leads</span>
            <span>Progres: {{ $counts['progres'] ?? 0 }}</span>
            <span>Closing: {{ $counts['closing'] ?? 0 }}</span>
            <span>Batal: {{ $counts['batal'] ?? 0 }}</span>
        </div>
    </div>
</div>

<script>
    (function () {
        document.querySelectorAll('[data-toggle-row]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelector('[data-detail-row="' + btn.getAttribute('data-toggle-row') + '"]').classList.toggle('hidden');
            });
        });
    })();
</script>
@endsection
