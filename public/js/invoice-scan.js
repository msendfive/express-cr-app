/* Konfirmasi Tagihan: scan beruntun + rekonsiliasi tanpa memuat ulang halaman. */
(function () {
    'use strict';

    const scanForm = document.getElementById('scan-form');
    if (!scanForm) return;

    const input = document.getElementById('tracking_no');
    const statusEl = document.getElementById('scan-status');
    const soundBox = document.getElementById('scan-sound');
    const regions = {
        list: document.getElementById('draft-list'),
        recon: document.getElementById('recon'),
        choices: document.getElementById('scan-choices'),
    };

    // Preferensi bunyi diingat per peramban (aman bila penyimpanan diblokir).
    try { soundBox.checked = localStorage.getItem('scan-sound') !== 'off'; } catch (_) {}
    soundBox.addEventListener('change', () => {
        try { localStorage.setItem('scan-sound', soundBox.checked ? 'on' : 'off'); } catch (_) {}
        input.focus();
    });

    const LABEL = { added: 'Masuk', duplicate: 'Sudah ada', choices: 'Pilih', issue: 'Bermasalah', error: 'Gagal', ok: 'OK' };
    const PILL = { added: '', ok: '', duplicate: 'pending', choices: 'blue', issue: 'red', error: 'red' };
    const TONES = { added: [880], ok: [], choices: [660], duplicate: [520, 520], issue: [220, 220], error: [220, 220] };

    let audio = null;
    function beep(kind) {
        if (!soundBox.checked) return;
        try {
            audio = audio || new (window.AudioContext || window.webkitAudioContext)();
            if (audio.state === 'suspended') audio.resume();
            const t0 = audio.currentTime;
            (TONES[kind] || []).forEach((hz, i) => {
                const osc = audio.createOscillator();
                const gain = audio.createGain();
                osc.type = 'sine';
                osc.frequency.value = hz;
                gain.gain.value = 0.15;
                osc.connect(gain);
                gain.connect(audio.destination);
                osc.start(t0 + i * 0.18);
                osc.stop(t0 + i * 0.18 + 0.12);
            });
        } catch (_) { /* tanpa bunyi bila audio tidak tersedia */ }
    }

    function say(kind, text) {
        if (kind === 'ok' && !text) return;
        const pill = document.createElement('span');
        pill.className = 'status-pill ' + (PILL[kind] !== undefined ? PILL[kind] : 'red');
        pill.textContent = (LABEL[kind] || 'Info');
        while (statusEl.firstChild) statusEl.removeChild(statusEl.firstChild);
        statusEl.appendChild(pill);
        statusEl.appendChild(document.createTextNode(' ' + text));
        beep(kind);
    }

    // Ganti potongan HTML dari server, tetapi pertahankan harga yang sudah diketik.
    function swap(html) {
        const keep = new Map();
        document.querySelectorAll('input[name^="amount["]').forEach((el) => keep.set(el.name, el.value));
        Object.keys(regions).forEach((key) => {
            if (typeof html[key] === 'string') regions[key].innerHTML = html[key];
        });
        document.querySelectorAll('input[name^="amount["]').forEach((el) => {
            if (keep.has(el.name)) el.value = keep.get(el.name);
        });
    }

    function formData(form, submitter) {
        const fd = new FormData(form);
        if (submitter && submitter.name) fd.append(submitter.name, submitter.value);
        return fd;
    }

    function errorText(data, res) {
        if (data && data.errors) var first = Object.keys(data.errors).map(function (k) { return data.errors[k]; })[0];
            return Array.isArray(first) ? first[0] : first;
        if (data && data.message) return data.message;
        return 'Terjadi kesalahan (' + res.status + ').';
    }

    async function send(url, body) {
        try {
            const res = await fetch(url, {
                method: 'POST',
                body,
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            let data = null;
            try { data = await res.json(); } catch (_) { /* bukan JSON */ }

            if (res.status === 419) return say('error', 'Sesi habis. Muat ulang halaman lalu scan lagi.');
            if (data && data.html) swap(data.html);
            if (data && data.status) say(data.status, data.message || '');
            else if (!res.ok) say('error', errorText(data, res));
        } catch (_) {
            say('error', 'Koneksi gagal. Periksa jaringan lalu scan ulang.');
        }
    }

    // Permintaan diproses berurutan agar scan cepat tidak saling menimpa daftar di session.
    let queue = Promise.resolve();

    function refocus() {
        const active = document.activeElement;
        const typingAmount = active && active.matches && active.matches('input[name^="amount["]');
        if (!typingAmount) input.focus();
    }

    // Peramban lama belum punya event.submitter: catat tombol yang terakhir diklik.
    let lastSubmitter = null;
    document.addEventListener('click', (e) => {
        const b = e.target.closest ? e.target.closest('button[name],input[type=submit][name]') : null;
        lastSubmitter = b || null;
    });

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-ajax')) return;
        e.preventDefault();

        const isScan = form === scanForm;
        if (isScan && !input.value.trim()) { input.focus(); return; }

        const body = formData(form, e.submitter || lastSubmitter);
        lastSubmitter = null;
        const url = form.action;
        if (isScan) input.value = ''; // siap menerima scan berikutnya segera

        queue = queue.then(() => send(url, body)).then(refocus);
    });
})();
