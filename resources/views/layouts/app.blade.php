<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') - Express Development</title>
    @include('layouts.partials.head-meta')
    <script src="{{ asset('js/table-sort.js') }}?v={{ @filemtime(public_path('js/table-sort.js')) }}" defer></script>
</head>
<body>
@php
    $u = auth()->user();
    $company = \App\Models\CompanyProfile::induk()?->name ?? 'Express';
    $initials = \Illuminate\Support\Str::of($u->name)->explode(' ')->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join('');
    $roleName = ['ADM' => 'Administrator', 'EKS' => 'Ekspedisi'][$u->roles->first()?->name] ?? ($u->roles->first()?->name ?? 'Pengguna');
    // [ikon, teks, pola route aktif, [[permission, route], ...]] — link mengarah ke route pertama yang boleh dibuka pengguna
    $nav = [
        'MENU UTAMA' => [
            ['dashboard', 'Dashboard', ['dashboard'], [['dashboard.view', 'dashboard']]],
            ['package', 'Pengiriman Barang', ['shipments.*'], [
                ['shipments.view', 'shipments.index'], ['shipments.create', 'shipments.create'],
            ]],
            ['receipt', 'Konfirmasi Tagihan', ['invoice-confirmations.*'], [
                ['invoices.view', 'invoice-confirmations.index'], ['invoices.create', 'invoice-confirmations.create'],
            ]],
        ],
        'DATA MASTER' => [
            ['truck', 'Ekspedisi', ['expeditions.*'], [['expeditions.view', 'expeditions.index']]],
            ['currency', 'Mata Uang', ['currencies.*'], [['currencies.view', 'currencies.index']]],
            ['user', 'Pengirim', ['senders.*'], [['senders.view', 'senders.index']]],
            ['contacts', 'Kontak', ['contacts.*'], [['contacts.view', 'contacts.index']]],
        ],
        'PENGELOLAAN' => [
            ['users', 'Pengguna', ['users.*'], [['users.view', 'users.index']]],
            ['shield', 'Grup & Hak Akses', ['roles.*'], [['roles.view', 'roles.index']]],
            ['building', 'Perusahaan', ['companies.*'], [['company.manage', 'companies.index']]],
            ['sliders', 'Pengaturan', ['settings.general'], [['settings.manage', 'settings.general']]],
            ['panel', 'Template Cetak', ['print-templates.*'], [['templates.view', 'print-templates.index']]],
            ['history', 'Log Aktivitas', ['activity-logs.*'], [['logs.view', 'activity-logs.index']]],
        ],
    ];
