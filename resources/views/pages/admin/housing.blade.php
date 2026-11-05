@extends('layouts.dashboard', ['role' => 'admin'])

@section('title', 'Kelola Perumahan - ArkanaProperty')

@php
    use App\Support\Format;
    use App\Support\PropertyPresenter;
@endphp

@section('main')
<div class="space-y-8" data-housing>
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-primary">Kelola Perumahan</h1>
            <p class="text-primary/60">Daftar proyek perumahan aktif dan pengembangan mendatang.</p>
        </div>
        <div class="flex gap-2">
            <div class="bg-white border border-border-subtle rounded-xl p-1 flex" data-view-toggle>
                <button data-view="grid" class="p-2 rounded-lg transition-all bg-surface-soft text-primary shadow-sm">
                    <i data-lucide="layout-grid" class="size-[18px]"></i>
                </button>
                <button data-view="list" class="p-2 rounded-lg transition-all text-primary/40 hover:text-primary">
                    <i data-lucide="list" class="size-[18px]"></i>
                </button>
            </div>
            <button type="button" class="flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-xl font-bold text-xs shadow-lg shadow-primary/20 hover:scale-105 transition-all" data-toggle-create>
                <i data-lucide="plus" class="size-4"></i> Proyek Baru
            </button>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.perumahan.store') }}" enctype="multipart/form-data" class="{{ $errors->any() ? '' : 'hidden' }} bg-white rounded-[32px] border border-border-subtle shadow-sm p-8 space-y-6" data-create-form>
        @csrf
        <h3 class="font-black text-primary text-lg">Proyek Perumahan Baru</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <input name="nama_perumahan" value="{{ old('nama_perumahan') }}" required placeholder="Nama perumahan" class="bg-surface-soft rounded-xl p-3 font-semibold outline-none focus:ring-2 focus:ring-accent" />
            <input name="lokasi" value="{{ old('lokasi') }}" required placeholder="Kec. Mayangan, Probolinggo" class="bg-surface-soft rounded-xl p-3 font-semibold outline-none focus:ring-2 focus:ring-accent" />
            <select name="status" class="bg-surface-soft rounded-xl p-3 font-semibold outline-none">
                <option value="aktif">Aktif</option>
                <option value="pre_launch" @selected(old('status') === 'pre_launch')>Pre-Launch</option>
            </select>
            <input type="file" name="gambar" accept="image/*" class="bg-surface-soft rounded-xl p-2 text-sm" />
            <textarea name="deskripsi" placeholder="Deskripsi singkat" class="md:col-span-2 bg-surface-soft rounded-xl p-3 outline-none min-h-[80px]">{{ old('deskripsi') }}</textarea>
        </div>
        <div>
            <p class="text-[10px] font-bold text-primary/40 uppercase tracking-widest mb-3">Tipe rumah pertama (opsional)</p>
            <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                <input name="tipe[nama_tipe]" value="{{ old('tipe.nama_tipe') }}" placeholder="Tipe 36/60" class="bg-surface-soft rounded-xl p-3 text-sm outline-none" />
                <select name="tipe[jenis_rumah]" class="bg-surface-soft rounded-xl p-3 text-sm outline-none">
                    <option value="subsidi">Subsidi</option>
                    <option value="premium" @selected(old('tipe.jenis_rumah') === 'premium')>Premium</option>
                </select>
                <input name="tipe[harga]" type="number" min="0" value="{{ old('tipe.harga') }}" placeholder="Harga (Rp)" class="bg-surface-soft rounded-xl p-3 text-sm outline-none" />
                <input name="tipe[dp]" type="number" min="0" value="{{ old('tipe.dp') }}" placeholder="DP (Rp)" class="bg-surface-soft rounded-xl p-3 text-sm outline-none" />
                <input name="tipe[cicilan]" type="number" min="0" value="{{ old('tipe.cicilan') }}" placeholder="Cicilan/bln (Rp)" class="bg-surface-soft rounded-xl p-3 text-sm outline-none" />
                <input name="tipe[luas_tanah]" type="number" min="0" value="{{ old('tipe.luas_tanah') }}" placeholder="Luas tanah m²" class="bg-surface-soft rounded-xl p-3 text-sm outline-none" />
                <input name="tipe[luas_bangunan]" type="number" min="0" value="{{ old('tipe.luas_bangunan') }}" placeholder="Luas bangunan m²" class="bg-surface-soft rounded-xl p-3 text-sm outline-none" />
                <input name="tipe[kamar_tidur]" type="number" min="0" value="{{ old('tipe.kamar_tidur') }}" placeholder="Kamar tidur" class="bg-surface-soft rounded-xl p-3 text-sm outline-none" />
                <input name="tipe[kamar_mandi]" type="number" min="0" value="{{ old('tipe.kamar_mandi') }}" placeholder="Kamar mandi" class="bg-surface-soft rounded-xl p-3 text-sm outline-none" />
                <input name="tipe[spesifikasi]" value="{{ old('tipe.spesifikasi') }}" placeholder="Spesifikasi singkat" class="bg-surface-soft rounded-xl p-3 text-sm outline-none" />
            </div>
        </div>
        <div class="flex justify-end gap-3">
            <button type="button" class="btn-gold-outline" data-toggle-create>Batal</button>
            <button type="submit" class="btn-primary">Simpan Proyek</button>
        </div>
    </form>

    {{-- Edit modal --}}
    <div class="fixed inset-0 z-[100] items-center justify-center p-4 hidden" data-edit-modal>
        <div class="absolute inset-0 bg-primary/40 backdrop-blur-md" data-edit-backdrop></div>
        <form method="POST" action="#" enctype="multipart/form-data" class="relative w-full max-w-2xl bg-white rounded-[32px] shadow-2xl p-8 space-y-5" data-edit-form>
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between">
                <h3 class="font-black text-primary text-lg">Edit Perumahan</h3>
                <button type="button" class="p-2 bg-surface-soft rounded-full text-primary" data-edit-close aria-label="Tutup"><i data-lucide="x" class="size-4"></i></button>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <input name="nama_perumahan" required placeholder="Nama perumahan" class="bg-surface-soft rounded-xl p-3 font-semibold outline-none focus:ring-2 focus:ring-accent" data-edit-nama />
                <input name="lokasi" required placeholder="Lokasi" class="bg-surface-soft rounded-xl p-3 font-semibold outline-none focus:ring-2 focus:ring-accent" data-edit-lokasi />
                <select name="status" class="bg-surface-soft rounded-xl p-3 font-semibold outline-none" data-edit-status>
                    <option value="aktif">Aktif</option>
                    <option value="pre_launch">Pre-Launch</option>
                </select>
                <input type="file" name="gambar" accept="image/*" class="bg-surface-soft rounded-xl p-2 text-sm" />
                <textarea name="deskripsi" placeholder="Deskripsi singkat" class="md:col-span-2 bg-surface-soft rounded-xl p-3 outline-none min-h-[80px]" data-edit-deskripsi></textarea>
            </div>
            <p class="text-[10px] text-primary/40">Kosongkan gambar bila tidak ingin menggantinya.</p>
            <div class="flex justify-end gap-3">
                <button type="button" class="btn-gold-outline" data-edit-close>Batal</button>
                <button type="submit" class="btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>

    {{-- House types of one project --}}
    <div class="fixed inset-0 z-[100] items-center justify-center p-4 hidden" data-tipe-modal data-open-project="{{ $openTipe ?? '' }}">
        <div class="absolute inset-0 bg-primary/40 backdrop-blur-md" data-tipe-close></div>
        <div class="relative w-full max-w-4xl max-h-[90vh] overflow-y-auto bg-white rounded-[32px] shadow-2xl p-8 space-y-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-[0.2em] text-primary/40">Tipe Rumah</p>
                    <h3 class="font-black text-primary text-xl" data-tipe-title></h3>
                    <p class="text-xs text-primary/50">Satu perumahan dapat memiliki beberapa tipe rumah. Rumah pada kavling dipilih dari tipe-tipe ini.</p>
                </div>
                <button type="button" class="p-2 bg-surface-soft rounded-full text-primary" data-tipe-close aria-label="Tutup"><i data-lucide="x" class="size-4"></i></button>
            </div>

            <div class="overflow-x-auto border border-border-subtle rounded-2xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-surface-soft text-[10px] uppercase tracking-widest text-primary/50">
                        <tr>
                            <th class="px-4 py-3">Tipe</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Harga</th><th class="px-4 py-3">DP</th>
                            <th class="px-4 py-3">Cicilan/bln</th><th class="px-4 py-3">LT/LB</th><th class="px-4 py-3">KT/KM</th><th class="px-4 py-3">Rumah</th><th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody data-tipe-rows></tbody>
                </table>
            </div>

            <form method="POST" action="#" enctype="multipart/form-data" class="bg-surface-soft/60 rounded-2xl p-5 space-y-4" data-tipe-form>
                @csrf
                <input type="hidden" name="_method" value="POST" data-tipe-method />
                <p class="text-[10px] font-black uppercase tracking-widest text-primary/50" data-tipe-form-title>Tambah Tipe Rumah</p>
                <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                    <input name="nama_tipe" required placeholder="Tipe 45/84" class="bg-white rounded-xl p-3 text-sm outline-none" />
                    <select name="jenis_rumah" class="bg-white rounded-xl p-3 text-sm outline-none">
                        <option value="subsidi">Subsidi</option>
                        <option value="premium">Premium</option>
                    </select>
                    <input name="harga" type="number" min="0" required placeholder="Harga (Rp)" class="bg-white rounded-xl p-3 text-sm outline-none" />
                    <input name="dp" type="number" min="0" placeholder="DP (Rp)" class="bg-white rounded-xl p-3 text-sm outline-none" />
                    <input name="cicilan" type="number" min="0" placeholder="Cicilan/bln (Rp)" class="bg-white rounded-xl p-3 text-sm outline-none" />
                    <input name="luas_tanah" type="number" min="0" placeholder="Luas tanah m²" class="bg-white rounded-xl p-3 text-sm outline-none" />
                    <input name="luas_bangunan" type="number" min="0" placeholder="Luas bangunan m²" class="bg-white rounded-xl p-3 text-sm outline-none" />
                    <input name="kamar_tidur" type="number" min="0" placeholder="Kamar tidur" class="bg-white rounded-xl p-3 text-sm outline-none" />
                    <input name="kamar_mandi" type="number" min="0" placeholder="Kamar mandi" class="bg-white rounded-xl p-3 text-sm outline-none" />
                    <input name="spesifikasi" placeholder="Spesifikasi singkat" class="bg-white rounded-xl p-3 text-sm outline-none" />
                    <input type="file" name="gambar" accept="image/*" class="md:col-span-2 bg-white rounded-xl p-2 text-sm" />
                </div>
                <div class="flex justify-end gap-3">
                    <button type="button" class="btn-gold-outline hidden" data-tipe-cancel-edit>Batal Edit</button>
                    <button type="submit" class="btn-primary" data-tipe-submit>Tambah Tipe</button>
                </div>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8" data-project-list>
        @forelse ($projects as $project)
            <div class="bg-white rounded-[32px] overflow-hidden border border-border-subtle shadow-sm flex flex-col h-full hover:-translate-y-1 transition-transform">
                <div class="relative h-48 overflow-hidden">
                    <img src="{{ $project['gambar_url'] ?? PropertyPresenter::FALLBACK_IMAGE }}" class="w-full h-full object-cover" alt="{{ $project['nama_perumahan'] }}" />
                    <div class="absolute top-4 left-4">
                        <span class="px-3 py-1 rounded-full text-[9px] font-black uppercase tracking-widest text-white {{ $project['status'] === 'aktif' ? 'bg-emerald-custom' : 'bg-accent' }}">
                            {{ $project['status_label'] }}
                        </span>
                    </div>
                </div>

                <div class="p-6 flex flex-col flex-grow">
                    <div class="flex items-center gap-2 text-primary/40 font-bold text-[9px] uppercase tracking-widest mb-2">
                        <i data-lucide="map-pin" class="size-3 text-accent"></i> {{ $project['lokasi'] }}
                    </div>
                    <h3 class="text-lg font-black text-primary mb-2 leading-tight">{{ $project['nama_perumahan'] }}</h3>
                    <p class="text-xs text-primary/40 font-bold uppercase tracking-tighter mb-6">
                        {{ collect($project['tipe_rumah'])->pluck('jenis_rumah_label')->unique()->implode(' & ') ?: 'Belum ada tipe' }}
                        · {{ count($project['tipe_rumah']) }} tipe
                        @if ($project['harga_mulai'])
                            · mulai Rp {{ Format::short($project['harga_mulai']) }}
                        @endif
                    </p>
                    @if (count($project['tipe_rumah']))
                        <div class="flex flex-wrap gap-2 -mt-3 mb-6" data-tipe-chips>
                            @foreach ($project['tipe_rumah'] as $tipe)
                                <span class="px-2.5 py-1 rounded-lg bg-surface-soft text-[10px] font-bold text-primary/70">{{ $tipe['nama_tipe'] }}</span>
                            @endforeach
                        </div>
                    @endif

                    <div class="grid grid-cols-3 gap-4 mb-6">
                        <div class="text-center p-3 bg-surface-soft rounded-2xl">
                            <p class="text-[8px] font-black text-primary/40 uppercase tracking-widest mb-1">Total</p>
                            <p class="text-sm font-black text-primary">{{ $project['unit']['total'] }}</p>
                        </div>
                        <div class="text-center p-3 bg-emerald-50 rounded-2xl">
                            <p class="text-[8px] font-black text-emerald-600/60 uppercase tracking-widest mb-1">Terjual</p>
                            <p class="text-sm font-black text-emerald-600">{{ $project['unit']['terjual'] }}</p>
                        </div>
                        <div class="text-center p-3 bg-orange-50 rounded-2xl">
                            <p class="text-[8px] font-black text-orange-600/60 uppercase tracking-widest mb-1">Sisa</p>
                            <p class="text-sm font-black text-orange-600">{{ $project['unit']['tersedia'] }}</p>
                        </div>
                    </div>

                    <div class="mt-auto pt-6 border-t border-border-subtle flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-full bg-surface-soft flex items-center justify-center">
                                <i data-lucide="trending-up" class="size-3.5 text-accent"></i>
                            </div>
                            <span class="text-[10px] font-bold text-primary/60">
                                {{ $project['unit']['total'] ? round(($project['unit']['terjual'] + $project['unit']['booking']) / $project['unit']['total'] * 100) : 0 }}% terjual/booking
                            </span>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" class="p-2 hover:bg-surface-soft rounded-xl transition-colors" title="Kelola tipe rumah" data-tipe-project="{{ json_encode(['id' => $project['id'], 'nama' => $project['nama_perumahan'], 'tipe' => $project['tipe_rumah']]) }}">
                                <i data-lucide="layers" class="size-[18px] text-primary/40"></i>
                            </button>
                            <button type="button" class="p-2 hover:bg-surface-soft rounded-xl transition-colors" title="Edit perumahan" data-edit-project="{{ json_encode(['id' => $project['id'], 'nama' => $project['nama_perumahan'], 'lokasi' => $project['lokasi'], 'deskripsi' => $project['deskripsi'] ?? '', 'status' => $project['status']]) }}">
                                <i data-lucide="pencil" class="size-[18px] text-primary/40"></i>
                            </button>
                            <form method="POST" action="{{ route('admin.perumahan.destroy', $project['id']) }}" onsubmit="return confirm('Hapus perumahan {{ e($project['nama_perumahan']) }} beserta tipe rumah dan kavlingnya?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-2 hover:bg-red-50 rounded-xl transition-colors" title="Hapus perumahan">
                                    <i data-lucide="trash-2" class="size-[18px] text-red-400"></i>
                                </button>
                            </form>
                            <a href="{{ route('admin.kavling', ['perumahan' => $project['id']]) }}" class="p-2 hover:bg-surface-soft rounded-xl transition-colors" title="Lihat kavling">
                                <i data-lucide="arrow-right" class="size-[18px] text-primary/40"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-primary/40">Belum ada perumahan.</p>
        @endforelse
    </div>
