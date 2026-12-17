@extends('layouts.app')
@section('title', 'Dashboard')
@section('crumb', 'Dashboard')
@section('content')
@php
    $h = (int) now()->format('G');
    $greet = $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 18 ? 'Selamat sore' : 'Selamat malam'));
    $first = \Illuminate\Support\Str::before(auth()->user()->name, ' ');
    $pct = $confirmableMonth > 0 ? round($confirmedMonth / $confirmableMonth * 100) : 0;
@endphp

<section class="welcome">
    <div>
        <div class="eyebrow">PUSAT KENDALI OPERASIONAL</div>
        <h1>{{ $greet }}, {{ $first }}</h1>
        <p>Pantau aktivitas pengiriman dan administrasi Anda dalam satu tempat.</p>
    </div>
    <div class="date-chip"><x-icon name="calendar" :size="16" /><strong>{{ now()->locale('id')->translatedFormat('l, j F Y') }}</strong></div>
</section>

<section class="hero">
    <div class="hero-copy">
        <div class="hero-tag"><x-icon name="sparkle" :size="14" /> SISTEM MANAJEMEN EKSPEDISI</div>
        <h2>Kelola pengiriman lebih mudah.</h2>
        <p>Semua proses pengiriman, konfirmasi tagihan, dan laporan operasional tersusun rapi dalam satu dashboard.</p>
        <div class="hero-actions">
            @can('shipments.create')<a class="btn btn-primary" href="{{ route('shipments.create') }}"><x-icon name="plus" :size="16" /> Buat Pengiriman <x-icon name="arrow-right" :size="16" /></a>@endcan
            @can('shipments.view')<a class="btn btn-ghost" href="{{ route('shipments.index') }}">Lihat daftar</a>@endcan
        </div>
    </div>
    <div class="hero-art" aria-hidden="true"><div class="box"><x-icon name="package" :size="38" /></div></div>
</section>

<section class="stats" aria-label="Ringkasan operasional">
    <article class="stat"><div class="stat-top"><div class="stat-icon blue"><x-icon name="package" :size="19" /></div><span class="stat-change">Hari ini</span></div><div class="stat-label">Pengiriman Hari Ini</div><div class="stat-value">{{ number_format($today) }}</div><div class="stat-note">Berdasarkan tanggal transaksi</div></article>
    <article class="stat"><div class="stat-top"><div class="stat-icon green"><x-icon name="check" :size="19" /></div><span class="stat-change">{{ $pct }}% terkonfirmasi</span></div><div class="stat-label">Pengiriman Bulan Ini</div><div class="stat-value">{{ number_format($month) }}</div><div class="stat-note">{{ number_format($confirmedMonth) }} sudah dikonfirmasi tagihan</div></article>
    <article class="stat"><div class="stat-top"><div class="stat-icon orange"><x-icon name="receipt" :size="19" /></div><span class="stat-change" style="background:#fff4e2;color:#b97917">Perlu dicek</span></div><div class="stat-label">Belum Dikonfirmasi</div><div class="stat-value">{{ number_format($unconfirmed) }}</div><div class="stat-note">Menunggu konfirmasi tagihan</div></article>
    <article class="stat"><div class="stat-top"><div class="stat-icon purple"><x-icon name="scale" :size="19" /></div><span class="stat-change" style="background:#f1eaff;color:#7653b6">Bulan ini</span></div><div class="stat-label">Total Berat</div><div class="stat-value">{{ number_format($weight, 0, ',', '.') }} <small style="font-size:12px">KG</small></div><div class="stat-note">Akumulasi seluruh kiriman bulan ini</div></article>
</section>

