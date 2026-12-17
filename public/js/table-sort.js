/*!
 * Express — pengurutan tabel (sorting) otomatis.
 *
 * Berlaku untuk semua <table> di dalam .table-wrap. Klik judul kolom:
 * naik (A→Z) → turun (Z→A) → urutan awal.
 *
 * Opsi (opsional, lewat atribut HTML):
 *   <table data-no-sort>      tabel ini tidak dipakai sorting
 *   <th data-no-sort>         kolom ini tidak bisa diurutkan
 *   <td data-sort="123">      nilai khusus untuk pengurutan sel ini
 *
 * Kolom tanpa judul (mis. kolom tombol "Ubah") otomatis tidak bisa diurutkan.
 * Catatan: pengurutan hanya mengurutkan baris yang tampil di halaman saat ini.
 */
(function () {
    'use strict';

    // ---------- Gaya (disuntikkan sekali, memakai variabel warna dari express.css) ----------
    var css = '' +
        '.th-sort{display:inline-flex;align-items:center;gap:6px;border:0;background:none;padding:0;margin:0;' +
        'font:inherit;color:inherit;letter-spacing:inherit;text-transform:inherit;cursor:pointer;white-space:inherit;text-align:inherit}' +
        '.th-sort:hover{color:var(--navy,#173b67)}' +
        '.th-sort:focus-visible{outline:2px solid var(--blue,#3478c7);outline-offset:3px;border-radius:4px}' +
        '.sort-ico{display:inline-flex;flex-direction:column;gap:2px;color:#9aa6b8}' +
        '.sort-ico:before,.sort-ico:after{content:"";width:0;height:0;border-left:4px solid transparent;border-right:4px solid transparent;opacity:.45}' +
        '.sort-ico:before{border-bottom:5px solid currentColor}' +
        '.sort-ico:after{border-top:5px solid currentColor}' +
        'th[aria-sort] .th-sort{color:var(--navy,#173b67)}' +
        'th[aria-sort] .sort-ico{color:var(--blue,#3478c7)}' +
        'th[aria-sort=ascending] .sort-ico:before,th[aria-sort=descending] .sort-ico:after{opacity:1}' +
        'th[aria-sort=ascending] .sort-ico:after,th[aria-sort=descending] .sort-ico:before{opacity:.18}' +
        'th.num .th-sort,th[style*="right"] .th-sort{flex-direction:row-reverse}';
    var style = document.createElement('style');
    style.textContent = css;
    document.head.appendChild(style);

    // ---------- Pembaca nilai ----------
    var collator = new Intl.Collator('id', { numeric: true, sensitivity: 'base' });
    var RE_NUM = /^[-+]?\s*(?:Rp\.?\s*)?\d[\d.,]*(?:\s*[A-Za-z%]{1,4})?$/;
    var RE_DMY = /^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})(?:[ T]+(\d{1,2}):(\d{2}))?/;
    var RE_YMD = /^(\d{4})-(\d{2})-(\d{2})(?:[ T]+(\d{1,2}):(\d{2}))?/;

    function isEmpty(v) { return v === '' || v === '-' || v === '—' || v === '–'; }

    function parseDate(v) {
        var m = RE_DMY.exec(v), y, mo, d;
        if (m) { d = +m[1]; mo = +m[2]; y = +m[3]; }
        else if ((m = RE_YMD.exec(v))) { y = +m[1]; mo = +m[2]; d = +m[3]; }
        else return null;
        return Date.UTC(y, mo - 1, d, +(m[4] || 0), +(m[5] || 0));
    }

    // Format Indonesia: titik = ribuan, koma = desimal ("1.204,5 KG" → 1204.5)
    function parseNumber(v) {
        var s = v.replace(/^[-+]?\s*/, function (x) { return x.indexOf('-') > -1 ? '-' : ''; })
                 .replace(/Rp\.?\s*/i, '').replace(/\s*[A-Za-z%]+$/, '');
        var neg = s.charAt(0) === '-';
        s = s.replace(/^-/, '');
        var hasDot = s.indexOf('.') > -1, hasComma = s.indexOf(',') > -1;
        if (hasDot && hasComma) {
            if (s.lastIndexOf(',') > s.lastIndexOf('.')) s = s.replace(/\./g, '').replace(',', '.');
            else s = s.replace(/,/g, '');
        } else if (hasComma) {
            s = s.replace(',', '.');
        } else if (hasDot && /^\d{1,3}(\.\d{3})+$/.test(s)) {
            s = s.replace(/\./g, '');
        }
        var n = parseFloat(s);
        return isNaN(n) ? null : (neg ? -n : n);
    }

    function cellText(cell) {
        var d = cell.getAttribute('data-sort');
        return (d !== null ? d : cell.textContent).replace(/\s+/g, ' ').trim();
    }

    function detectType(values) {
        var filled = values.filter(function (v) { return !isEmpty(v); });
        if (!filled.length) return 'text';
        if (filled.every(function (v) { return parseDate(v) !== null; })) return 'date';
        if (filled.every(function (v) { return RE_NUM.test(v) && parseNumber(v) !== null; })) return 'number';
        return 'text';
    }

    // ---------- Inisialisasi per tabel ----------
    function init(table) {
        if (table.hasAttribute('data-no-sort') || !table.tHead || !table.tBodies.length) return;
        var tbody = table.tBodies[0];
        var headRow = table.tHead.rows[table.tHead.rows.length - 1];
        var cols = headRow.cells.length;

        // baris data = baris yang jumlah selnya sama dengan jumlah kolom (baris "Belum ada data" dilewati)
        var rows = Array.prototype.filter.call(tbody.rows, function (r) { return r.cells.length === cols; });
        if (rows.length < 2) return;
        rows.forEach(function (r, i) { r._origIndex = i; });

        var state = { col: -1, dir: 'none' };
        var cache = {};

        function keysFor(col) {
            if (cache[col]) return cache[col];
            var texts = rows.map(function (r) { return cellText(r.cells[col]); });
            var type = detectType(texts);
            var keys = texts.map(function (t) {
                if (isEmpty(t)) return null;
                if (type === 'date') return parseDate(t);
                if (type === 'number') return parseNumber(t);
                return t;
            });
            return (cache[col] = { type: type, keys: keys });
        }

        function apply() {
            var order = rows.map(function (r, i) { return i; });
            if (state.dir === 'none') {
                order.sort(function (a, b) { return rows[a]._origIndex - rows[b]._origIndex; });
            } else {
                var info = keysFor(state.col), sign = state.dir === 'asc' ? 1 : -1;
                order.sort(function (a, b) {
                    var ka = info.keys[a], kb = info.keys[b];
                    if (ka === null && kb === null) return a - b;
                    if (ka === null) return 1;            // sel kosong selalu di bawah
                    if (kb === null) return -1;
                    var c = info.type === 'text' ? collator.compare(ka, kb) : ka - kb;
                    return c !== 0 ? c * sign : a - b;     // stabil
                });
            }
            var frag = document.createDocumentFragment();
            order.forEach(function (i) { frag.appendChild(rows[i]); });
            // sisipkan sebelum baris non-data (jika ada), bukan setelahnya
            var firstOther = Array.prototype.filter.call(tbody.rows, function (r) { return rows.indexOf(r) === -1; })[0];
            tbody.insertBefore(frag, firstOther || null);

            Array.prototype.forEach.call(headRow.cells, function (th, i) {
                if (!th._sortable) return;
                if (i === state.col && state.dir !== 'none') th.setAttribute('aria-sort', state.dir === 'asc' ? 'ascending' : 'descending');
                else th.removeAttribute('aria-sort');
            });
        }

        Array.prototype.forEach.call(headRow.cells, function (th, col) {
            var label = th.textContent.trim();
            if (!label || th.hasAttribute('data-no-sort') || th.colSpan > 1) return;
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'th-sort';
            btn.title = 'Urutkan menurut ' + label.toLowerCase();
            while (th.firstChild) btn.appendChild(th.firstChild);
            var ico = document.createElement('span');
            ico.className = 'sort-ico';
            ico.setAttribute('aria-hidden', 'true');
            btn.appendChild(ico);
            th.appendChild(btn);
            th._sortable = true;
            btn.addEventListener('click', function () {
                if (state.col !== col) { state.col = col; state.dir = 'asc'; }
                else state.dir = state.dir === 'asc' ? 'desc' : state.dir === 'desc' ? 'none' : 'asc';
                apply();
            });
        });
    }

    function boot() {
        Array.prototype.forEach.call(document.querySelectorAll('.table-wrap table'), init);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();
})();
