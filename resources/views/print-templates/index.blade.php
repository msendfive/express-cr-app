@extends('layouts.app')
@section('title', 'Template Cetak')
@section('crumb', 'Template Cetak')
@section('content')
<style>
    .tpl-bar{display:flex;gap:16px;align-items:flex-end;flex-wrap:wrap}
    .tpl-bar .field{min-width:260px}
    .tpl-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-top:16px}
    .tpl-tab{display:inline-flex;align-items:center;gap:8px;padding:8px 16px;border:1px solid var(--border);border-radius:10px;font-weight:700;font-size:var(--fs-sm,14px);color:#52637b;text-decoration:none;background:#fff}
    .tpl-tab:hover{border-color:var(--navy)}
    .tpl-tab.on{background:var(--navy);border-color:var(--navy);color:#fff}
    .tpl-dot{width:8px;height:8px;border-radius:50%;background:#cbd5e1}
    .tpl-dot.set{background:#22c55e}
    .tpl-grid{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,6fr);gap:20px;align-items:start}
    .tpl-preview{position:sticky;top:76px}
    .tpl-stage{background:#e8edf4;border-radius:10px;padding:12px;overflow:hidden}
    .tpl-sheet{position:relative;background:#fff;margin:0 auto;box-shadow:0 2px 10px #0f172a30;overflow:hidden}
    .pv-f{position:absolute;line-height:1.25;white-space:pre-line;overflow-wrap:anywhere;cursor:move;touch-action:none;user-select:none;outline:1px dashed #94a3b8;color:#0f172a;background:#3b82f61a}
    .pv-f.sel{outline:2px solid #2563eb;background:#3b82f633;z-index:2}
    .tpl-table tr.out td:first-child{color:#b91c1c}
    .tpl-table tr.grp th{background:#f1f5f9;color:#334155;font-size:12px;letter-spacing:.04em;text-transform:uppercase;text-align:left;padding:6px 8px}
    .tpl-note{margin-top:12px;padding:10px 12px;border-radius:8px;background:#eff6ff;border:1px solid #bfdbfe;color:#1e3a8a;font-size:var(--fs-sm,14px)}
    .tpl-table td,.tpl-table th{padding:6px 6px;white-space:nowrap}
    .tpl-table tr.sel td{background:#eff6ff}
    .tpl-table .input.num{width:72px;padding:6px 8px}
    .chk{display:inline-flex;align-items:center;gap:8px;font-weight:600}
    .tpl-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:20px;align-items:center}
    .tpl [hidden]{display:none!important}
    @media (max-width:1199px){.tpl-grid{grid-template-columns:1fr}.tpl-preview{position:static}}
    @media (max-width:720px){
        .tpl-bar .field{min-width:0;flex:1 1 100%}
        .tpl-tabs{display:grid;grid-template-columns:repeat(auto-fit,minmax(96px,1fr));gap:6px}
        .tpl-tab{justify-content:center;min-height:44px;padding:8px 6px;font-size:12.5px}
        .tpl-stage{padding:8px}
        .chk{min-height:40px}
        .tpl-table .input.num{width:68px;min-height:40px;font-size:16px}
        .tpl-actions .btn{flex:1 1 100%}
    }
</style>
<div class="tpl">
<div class="page-head">
    <div><h1 class="page-title">Template Cetak</h1><p class="page-sub">Atur posisi isian formulir, label, dan amplop. Template default dipakai semua ekspedisi; ekspedisi tertentu bisa punya template sendiri. Kiriman Antar Langsung (tanpa ekspedisi) memakai template Antar Langsung, atau template default bila belum diatur.</p></div>
</div>

    <div class="panel" style="margin-bottom:20px">
        <form method="GET" class="tpl-bar">
            <input type="hidden" name="type" value="{{ $type }}">
            <div class="field"><label>Berlaku untuk</label>
                <select class="select" name="expedition_id" onchange="this.form.submit()">
                    <option value="default" @selected($isDefault)>Semua ekspedisi (default)</option>
                    <option value="direct" @selected($isDirect)>Antar Langsung (tanpa ekspedisi)</option>
                    @foreach ($expeditions as $e)<option value="{{ $e->id }}" @selected($expedition && $e->id === $expedition->id)>{{ $e->code }} — {{ $e->name }}</option>@endforeach
                </select>
            </div>
        </form>
        <div class="tpl-tabs">
            @foreach (\App\Models\PrintTemplate::TYPES as $k => $label)
                <a class="tpl-tab {{ $k === $type ? 'on' : '' }}" href="{{ route('print-templates.index', ['expedition_id' => $scopeKey, 'type' => $k]) }}"
                   title="{{ in_array($k, $configured) ? ($isDefault ? 'Default sudah diatur' : ($isDirect ? 'Sudah memakai template Antar Langsung' : 'Sudah memakai template khusus ekspedisi ini')) : ($isDefault ? 'Default belum diatur (memakai tata letak bawaan)' : 'Mengikuti template default / bawaan') }}">
                    {{ $label }} <span class="tpl-dot {{ in_array($k, $configured) ? 'set' : '' }}"></span>
                </a>
            @endforeach
        </div>
    </div>

    @php
        $hasOld = session()->hasOldInput();
        $paperVal = old('paper', $template->paper);
        $scopeName = $isDirect ? 'Antar Langsung' : ($isDefault ? 'semua ekspedisi (default)' : $expedition->name);
        $updateUrl = $isDirect ? route('print-templates.update-direct', $type) : ($isDefault ? route('print-templates.update-default', $type) : route('print-templates.update', [$expedition, $type]));
        $destroyUrl = $isDirect ? route('print-templates.destroy-direct', $type) : ($isDefault ? route('print-templates.destroy-default', $type) : route('print-templates.destroy', [$expedition, $type]));
        $lastGroup = null;
    @endphp

    <form method="POST" action="{{ $updateUrl }}" id="tplForm" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="tpl-grid">
            <div class="panel tpl-preview">
                <div class="tpl-stage" id="stage"><div class="tpl-sheet" id="sheet" data-bg="{{ $backgroundUrl }}"></div></div>
                <div class="hint">Pratinjau memakai data pengiriman terakhir{{ $isDefault ? '' : ($isDirect ? ' antar langsung' : ' ekspedisi ini') }}. Seret kotak untuk memindahkan posisi, atau isi angka (mm) di tabel. Simpan, lalu cetak dari Daftar Pengiriman untuk mencoba di kertas asli.</div>
            </div>

            <div class="panel">
                <div class="form-grid">
                    <div class="field"><label>Ukuran kertas</label>
                        <select class="select" name="paper">
                            @foreach (array_keys(\App\Models\PrintTemplate::PAPERS) as $p)<option value="{{ $p }}" @selected($paperVal === $p)>{{ $p === 'Custom' ? 'Ukuran bebas' : $p }}</option>@endforeach
                        </select>
                    </div>
                    <div class="field js-named"><label>Orientasi</label>
                        <select class="select" name="orientation">
                            <option value="portrait" @selected(old('orientation', $template->orientation) === 'portrait')>Potret</option>
                            <option value="landscape" @selected(old('orientation', $template->orientation) === 'landscape')>Lanskap</option>
                        </select>
                    </div>
                    <div class="field js-custom"><label>Lebar (mm)</label><input class="input" type="number" step="0.1" min="20" max="1000" name="width_mm" value="{{ old('width_mm', $template->width_mm) }}"></div>
                    <div class="field js-custom"><label>Tinggi (mm)</label><input class="input" type="number" step="0.1" min="20" max="1000" name="height_mm" value="{{ old('height_mm', $template->height_mm) }}"></div>
                    <div class="field"><label>Geser semua ke kanan (mm)</label><input class="input" type="number" step="0.1" min="-50" max="50" name="offset_x" value="{{ old('offset_x', $template->offset_x) }}"></div>
                    <div class="field"><label>Geser semua ke bawah (mm)</label><input class="input" type="number" step="0.1" min="-50" max="50" name="offset_y" value="{{ old('offset_y', $template->offset_y) }}"></div>
                    @if ($type === 'label')
                        <style>
                            .gp-box{position:relative;background:#fff;border:1px solid #94a3b8;margin:10px 0 6px}
                            .gp-cell{position:absolute;border:1px dashed #64748b;background:#eff6ff;font-size:11px;display:flex;align-items:center;justify-content:center;color:#334155}
                        </style>
                        <div class="field full">
                            <label>Susunan lembar label</label>
                            <div class="hint">Ukuran kertas di atas adalah ukuran <strong>satu label</strong>. Isi bagian ini bila satu baris kertas memuat beberapa label (mis. 2 label per baris); tiap label diisi pengiriman berbeda saat memakai &quot;Cetak label terpilih&quot; di Daftar Pengiriman. Biarkan 1 × 1 untuk satu label per halaman.</div>
                        </div>
                        <div class="field"><label>Label per baris (kolom)</label><input class="input" type="number" step="1" min="1" max="6" name="sheet_cols" value="{{ old('sheet_cols', $template->sheet_cols ?? 1) }}"></div>
                        <div class="field"><label>Baris per lembar</label><input class="input" type="number" step="1" min="1" max="30" name="sheet_rows" value="{{ old('sheet_rows', $template->sheet_rows ?? 1) }}"></div>
                        <div class="field"><label>Jarak antar kolom (mm)</label><input class="input" type="number" step="0.1" min="0" max="50" name="gap_x" value="{{ old('gap_x', $template->gap_x ?? 0) }}"></div>
                        <div class="field"><label>Jarak antar baris (mm)</label><input class="input" type="number" step="0.1" min="0" max="50" name="gap_y" value="{{ old('gap_y', $template->gap_y ?? 0) }}"></div>
                        <div class="field"><label>Margin kiri (mm)</label><input class="input" type="number" step="0.1" min="0" max="100" name="margin_left" value="{{ old('margin_left', $template->margin_left ?? 0) }}"></div>
                        <div class="field"><label>Margin atas (mm)</label><input class="input" type="number" step="0.1" min="0" max="100" name="margin_top" value="{{ old('margin_top', $template->margin_top ?? 0) }}"></div>
                        <div class="field full"><label>Ukuran lembar</label>
                            <select class="select" name="sheet_page">
                                @foreach (\App\Models\PrintTemplate::SHEET_PAGES as $k => $lbl)<option value="{{ $k }}" @selected(old('sheet_page', $template->sheet_page ?? 'auto') === $k)>{{ $lbl }}</option>@endforeach
                            </select>
                            <div class="hint">Kertas gulungan / continuous: pilih &quot;Mengikuti susunan&quot;, isi jarak antar baris dengan celah antar label supaya satu halaman = satu langkah umpan kertas, dan margin atas 0. Stiker lembaran: pilih A4 dan isi margin kiri/atas serta jarak sesuai kemasan. Margin kiri juga dipakai sebagai margin kanan pada ukuran &quot;Mengikuti susunan&quot;.</div>
                            <div class="gp-box" id="gridPrev"></div>
                            <div class="hint" id="gridInfo"></div>
                        </div>
                    @endif
                    <div class="field full">
                        <label>Gambar latar (pindaian formulir / resi)</label>
                        @can('templates.manage')
                            <input class="input" type="file" name="background" id="bgFile" accept="image/jpeg,image/png,image/webp">
                        @endcan
                        <div id="bgTools" style="display:flex;gap:18px;align-items:center;flex-wrap:wrap;margin-top:8px" hidden>
                            <label class="chk">Transparansi <input type="range" id="bgOpacity" min="10" max="100" value="60" style="width:140px"></label>
                            @can('templates.manage')
                                <label class="chk"><input type="checkbox" name="remove_background" value="1" id="bgRemove"> Hapus gambar latar</label>
                            @endcan
                        </div>
                        <div class="hint">Pindai atau foto formulir/resi ekspedisi, lalu unggah di sini supaya posisi isian bisa diatur tepat di atas gambarnya. Gambar diregangkan memenuhi seluruh kertas, jadi pakai pindaian yang perbandingan sisinya sama dengan ukuran kertas di atas. Hanya tampil di pratinjau, tidak ikut tercetak. JPG, PNG, atau WebP, maks. 2 MB; tersimpan bersama template.</div>
                    </div>
                    <div class="field full">
                        <button class="btn btn-outline" type="button" id="fitBtn" disabled>Sesuaikan isian ke ukuran baru</button>
                        <div class="hint" id="fitHint">Ubah ukuran kertas atau orientasi dulu, lalu tekan tombol ini agar posisi, lebar, dan font semua isian ikut menyesuaikan secara proporsional. Angka yang sudah kamu atur tidak berubah sendiri sebelum tombol ditekan. Hasilnya tetap perlu dicek di pratinjau dan baru tersimpan setelah template disimpan.</div>
                    </div>
                    <div class="field full">
                        <label class="chk"><input type="checkbox" name="with_captions" value="1" @checked($hasOld ? (bool) old('with_captions') : $template->with_captions)> Cetak judul isian (mis. "No. Resi: ...")</label>
                        <div class="hint">Matikan bila dicetak di formulir/label ekspedisi yang judulnya sudah tercetak. Nyalakan bila dicetak di kertas kosong. Judul tetap (&quot;Kepada&quot;/&quot;Dari&quot;) tidak terpengaruh.</div>
                    </div>
                </div>

                <div class="table-wrap" style="margin-top:18px">
                    <table class="tpl-table">
                        <thead><tr><th>ISIAN</th><th>X (mm)</th><th>Y (mm)</th><th>LEBAR</th><th>FONT (pt)</th><th>TEBAL</th></tr></thead>
                        <tbody>
                        @foreach ($fields as $key => $f)
                            @php $group = \App\Models\PrintTemplate::FIELDS[$key][0]; @endphp
                            @if ($group !== $lastGroup)
                                <tr class="grp"><th colspan="6">{{ $group }}</th></tr>
                                @php $lastGroup = $group; @endphp
                            @endif
                            @php
                                $p = "fields.{$key}";
                                $on = $hasOld ? (bool) old($p.'.on') : $f['on'];
                                $bold = $hasOld ? (bool) old($p.'.bold') : $f['bold'];
                            @endphp
                            <tr data-key="{{ $key }}">
                                <td><label class="chk"><input type="checkbox" name="fields[{{ $key }}][on]" value="1" @checked($on)> {{ \App\Models\PrintTemplate::caption($key) }}</label></td>
                                <td><input class="input num" type="number" step="0.1" min="0" name="fields[{{ $key }}][x]" value="{{ old($p.'.x', $f['x']) }}"></td>
                                <td><input class="input num" type="number" step="0.1" min="0" name="fields[{{ $key }}][y]" value="{{ old($p.'.y', $f['y']) }}"></td>
                                <td><input class="input num" type="number" step="0.1" min="5" name="fields[{{ $key }}][w]" value="{{ old($p.'.w', $f['w']) }}"></td>
                                <td><input class="input num" type="number" step="0.5" min="5" max="48" name="fields[{{ $key }}][size]" value="{{ old($p.'.size', $f['size']) }}"></td>
                                <td><input type="checkbox" name="fields[{{ $key }}][bold]" value="1" @checked($bold)></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($isDirect && ! $isSaved && $hasDefault)
                    <div class="tpl-note">Antar Langsung belum punya template sendiri, jadi mencetak mengikuti template default. Isian di bawah adalah template default; ubah lalu simpan untuk membuat template khusus Antar Langsung.</div>
                @endif
                @if (! $isDefault && ! $isDirect && ! $isSaved && $hasDefault)
                    <div class="tpl-note">{{ $expedition->name }} belum punya template sendiri, jadi mencetak mengikuti template default. Isian di bawah adalah template default; ubah lalu simpan untuk membuat template khusus {{ $expedition->name }}.</div>
                @endif
                @if ($isDefault)
                    @can('templates.manage')
                        <label class="tpl-apply" style="display:flex;gap:8px;align-items:flex-start;margin:12px 0;font-size:13px">
                            <input type="checkbox" name="apply_all" value="1" id="applyAll" data-names="{{ implode(', ', $overrides) }}" style="margin-top:3px" @checked($hasOld ? old('apply_all') : true)>
                            <span>
                                <strong>Terapkan ke semua ekspedisi</strong> (ukuran kertas dan semua isian {{ \App\Models\PrintTemplate::TYPES[$type] }}).
                                <span class="hint" style="display:block;margin:2px 0 0">
                                    @if (count($overrides))
                                        Template khusus {{ count($overrides) }} ekspedisi ({{ implode(', ', $overrides) }}) akan dihapus dan diganti mengikuti default ini.
                                    @else
                                        Saat ini tidak ada ekspedisi yang punya template {{ strtolower(\App\Models\PrintTemplate::TYPES[$type]) }} sendiri, jadi semuanya sudah mengikuti default. Hanya jenis ini yang terpengaruh.
                                    @endif
                                </span>
                            </span>
                        </label>
                    @endcan
                @endif
                <div class="tpl-actions">
                    @can('templates.manage')
                        <button class="btn btn-solid" type="submit">Simpan template</button>
                        @if ($isSaved)<button class="btn btn-outline" type="submit" form="resetForm">{{ ! $isDefault && $hasDefault ? 'Kembalikan ke default' : 'Kembalikan ke bawaan' }}</button>@endif
                    @else
                        <span class="hint" style="margin:0">Anda hanya dapat melihat template. Hubungi Administrator untuk mengubahnya.</span>
                    @endcan
                    <span class="hint" style="margin:0">{{ $isSaved ? 'Template tersimpan untuk '.$scopeName.'.' : 'Belum disimpan — '.($isDefault ? 'mencetak memakai tata letak bawaan.' : ($hasDefault ? 'mencetak mengikuti template default.' : 'mencetak memakai tata letak bawaan.')) }}</span>
                </div>
            </div>
        </div>
    </form>

    @if ($isSaved)
        <form id="resetForm" method="POST" action="{{ $destroyUrl }}" onsubmit="return confirm('Kembalikan template ini ke {{ ! $isDefault && $hasDefault ? 'template default' : 'tata letak bawaan' }}? Posisi yang sudah diatur akan hilang.')">
            @csrf @method('DELETE')
        </form>
    @endif
</div>

<script>
(function () {
    const form = document.getElementById('tplForm'), stage = document.getElementById('stage'), sheet = document.getElementById('sheet');
    const sample = @js($values), caps = @js(\App\Models\PrintTemplate::captions()), statics = @js(array_keys(\App\Models\PrintTemplate::STATIC_TEXT)), PAPERS = @js(\App\Models\PrintTemplate::PAPERS), keys = @js(array_keys($fields));
    const q = n => form.elements[n];
    const num = n => parseFloat(q(n).value) || 0;
    const els = {};
    let scale = 3;
    const fitBtn = document.getElementById('fitBtn');
    let base = null; // ukuran kertas acuan (saat dibuka / terakhir disesuaikan)

    function dims() {
        const paper = q('paper').value;
        if (paper === 'Custom' || !PAPERS[paper]) return [Math.max(20, num('width_mm')) || 100, Math.max(20, num('height_mm')) || 100];
        const [w, h] = PAPERS[paper];
        return q('orientation').value === 'landscape' ? [h, w] : [w, h];
    }

    function toggleCustom() {
        const custom = q('paper').value === 'Custom';
        document.querySelectorAll('.js-custom').forEach(e => e.hidden = !custom);
        document.querySelectorAll('.js-named').forEach(e => e.hidden = custom);
    }

    function render() {
        const [W, H] = dims();
        scale = Math.max(0.5, Math.min((stage.clientWidth - 24) / W, 620 / H));
        sheet.style.width = (W * scale) + 'px';
        sheet.style.height = (H * scale) + 'px';
        const ox = num('offset_x'), oy = num('offset_y'), withCaps = q('with_captions').checked;
        keys.forEach(k => {
            const n = 'fields[' + k + ']', d = els[k];
            d.style.left = ((num(n + '[x]') + ox) * scale) + 'px';
            d.style.top = ((num(n + '[y]') + oy) * scale) + 'px';
            d.style.width = (num(n + '[w]') * scale) + 'px';
            d.style.fontSize = Math.max(5, num(n + '[size]') * 0.3528 * scale) + 'px';
            d.style.fontWeight = q(n + '[bold]').checked ? '700' : '400';
            const on = q(n + '[on]').checked;
            d.hidden = !on;
            const tr = form.querySelector('tr[data-key="' + k + '"]');
            const out = on && (num(n + '[x]') + ox >= W || num(n + '[y]') + oy >= H);
            tr.classList.toggle('out', out);
            tr.title = out ? 'Posisi di luar area kertas, isian ini tidak akan tercetak' : '';
            d.textContent = (withCaps && statics.indexOf(k) < 0 ? caps[k] + ': ' : '') + (sample[k] || '');
        });
        renderGrid();
        if (base) updateFit();
    }

    // Denah susunan lembar label (hanya jenis label): kotak bernomor = urutan pengisian.
    function renderGrid() {
        const box = document.getElementById('gridPrev');
        if (!box) return;
        const d = dims(), w = d[0], h = d[1];
        const c = Math.max(1, Math.round(num('sheet_cols')) || 1), r = Math.max(1, Math.round(num('sheet_rows')) || 1);
        const gx = num('gap_x'), gy = num('gap_y'), ml = num('margin_left'), mt = num('margin_top');
        const isGrid = c > 1 || r > 1, a4 = q('sheet_page').value === 'A4';
        const fw = ml + c * w + (c - 1) * gx, fh = mt + r * h + (r - 1) * gy;
        const SW = !isGrid ? w : (a4 ? 210 : 2 * ml + c * w + (c - 1) * gx);
        const SH = !isGrid ? h : (a4 ? 297 : mt + r * (h + gy));
        const s = Math.min(300 / SW, 220 / SH);
        box.style.width = (SW * s) + 'px';
        box.style.height = (SH * s) + 'px';
        box.innerHTML = '';
        for (let i = 0; i < r; i++) {
            for (let j = 0; j < c; j++) {
                const cell = document.createElement('div');
                cell.className = 'gp-cell';
                cell.style.left = (((isGrid ? ml : 0) + j * (w + gx)) * s) + 'px';
                cell.style.top = (((isGrid ? mt : 0) + i * (h + gy)) * s) + 'px';
                cell.style.width = (w * s) + 'px';
                cell.style.height = (h * s) + 'px';
                cell.textContent = String(i * c + j + 1);
                box.appendChild(cell);
            }
        }
        const over = isGrid && a4 && (fw > 210.05 || fh > 297.05);
        const info = document.getElementById('gridInfo');
        info.textContent = isGrid
            ? 'Lembar ' + r1(SW) + ' × ' + r1(SH) + ' mm, ' + (c * r) + ' label per lembar; terisi dari kiri ke kanan, lalu ke bawah.' + (over ? ' Peringatan: susunan melebihi kertas A4.' : '')
            : 'Satu label per halaman (susunan 1 × 1).';
        info.style.color = over ? '#b91c1c' : '';
    }

    function r1(v) { return Math.round(v * 10) / 10; }
    function clamp(v, lo, hi) { return Math.max(lo, Math.min(hi, v)); }

    function updateFit() {
        const d = dims();
        fitBtn.disabled = Math.abs(d[0] - base[0]) < 0.05 && Math.abs(d[1] - base[1]) < 0.05;
        fitBtn.textContent = fitBtn.disabled ? 'Sesuaikan isian ke ukuran baru' : 'Sesuaikan isian: ' + r1(base[0]) + ' × ' + r1(base[1]) + ' → ' + r1(d[0]) + ' × ' + r1(d[1]) + ' mm';
    }

    // X dan lebar mengikuti rasio lebar kertas, Y mengikuti rasio tinggi, font mengikuti rasio yang lebih kecil.
    function fit() {
        const d = dims(), sx = d[0] / base[0], sy = d[1] / base[1], sf = Math.min(sx, sy);
        keys.forEach(k => {
            const n = 'fields[' + k + ']';
            q(n + '[x]').value = r1(num(n + '[x]') * sx);
            q(n + '[y]').value = r1(num(n + '[y]') * sy);
            q(n + '[w]').value = Math.max(5, r1(num(n + '[w]') * sx));
            q(n + '[size]').value = clamp(Math.round(num(n + '[size]') * sf * 2) / 2, 5, 48);
        });
        q('offset_x').value = clamp(r1(num('offset_x') * sx), -50, 50);
        q('offset_y').value = clamp(r1(num('offset_y') * sy), -50, 50);
        base = d;
        render();
    }

    function select(k) {
        keys.forEach(x => els[x].classList.toggle('sel', x === k));
        form.querySelectorAll('tr[data-key]').forEach(tr => tr.classList.toggle('sel', tr.dataset.key === k));
    }

    function startDrag(e, k) {
        e.preventDefault();
        const d = els[k], n = 'fields[' + k + ']';
        const sx = e.clientX, sy = e.clientY, x0 = num(n + '[x]'), y0 = num(n + '[y]');
        d.setPointerCapture(e.pointerId);
        select(k);
        const move = ev => {
            q(n + '[x]').value = Math.max(0, Math.round((x0 + (ev.clientX - sx) / scale) * 2) / 2);
            q(n + '[y]').value = Math.max(0, Math.round((y0 + (ev.clientY - sy) / scale) * 2) / 2);
            render();
        };
        const up = () => { d.removeEventListener('pointermove', move); d.removeEventListener('pointerup', up); };
        d.addEventListener('pointermove', move);
        d.addEventListener('pointerup', up);
    }

    // Gambar latar: di lapisan paling bawah, hanya untuk pratinjau.
    const bgDiv = document.createElement('div');
    bgDiv.style.cssText = 'position:absolute;left:0;top:0;right:0;bottom:0;background-repeat:no-repeat;background-size:100% 100%;pointer-events:none';
    sheet.appendChild(bgDiv);
    const bgTools = document.getElementById('bgTools'), bgOpacity = document.getElementById('bgOpacity');
    const bgFile = q('background'), bgRemove = q('remove_background');
    let bgUrl = sheet.getAttribute('data-bg') || '', bgObj = null;
    function applyBg() {
        const show = bgUrl && !(bgRemove && bgRemove.checked);
        bgDiv.style.backgroundImage = show ? 'url("' + bgUrl + '")' : 'none';
        bgDiv.style.opacity = bgOpacity.value / 100;
        bgTools.hidden = !bgUrl;
    }
    function resetBgFile() { bgUrl = sheet.getAttribute('data-bg') || ''; applyBg(); }
    if (bgFile) {
        bgFile.addEventListener('change', function () {
            const f = bgFile.files[0];
            if (bgObj) { URL.revokeObjectURL(bgObj); bgObj = null; }
            if (!f) { resetBgFile(); return; }
            if (f.size > 2097152) { alert('Gambar latar maksimal 2 MB. Perkecil dulu ukurannya.'); bgFile.value = ''; resetBgFile(); return; }
            bgObj = URL.createObjectURL(f);
            bgUrl = bgObj;
            if (bgRemove) bgRemove.checked = false;
            applyBg();
        });
    }
    if (bgRemove) bgRemove.addEventListener('change', applyBg);
    bgOpacity.addEventListener('input', applyBg);
    applyBg();

    keys.forEach(k => {
        const d = document.createElement('div');
        d.className = 'pv-f';
        d.addEventListener('pointerdown', e => startDrag(e, k));
        sheet.appendChild(d);
        els[k] = d;
    });
    form.querySelectorAll('tr[data-key]').forEach(tr => tr.addEventListener('focusin', () => select(tr.dataset.key)));
    form.addEventListener('input', render);
    form.addEventListener('change', () => { toggleCustom(); render(); });
    window.addEventListener('resize', render);
    fitBtn.addEventListener('click', fit);
    const applyAll = q('apply_all');
    if (applyAll) {
        form.addEventListener('submit', function (e) {
            const names = applyAll.getAttribute('data-names');
            if (applyAll.checked && names && !confirm('Template khusus ekspedisi berikut akan dihapus dan diganti default ini:\n' + names + '\n\nLanjutkan?')) {
                e.preventDefault();
            }
        });
    }
    toggleCustom();
    base = dims();
    render();
})();
</script>
@endsection