<section class="section-head"><div><h3>Akses cepat</h3><p>Pilih aktivitas yang ingin Anda kerjakan.</p></div></section>
<section class="workspace">
    <div class="panel">
        <div class="quick-grid">
            @can('shipments.create')<a class="quick-card" href="{{ route('shipments.create') }}"><span class="quick-icon"><x-icon name="package" :size="22" /></span><span class="quick-text"><strong>Pengiriman Barang</strong><span>Buat dan kelola data pengiriman</span></span><span class="quick-arrow"><x-icon name="chevron-right" :size="18" /></span></a>@endcan
            @can('invoices.create')<a class="quick-card" href="{{ route('invoice-confirmations.create') }}"><span class="quick-icon"><x-icon name="receipt" :size="22" /></span><span class="quick-text"><strong>Konfirmasi Tagihan</strong><span>Periksa dan konfirmasi tagihan</span></span><span class="quick-arrow"><x-icon name="chevron-right" :size="18" /></span></a>@endcan
            @can('shipments.view')<a class="quick-card" href="{{ route('shipments.index') }}"><span class="quick-icon"><x-icon name="list" :size="22" /></span><span class="quick-text"><strong>Daftar Pengiriman</strong><span>Lihat status semua pengiriman</span></span><span class="quick-arrow"><x-icon name="chevron-right" :size="18" /></span></a>@endcan
            @can('invoices.view')<a class="quick-card" href="{{ route('invoice-confirmations.index') }}"><span class="quick-icon"><x-icon name="file-text" :size="22" /></span><span class="quick-text"><strong>Hasil Konfirmasi</strong><span>Rekap hasil konfirmasi tagihan</span></span><span class="quick-arrow"><x-icon name="chevron-right" :size="18" /></span></a>@endcan
        </div>
    </div>
    <div class="panel">
        <div class="section-head"><div><h3>Aktivitas terbaru</h3><p>Ringkasan aktivitas sistem</p></div></div>
        <div class="activity-list">
            @forelse ($activities as $a)
                <div class="activity">
                    <div class="activity-symbol"><x-icon :name="$a['icon']" :size="17" /></div>
                    <div class="activity-body">
                        <div class="activity-title">{{ $a['title'] }}</div>
                        <div class="activity-desc">{{ $a['desc'] }}</div>
                        <span class="status {{ $a['class'] }}">{{ $a['pill'] }}</span>
                    </div>
                    <div class="activity-time">{{ $a['at']->isToday() ? $a['at']->format('H:i') : $a['at']->format('d/m H:i') }}</div>
                </div>
            @empty
                <div class="empty">Belum ada aktivitas.</div>
            @endforelse
        </div>
    </div>
</section>

<section class="bottom-grid">
    <div class="panel">
        <div class="section-head">
            <div><h3>Pengiriman terkini</h3><p>5 pengiriman terbaru</p></div>
            @can('shipments.view')<a class="text-link" href="{{ route('shipments.index') }}" style="text-decoration:none">Lihat daftar →</a>@endcan
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>NO. TRANSAKSI</th><th>PENERIMA / EKSPEDISI</th><th>STATUS</th></tr></thead>
                <tbody>
                @forelse ($latest as $s)
                    <tr>
                        <td class="doc-id">{{ $s->transaction_no }}</td>
                        <td><div class="client">{{ $s->recipient_name }}</div><div class="subline">{{ $s->carrierName() }}{{ $s->contact?->city ? ' · '.$s->contact->city : '' }}</div></td>
                        <td><span class="status-pill {{ ['draft' => 'gray', 'sent' => 'blue', 'confirmed' => ''][$s->status->value] }}">{{ $s->status->label() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty">Belum ada pengiriman.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="panel">
        <div class="section-head"><div><h3>Ringkasan bulan ini</h3><p>Progres konfirmasi dan sebaran ekspedisi</p></div></div>
        <div class="progress-label"><span>Pengiriman terkonfirmasi</span><span>{{ $confirmedMonth }} dari {{ $confirmableMonth }}</span></div>
        <div class="progress green"><span style="width:{{ $pct }}%"></span></div>
        <div class="nav-label" style="margin:22px 0 4px">PER EKSPEDISI</div>
        @php $max = max(1, $perExpedition->max('total') ?? 1); @endphp
        @forelse ($perExpedition as $r)
            <div class="progress-label"><span>{{ $r->expedition?->name ?? \App\Models\Shipment::DIRECT_LABEL }}</span><span>{{ $r->total }}</span></div>
            <div class="progress"><span style="width:{{ $r->total / $max * 100 }}%"></span></div>
        @empty
            <div class="empty">Belum ada data bulan ini.</div>
        @endforelse
    </div>
</section>
@endsection
