@extends('layouts.dashboard', ['role' => 'marketing'])

@section('title', 'Leads Saya - ArkanaProperty')

@php
    use App\Support\Badge;
    use App\Support\Format;

    $tabs = [
        '' => 'Semua ('.$counts['total'].')',
        'progres' => 'Progres ('.($counts['progres'] ?? 0).')',
        'closing' => 'Closing ('.($counts['closing'] ?? 0).')',
        'batal' => 'Batal ('.($counts['batal'] ?? 0).')',
    ];
    $progressOptions = [
        'progres' => ['label' => 'Progres', 'hint' => 'Masih dalam proses penjualan'],
        'closing' => ['label' => 'Closing', 'hint' => 'Konsumen jadi membeli'],
        'batal' => ['label' => 'Batal', 'hint' => 'Tidak jadi, walau sudah booking / DP'],
    ];
@endphp

@section('main')
<div class="space-y-8" data-marketing-leads>
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-primary">Leads Saya</h1>
            <p class="text-primary/60">Anda menangani {{ $counts['total'] }} lead, {{ $needsBukti }} menunggu bukti transfer. Klik <span class="font-bold">Kelola</span> untuk mengubah status, timeline, dan catatan.</p>
        </div>
        <a href="{{ route('marketing.calendar') }}" class="btn-primary !py-2 !px-4 text-xs flex items-center gap-2 self-start">
            <i data-lucide="plus" class="size-4"></i> Buat Agenda
        </a>
    </div>

    <div class="flex gap-2 overflow-x-auto pb-1">
        @foreach ($tabs as $value => $label)
            <a href="{{ route('marketing.leads', array_filter(['status_progres' => $value])) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all {{ ($status ?? '') === $value ? 'bg-primary text-white shadow-lg shadow-primary/20' : 'bg-white border border-border-subtle text-primary/60 hover:border-accent' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @forelse ($leads as $lead)
            <div class="bg-white p-6 rounded-3xl border border-border-subtle shadow-sm flex flex-col justify-between" data-lead-card="{{ $lead['id'] }}">
                <div>
                    <div class="flex flex-wrap justify-between items-start gap-2 mb-4">
                        <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase {{ Badge::priority($lead['prioritas']) }}">Prioritas {{ $lead['prioritas_label'] ?? 'Belum diatur' }}</span>
                        <div class="flex gap-1">
                            <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase {{ Badge::progress($lead['status_progres']) }}">{{ $lead['status_progres_label'] }}</span>
                            <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase {{ Badge::leadStatus($lead['status_keseriusan']) }}">{{ $lead['status_label'] }}</span>
                        </div>
                    </div>
                    @if ($lead['needs_bukti'])
                        <span class="inline-block mb-2 px-2 py-0.5 rounded text-[9px] font-black uppercase bg-accent/10 text-accent">Menunggu Bukti Transfer</span>
                    @endif
                    <h3 class="font-bold text-lg text-primary">{{ $lead['nama_calon'] }}</h3>
                    <p class="text-xs text-primary/40">{{ $lead['tipe_rumah']['nama_tipe'] ?? '-' }} · {{ $lead['perumahan']['nama_perumahan'] ?? '-' }}</p>
                    @if ($lead['keterangan_status'])
                        <p class="mt-2 text-xs text-primary/60 bg-surface-soft rounded-lg px-3 py-2"><span class="font-bold">Keterangan:</span> {{ $lead['keterangan_status'] }}</p>
                    @endif
                </div>
                <div class="space-y-3 pt-4 mt-4 border-t border-border-subtle">
                    <div class="flex items-center justify-between text-[10px] font-bold">
                        <span class="text-primary/40 uppercase tracking-widest">Update Terakhir</span>
                        <span class="text-primary/60">{{ $lead['last_update'] }}</span>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" class="flex-grow py-2 bg-surface-soft text-primary rounded-xl text-xs font-bold flex items-center justify-center gap-2 hover:bg-primary hover:text-white transition-all" data-open-lead="{{ $lead['id'] }}">
                            <i data-lucide="{{ $lead['needs_bukti'] ? 'upload' : 'settings-2' }}" class="size-3.5"></i> {{ $lead['needs_bukti'] ? 'Unggah Bukti' : 'Kelola' }}
                        </button>
                        <a href="https://wa.me/{{ $lead['wa'] }}" target="_blank" rel="noopener" class="flex-grow py-2 bg-emerald-500 text-white rounded-xl text-xs font-bold flex items-center justify-center gap-2 hover:bg-emerald-600 transition-colors">
                            <i data-lucide="message-square" class="size-3.5"></i> WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="md:col-span-2 xl:col-span-3 bg-white p-10 rounded-3xl border border-border-subtle text-center text-primary/40">
                {{ $status ? 'Tidak ada lead dengan status ini.' : 'Belum ada lead yang ditugaskan kepada Anda.' }}
            </div>
        @endforelse
    </div>

    {{-- One management panel per lead --}}
    @foreach ($leads as $lead)
        @php $validated = $lead['status_keseriusan'] === 'validated'; @endphp
        <div class="fixed inset-0 z-[100] items-start justify-center p-4 overflow-y-auto hidden" data-lead-modal="{{ $lead['id'] }}" role="dialog" aria-modal="true" aria-labelledby="lead-title-{{ $lead['id'] }}">
            <div class="fixed inset-0 bg-primary/40 backdrop-blur-md" data-lead-modal-close></div>
            <div class="relative w-full max-w-3xl my-8 bg-white rounded-[32px] shadow-2xl">
                <div class="p-6 md:p-8 space-y-6">
                    <div class="flex justify-between items-start gap-4">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 bg-surface-soft rounded-2xl flex items-center justify-center text-primary font-black text-lg shrink-0">{{ $lead['initials'] }}</div>
                            <div>
                                <h2 id="lead-title-{{ $lead['id'] }}" class="text-xl font-black text-primary">{{ $lead['nama_calon'] }}</h2>
                                <p class="text-xs text-primary/50">{{ $lead['no_telp'] }} · {{ $lead['tipe_rumah']['nama_tipe'] ?? '-' }} · {{ $lead['perumahan']['nama_perumahan'] ?? '-' }}</p>
                            </div>
                        </div>
                        <button type="button" class="p-2.5 bg-surface-soft hover:bg-border-subtle rounded-full text-primary" data-lead-modal-close aria-label="Tutup">
                            <i data-lucide="x" class="size-5"></i>
                        </button>
                    </div>

                    <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                        <div><dt class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Validasi</dt><dd class="font-bold text-primary">{{ $lead['status_label'] }}</dd></div>
                        <div><dt class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Status Penjualan</dt><dd class="font-bold text-primary">{{ $lead['status_progres_label'] }}</dd></div>
                        <div><dt class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Unit</dt><dd class="font-bold text-primary">{{ $lead['rumah'] ? $lead['rumah']['kode_rumah'].' ('.$lead['rumah']['status_label'].')' : 'Belum memilih' }}</dd></div>
                        <div><dt class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Sumber</dt><dd class="font-bold text-primary">{{ $lead['sumber_label'] ?? '-' }}</dd></div>
                        <div class="col-span-2 md:col-span-4"><dt class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Pesan Konsumen</dt><dd class="text-primary/60 italic">{{ $lead['pesan'] ? '"'.$lead['pesan'].'"' : '-' }}</dd></div>
                    </dl>

                    {{-- Transfer receipt --}}
                    <section class="p-5 bg-surface-soft rounded-2xl space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Bukti Transfer</h3>
                            <span class="text-xs font-bold {{ $lead['has_bukti_transfer'] ? 'text-emerald-600' : 'text-orange-500' }}">{{ $lead['has_bukti_transfer'] ? 'Sudah diunggah' : 'Belum diunggah' }}</span>
                        </div>
                        <form method="POST" action="{{ route('marketing.leads.bukti-transfer.upload', $lead['id']) }}" enctype="multipart/form-data" class="flex gap-2 items-center" data-bukti-form>
                            @csrf
                            <input type="hidden" name="_lead" value="{{ $lead['id'] }}" />
                            <input type="file" name="file_bukti_transfer" accept=".jpg,.jpeg,.png,.pdf" required class="text-xs w-full file:mr-2 file:rounded-lg file:border-0 file:bg-white file:px-3 file:py-1 file:font-bold" />
                            <button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg text-xs font-bold shrink-0">{{ $lead['has_bukti_transfer'] ? 'Ganti' : 'Unggah' }}</button>
                        </form>
                        <p class="text-[10px] text-primary/40">Foto/scan bukti transfer booking atau DP. JPG/PNG/PDF maks 5MB. Setelah ada, admin dapat memvalidasi lead ini.</p>
                    </section>

                    {{-- Sales outcome --}}
                    <section class="p-5 border border-border-subtle rounded-2xl space-y-3">
                        <h3 class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Status Penjualan</h3>
                        @if ($lead['status_keseriusan'] === 'rejected')
                            <p class="text-xs text-primary/50">Lead ini ditolak admin, statusnya tidak dapat diubah.</p>
                        @else
                            <form method="POST" action="{{ route('marketing.leads.status', $lead['id']) }}" class="space-y-3" data-status-form>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="_lead" value="{{ $lead['id'] }}" />
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    @foreach ($progressOptions as $value => $option)
                                        @php $disabled = $value === 'closing' && ! $validated; @endphp
                                        <label class="flex items-start gap-2 p-3 rounded-xl border cursor-pointer has-[:checked]:border-accent has-[:checked]:bg-accent/5 {{ $disabled ? 'opacity-50 cursor-not-allowed' : 'border-border-subtle' }}">
                                            <input type="radio" name="status_progres" value="{{ $value }}" class="mt-0.5" @checked($lead['status_progres'] === $value) @disabled($disabled) data-status-option />
                                            <span>
                                                <span class="block text-sm font-bold text-primary">{{ $option['label'] }}</span>
                                                <span class="block text-[10px] text-primary/50">{{ $disabled ? 'Tunggu validasi admin' : $option['hint'] }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                <textarea name="keterangan_status" rows="2" placeholder="Keterangan (wajib jika batal), misal: sudah bayar DP tapi batal karena pindah kota" class="w-full bg-surface-soft rounded-xl p-3 text-sm outline-none" data-status-note>{{ $lead['keterangan_status'] }}</textarea>
                                @if ($lead['rumah'] && $lead['rumah']['status'] === 'booking')
                                    <p class="text-[10px] text-orange-600 font-bold">Jika diubah menjadi batal, unit {{ $lead['rumah']['kode_rumah'] }} yang sedang dibooking akan dilepas dan kembali tersedia.</p>
                                @endif
                                <div class="flex justify-end">
                                    <button type="submit" class="px-6 py-2 bg-primary text-white rounded-xl text-xs font-bold">Simpan Status</button>
                                </div>
                            </form>
                        @endif
                    </section>

                    {{-- Consumer timeline --}}
                    <section class="p-5 border border-border-subtle rounded-2xl space-y-3">
                        <div>
                            <h3 class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Timeline Konsumen</h3>
                            <p class="text-[10px] text-primary/50">Centang tahap yang sudah selesai. Konsumen melihat urutan ini di portalnya.</p>
                        </div>
                        @if ($validated && ! empty($lead['timeline']))
                            <form method="POST" action="{{ route('marketing.leads.timeline', $lead['id']) }}" class="space-y-0" data-timeline-form>
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="_lead" value="{{ $lead['id'] }}" />
                                <ol>
                                    @foreach ($lead['timeline'] as $i => $step)
                                        <li class="flex gap-3">
                                            <div class="flex flex-col items-center">
                                                <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-black shrink-0 {{ $step['selesai'] ? 'bg-emerald-500 text-white' : 'bg-surface-soft text-primary/50' }}">{{ $i + 1 }}</span>
                                                @unless ($loop->last)
                                                    <span class="w-px flex-1 bg-border-subtle my-1"></span>
                                                    <i data-lucide="arrow-down" class="size-3 text-primary/30 -mt-1 mb-1"></i>
                                                @endunless
                                            </div>
                                            <div class="flex-1 pb-4 space-y-2">
                                                <input type="hidden" name="tahapan[{{ $i }}][tahap]" value="{{ $step['key'] }}" />
                                                <input type="hidden" name="tahapan[{{ $i }}][selesai]" value="0" />
                                                <label class="flex items-center gap-2 cursor-pointer">
                                                    <input type="checkbox" name="tahapan[{{ $i }}][selesai]" value="1" @checked($step['selesai']) data-step-done />
                                                    <span class="text-sm font-bold text-primary">{{ $step['judul'] }}</span>
                                                </label>
                                                <p class="text-[10px] text-primary/50">{{ $step['deskripsi'] }}</p>
                                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                                    <input type="date" name="tahapan[{{ $i }}][tanggal]" value="{{ $step['tanggal'] ? substr($step['tanggal'], 0, 10) : '' }}" class="bg-surface-soft rounded-lg px-3 py-1.5 text-xs font-bold outline-none" aria-label="Tanggal selesai {{ $step['judul'] }}" />
                                                    <input type="text" name="tahapan[{{ $i }}][catatan]" value="{{ $step['catatan'] }}" maxlength="500" placeholder="Catatan untuk konsumen (opsional)" class="sm:col-span-2 bg-surface-soft rounded-lg px-3 py-1.5 text-xs outline-none" />
                                                </div>
                                            </div>
                                        </li>
                                    @endforeach
                                </ol>
                                <div class="flex justify-end">
                                    <button type="submit" class="px-6 py-2 bg-primary text-white rounded-xl text-xs font-bold">Simpan Timeline</button>
                                </div>
                            </form>
                        @else
                            <p class="text-xs text-primary/50">Timeline dapat diperbarui setelah lead divalidasi admin.</p>
                        @endif
                    </section>

                    {{-- Priority & notes --}}
                    <form method="POST" action="{{ route('marketing.leads.update', $lead['id']) }}" class="space-y-3" data-notes-form>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="_lead" value="{{ $lead['id'] }}" />
                        <h3 class="text-[10px] font-bold text-primary/40 uppercase tracking-widest">Prioritas & Catatan Internal</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <select name="prioritas" class="bg-surface-soft rounded-xl p-3 text-sm font-bold outline-none">
                                <option value="">Prioritas belum diatur</option>
                                @foreach (['tinggi' => 'Prioritas Tinggi', 'sedang' => 'Prioritas Sedang', 'rendah' => 'Prioritas Rendah'] as $value => $label)
                                    <option value="{{ $value }}" @selected($lead['prioritas'] === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <textarea name="catatan" rows="2" placeholder="Catatan follow-up..." class="md:col-span-2 bg-surface-soft rounded-xl p-3 text-sm outline-none">{{ $lead['catatan'] }}</textarea>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="px-6 py-2 bg-white border border-border-subtle rounded-xl text-xs font-bold hover:border-accent">Simpan Catatan</button>
                        </div>
                    </form>

                    <div class="flex gap-3 pt-6 border-t border-border-subtle">
                        <a href="tel:{{ $lead['no_telp'] }}" class="flex-grow btn-primary flex items-center justify-center gap-2">
                            <i data-lucide="phone" class="size-[18px]"></i> Telepon
                        </a>
                        <a href="https://wa.me/{{ $lead['wa'] }}" target="_blank" rel="noopener" class="flex-grow py-4 bg-emerald-500 text-white rounded-2xl font-black flex items-center justify-center gap-2 hover:bg-emerald-600 transition-all">
                            <i data-lucide="message-square" class="size-[18px]"></i> WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<script>
    (function () {
        var root = document.querySelector('[data-marketing-leads]');
        if (!root) return;

        function modal(id) { return root.querySelector('[data-lead-modal="' + id + '"]'); }

        function open(id) {
            var m = modal(id);
            if (!m) return;
            m.classList.remove('hidden');
            m.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        }

        function close(m) {
            m.classList.add('hidden');
            m.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
            if (location.hash) history.replaceState(null, '', location.pathname + location.search);
        }

        root.querySelectorAll('[data-open-lead]').forEach(function (btn) {
            btn.addEventListener('click', function () { open(btn.getAttribute('data-open-lead')); });
        });
        root.querySelectorAll('[data-lead-modal]').forEach(function (m) {
            m.querySelectorAll('[data-lead-modal-close]').forEach(function (el) {
                el.addEventListener('click', function () { close(m); });
            });
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            root.querySelectorAll('[data-lead-modal].flex').forEach(close);
        });

        // A reason is required when the lead is cancelled.
        root.querySelectorAll('[data-status-form]').forEach(function (form) {
            var note = form.querySelector('[data-status-note]');
            function sync() {
                var checked = form.querySelector('[data-status-option]:checked');
                note.required = !!checked && checked.value === 'batal';
            }
            form.querySelectorAll('[data-status-option]').forEach(function (r) { r.addEventListener('change', sync); });
            sync();
        });

        // Ticking a step fills today's date if none was set.
        root.querySelectorAll('[data-step-done]').forEach(function (box) {
            box.addEventListener('change', function () {
                var date = box.closest('li').querySelector('input[type=date]');
                if (box.checked && !date.value) {
                    var now = new Date();
                    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
                    date.value = now.toISOString().slice(0, 10);
                }
                if (!box.checked) date.value = '';
            });
        });

        var reopen = @json(old('_lead')) || (location.hash.match(/^#lead-(\d+)$/) || [])[1];
        if (reopen) open(reopen);
    })();
</script>
@endsection