</div>

<script>
    (function () {
        var root = document.querySelector('[data-housing]');
        if (!root) return;
        var form = root.querySelector('[data-create-form]');
        root.querySelectorAll('[data-toggle-create]').forEach(function (btn) {
            btn.addEventListener('click', function () { form.classList.toggle('hidden'); });
        });

        var modal = root.querySelector('[data-edit-modal]');
        var editForm = root.querySelector('[data-edit-form]');
        var updateBase = @json(url('admin/perumahan'));
        function closeEdit() { modal.classList.add('hidden'); modal.classList.remove('flex'); }
        root.querySelectorAll('[data-edit-project]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var p = JSON.parse(btn.getAttribute('data-edit-project'));
                editForm.action = updateBase + '/' + p.id;
                editForm.reset();
                editForm.querySelector('[data-edit-nama]').value = p.nama;
                editForm.querySelector('[data-edit-lokasi]').value = p.lokasi;
                editForm.querySelector('[data-edit-status]').value = p.status;
                editForm.querySelector('[data-edit-deskripsi]').value = p.deskripsi || '';
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });
        });
        root.querySelectorAll('[data-edit-close], [data-edit-backdrop]').forEach(function (el) { el.addEventListener('click', closeEdit); });

        // ---- house types of a project
        var tipeModal = root.querySelector('[data-tipe-modal]');
        var tipeForm = root.querySelector('[data-tipe-form]');
        var tipeRows = root.querySelector('[data-tipe-rows]');
        var tipeMethod = root.querySelector('[data-tipe-method]');
        var storeBase = @json(url('admin/perumahan'));
        var tipeBase = @json(url('admin/tipe'));
        var csrf = @json(csrf_token());
        var current = null;
        var fields = ['nama_tipe', 'jenis_rumah', 'harga', 'dp', 'cicilan', 'luas_tanah', 'luas_bangunan', 'kamar_tidur', 'kamar_mandi', 'spesifikasi'];
        function rp(v) { return v ? 'Rp ' + Number(v).toLocaleString('id-ID') : '-'; }
        function esc(v) { var d = document.createElement('div'); d.textContent = v == null ? '' : String(v); return d.innerHTML; }
        function addMode() {
            tipeForm.reset();
            tipeForm.action = storeBase + '/' + current.id + '/tipe';
            tipeMethod.value = 'POST';
            root.querySelector('[data-tipe-form-title]').textContent = 'Tambah Tipe Rumah';
            root.querySelector('[data-tipe-submit]').textContent = 'Tambah Tipe';
            root.querySelector('[data-tipe-cancel-edit]').classList.add('hidden');
        }
        function editMode(t) {
            tipeForm.reset();
            tipeForm.action = tipeBase + '/' + t.id;
            tipeMethod.value = 'PUT';
            fields.forEach(function (f) { var el = tipeForm.elements[f]; if (el) el.value = t[f] == null ? '' : t[f]; });
            root.querySelector('[data-tipe-form-title]').textContent = 'Edit ' + t.nama_tipe;
            root.querySelector('[data-tipe-submit]').textContent = 'Simpan Perubahan';
            root.querySelector('[data-tipe-cancel-edit]').classList.remove('hidden');
            tipeForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        function renderTipe() {
            root.querySelector('[data-tipe-title]').textContent = current.nama;
            tipeRows.innerHTML = '';
            if (!current.tipe.length) {
                tipeRows.innerHTML = '<tr><td colspan="9" class="px-4 py-6 text-center text-primary/40">Belum ada tipe rumah.</td></tr>';
            }
            current.tipe.forEach(function (t) {
                var tr = document.createElement('tr');
                tr.className = 'border-t border-border-subtle';
                tr.setAttribute('data-tipe-row', t.id);
                tr.innerHTML =
                    '<td class="px-4 py-3 font-black text-primary">' + esc(t.nama_tipe) + '</td>' +
                    '<td class="px-4 py-3">' + esc(t.jenis_rumah_label) + '</td>' +
                    '<td class="px-4 py-3 font-bold">' + rp(t.harga) + '</td>' +
                    '<td class="px-4 py-3">' + rp(t.dp) + '</td>' +
                    '<td class="px-4 py-3">' + rp(t.cicilan) + '</td>' +
                    '<td class="px-4 py-3">' + esc((t.luas_tanah || '-') + '/' + (t.luas_bangunan || '-')) + '</td>' +
                    '<td class="px-4 py-3">' + esc((t.kamar_tidur || '-') + '/' + (t.kamar_mandi || '-')) + '</td>' +
                    '<td class="px-4 py-3">' + esc(t.jumlah_rumah == null ? '-' : t.jumlah_rumah) + '</td>' +
                    '<td class="px-4 py-3 text-right whitespace-nowrap"></td>';
                var actions = tr.lastChild;
                var edit = document.createElement('button');
                edit.type = 'button';
                edit.className = 'px-3 py-1.5 rounded-lg border border-border-subtle font-bold hover:border-accent mr-1';
                edit.textContent = 'Edit';
                edit.addEventListener('click', function () { editMode(t); });
                var del = document.createElement('form');
                del.method = 'POST';
                del.action = tipeBase + '/' + t.id;
                del.className = 'inline';
                del.innerHTML = '<input type="hidden" name="_token" value="' + esc(csrf) + '"><input type="hidden" name="_method" value="DELETE">' +
                    '<input type="hidden" name="perumahan" value="' + current.id + '">' +
                    '<button type="submit" class="px-3 py-1.5 rounded-lg font-bold text-red-500 hover:bg-red-50">Hapus</button>';
                del.addEventListener('submit', function (e) {
                    if (!confirm('Hapus ' + t.nama_tipe + ' beserta rumah yang masih tersedia?')) e.preventDefault();
                });
                actions.appendChild(edit);
                actions.appendChild(del);
                tipeRows.appendChild(tr);
            });
        }
        function openTipe(p) {
            current = p;
            renderTipe();
            addMode();
            tipeModal.classList.remove('hidden');
            tipeModal.classList.add('flex');
            if (window.lucide) lucide.createIcons();
        }
        function closeTipe() { tipeModal.classList.add('hidden'); tipeModal.classList.remove('flex'); }
        root.querySelectorAll('[data-tipe-project]').forEach(function (btn) {
            btn.addEventListener('click', function () { openTipe(JSON.parse(btn.getAttribute('data-tipe-project'))); });
        });
        root.querySelectorAll('[data-tipe-close]').forEach(function (el) { el.addEventListener('click', closeTipe); });
        root.querySelector('[data-tipe-cancel-edit]').addEventListener('click', addMode);
        var reopen = tipeModal.getAttribute('data-open-project');
        if (reopen) {
            root.querySelectorAll('[data-tipe-project]').forEach(function (btn) {
                var p = JSON.parse(btn.getAttribute('data-tipe-project'));
                if (String(p.id) === reopen) openTipe(p);
            });
        }

        var list = root.querySelector('[data-project-list]');
        var buttons = Array.prototype.slice.call(root.querySelectorAll('[data-view-toggle] button'));
        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                buttons.forEach(function (b) {
                    b.classList.remove('bg-surface-soft', 'text-primary', 'shadow-sm');
                    b.classList.add('text-primary/40', 'hover:text-primary');
                });
                btn.classList.add('bg-surface-soft', 'text-primary', 'shadow-sm');
                btn.classList.remove('text-primary/40', 'hover:text-primary');
                var listView = btn.getAttribute('data-view') === 'list';
                list.classList.toggle('lg:grid-cols-3', !listView);
                list.classList.toggle('md:grid-cols-2', !listView);
            });
        });
    })();
</script>
@endsection