@endphp
<div class="app">
    <aside class="sidebar" id="sidebar" aria-label="Sidebar">
        <a href="{{ route('dashboard') }}" class="brand" title="Express — Dashboard">
            <img class="brand-mark" src="{{ asset('images/logo.png') }}" alt="" width="40" height="40">
            <span class="brand-text"><span class="brand-name">EXPRESS</span><span class="brand-sub">{{ $company }}</span></span>
        </a>
        <nav class="nav" aria-label="Navigasi utama">
            @foreach ($nav as $label => $items)
                @php
                    $visible = collect($items)->map(function ($i) use ($u) {
                        [$icon, $text, $active, $links] = $i;
                        $link = collect($links)->first(fn ($l) => $u->can($l[0]));

                        return $link ? ['icon' => $icon, 'text' => $text, 'active' => $active, 'route' => $link[1]] : null;
                    })->filter();
                @endphp
                @if ($visible->isNotEmpty())
                    <div class="nav-label"><span>{{ $label }}</span></div>
                    @foreach ($visible as $item)
                        @php $isActive = request()->routeIs(...$item['active']); @endphp
                        <a href="{{ route($item['route']) }}" class="{{ $isActive ? 'active' : '' }}" title="{{ $item['text'] }}" @if ($isActive) aria-current="page" @endif>
                            <span class="ico"><x-icon :name="$item['icon']" :size="19" /></span><span class="nav-text">{{ $item['text'] }}</span>
                        </a>
                    @endforeach
                @endif
            @endforeach
        </nav>
        <div class="sidebar-bottom">
            <form method="POST" action="{{ route('logout') }}" class="profile">
                @csrf
                <a href="{{ route('profile.password.edit') }}" class="profile-link" title="{{ $u->name }} — ganti password">
                    <span class="avatar">{{ $initials }}</span>
                    <span class="profile-text"><span class="profile-name">{{ $u->name }}</span><span class="profile-role">{{ $roleName }}</span></span>
                </a>
                <button class="icon-btn" type="submit" aria-label="Keluar" title="Keluar"><x-icon name="logout" :size="18" /></button>
            </form>
        </div>
    </aside>
    <div class="mobile-overlay" id="overlay"></div>

    <main class="main">
        <header class="topbar">
            <div class="top-left">
                <button class="menu-toggle" id="menuToggle" type="button" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false"><x-icon name="menu" :size="20" /></button>
                <div class="crumb">Aplikasi <span class="crumb-sep">/</span> <b>@yield('crumb', 'Dashboard')</b></div>
            </div>
            <div class="top-right">
                @can('shipments.view')
                    <form method="GET" action="{{ route('shipments.index') }}" class="search" role="search">
                        <x-icon name="search" :size="16" />
                        <input name="q" type="search" placeholder="Cari No. Transaksi / Resi / Penerima..." aria-label="Cari pengiriman">
                        <input type="hidden" name="date_from" value="2000-01-01">
                    </form>
                @endcan
            </div>
        </header>
        <div class="content">
            @if ($errors->any())
                <div class="alert"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif
            @yield('content')
            <footer class="footer"><span>© {{ date('Y') }} Express · {{ $company }}</span><span>Web Dashboard</span></footer>
        </div>
    </main>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script>
    (function () {
        const sidebar = document.getElementById('sidebar'), overlay = document.getElementById('overlay'), btn = document.getElementById('menuToggle');
        const compact = window.matchMedia('(max-width: 1199px)');
        function setOpen(open) {
            sidebar.classList.toggle('open', open);
            overlay.classList.toggle('show', open);
            document.body.classList.toggle('nav-lock', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            btn.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        }
        btn.addEventListener('click', () => setOpen(!sidebar.classList.contains('open')));
        overlay.addEventListener('click', () => setOpen(false));
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && sidebar.classList.contains('open')) { setOpen(false); btn.focus(); } });
        // Pindah ke layar lebar: pastikan keadaan terbuka/tertutup direset
        (compact.addEventListener ? compact.addEventListener('change', () => setOpen(false)) : compact.addListener(() => setOpen(false)));
        // Menu aktif langsung terlihat di sidebar yang bisa di-scroll
        const active = sidebar.querySelector('.nav a.active');
        if (active) active.scrollIntoView({ block: 'nearest' });
    })();
    // Filter lipat di HP: tombol dibuat di sini agar tanpa JS filter tetap tampil.
    (function () {
        document.querySelectorAll('.filter-panel').forEach(function (panel) {
            const box = panel.querySelector('.filters');
            if (!box) return;
            let n = 0;
            box.querySelectorAll('select[name], input[name]:not([type=date]):not([type=hidden])').forEach(function (el) { if (el.value) n++; });
            const t = document.createElement('button');
            t.type = 'button'; t.className = 'filter-toggle';
            const label = document.createElement('span'); label.textContent = 'Filter & pencarian';
            t.appendChild(label);
            if (n) { const c = document.createElement('span'); c.className = 'filter-count'; c.textContent = n; t.appendChild(c); }
            t.setAttribute('aria-expanded', n ? 'true' : 'false');
            t.addEventListener('click', function () { t.setAttribute('aria-expanded', panel.classList.toggle('open') ? 'true' : 'false'); });
            panel.classList.add('js-filter');
            if (n) panel.classList.add('open');
            panel.insertBefore(t, panel.firstChild);
        });
    })();
    // Petunjuk "geser tabel" muncul hanya bila tabel lebih lebar dari layar (tablet/HP).
    (function () {
        function sync() {
            document.querySelectorAll('.table-wrap:not(.cards-wrap)').forEach(function (w) {
                const over = w.scrollWidth > w.clientWidth + 4;
                let h = w.previousElementSibling;
                if (!(h && h.classList.contains('scroll-hint'))) h = null;
                if (over && !h) {
                    h = document.createElement('div');
                    h.className = 'scroll-hint'; h.setAttribute('aria-hidden', 'true'); h.textContent = 'Geser tabel ke samping \u21C6';
                    w.parentNode.insertBefore(h, w);
                    w.addEventListener('scroll', function () { w.dataset.scrolled = '1'; h.classList.add('off'); }, { passive: true });
                }
                if (h) h.classList.toggle('off', !over || w.dataset.scrolled === '1');
            });
        }
        let tm;
        window.addEventListener('resize', function () { clearTimeout(tm); tm = setTimeout(sync, 150); });
        window.addEventListener('load', sync);
        sync();
    })();
    // Menu aksi per baris: daftar memakai position:fixed agar tidak terpotong tabel; letaknya dihitung saat dibuka.
    (function () {
        function place(menu) {
            const btn = menu.querySelector('summary'), list = menu.querySelector('.act-list');
            if (!btn || !list) return;
            const r = btn.getBoundingClientRect(), w = list.offsetWidth, h = list.offsetHeight, gap = 4, edge = 8;
            let left = Math.min(Math.max(r.right - w, edge), window.innerWidth - w - edge);
            let top = r.bottom + gap;
            if (top + h > window.innerHeight - edge && r.top - h - gap > edge) top = r.top - h - gap;
            list.style.left = left + 'px';
            list.style.top = Math.max(top, edge) + 'px';
        }
        function closeAll(except) {
            document.querySelectorAll('details.act-menu[open]').forEach(function (m) { if (m !== except) m.removeAttribute('open'); });
        }
        document.addEventListener('toggle', function (e) {
            const m = e.target;
            if (!(m instanceof HTMLElement) || !m.matches('details.act-menu')) return;
            if (m.open) { closeAll(m); place(m); }
        }, true);
        document.addEventListener('click', function (e) {
            const inside = e.target.closest('details.act-menu');
            if (!inside) { closeAll(null); return; }
            if (e.target.closest('.act-list a')) inside.removeAttribute('open');
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(null); });
        window.addEventListener('resize', function () { closeAll(null); });
        window.addEventListener('scroll', function (e) {
            if (e.target && e.target.closest && e.target.closest('.act-list')) return;
            closeAll(null);
        }, true);
    })();
    // Aksi tabel: label Detail/Lihat/Lacak/Ubah/Atur/Hapus menjadi ikon dengan tooltip.
    (function () {
        const icons = {
            detail: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-7 9.5-7 9.5 7 9.5 7-3.4 7-9.5 7-9.5-7-9.5-7Z"/><circle cx="12" cy="12" r="3"/></svg>',
            ubah: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5 4 4M4 20l4.2-.8L19 8.4a2.1 2.1 0 0 0-3-3L5.2 16.2 4 20Z"/></svg>',
            lacak: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h11v10H3z"/><path d="M14 9h4l3 3v4h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg>',
            hapus: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>'
        };
        document.querySelectorAll('.table-wrap .row-actions > a, .table-wrap .row-actions > form > button').forEach(function (el) {
            const label = (el.textContent || '').trim().toLowerCase();
            const key = label.includes('lacak') ? 'lacak' : label.includes('detail') || label.includes('lihat') ? 'detail' : (label.includes('ubah') || label.includes('edit') || label.includes('atur') ? 'ubah' : (label.includes('hapus') || label.includes('delete') ? 'hapus' : null));
            if (!key || el.dataset.iconized === '1') return;
            const name = key === 'lacak' ? 'Lacak paket' : key === 'detail' ? 'Lihat detail' : (key === 'ubah' ? (label.includes('atur') ? 'Atur hak akses' : 'Ubah data') : 'Hapus data');
            el.dataset.tooltip = name; el.setAttribute('aria-label', name); el.setAttribute('title', name);
            el.innerHTML = icons[key]; el.dataset.iconized = '1';
        });
    })();

    let toastTimer;
    function notify(msg) {
        const el = document.getElementById('toast'); el.textContent = msg; el.classList.add('show');
        clearTimeout(toastTimer); toastTimer = setTimeout(() => el.classList.remove('show'), 3200);
    }
    @if (session('ok')) notify(@js(session('ok'))); @endif
</script>
</body>
</html>
