@php
    $when = fn ($k) => ($v = \App\Models\Setting::get("rates.{$k}.updated_at")) ? \Carbon\Carbon::parse($v)->format('d/m/Y H:i') : null;
    $sources = ['bank' => 'Kurs Bank', 'tax' => 'Kurs Pajak'];
@endphp
<div class="panel" style="margin-bottom:20px">
    <div class="section-head" style="margin-bottom:12px">
        <div>
            <h3>Pembaruan kurs</h3>
            <p>Nilai dalam Rupiah per 1 satuan mata uang. Kurs Bank memakai kurs tengah Bank Indonesia (rata-rata kurs jual dan beli). Kurs Pajak memakai KMK Menteri Keuangan yang berlaku mingguan. Diperbarui otomatis dua kali sehari.</p>
        </div>
        @can('currencies.refresh')
            <form method="POST" action="{{ route('currencies.refresh') }}">
                @csrf
                <button class="btn btn-solid" type="submit">Perbarui Kurs Sekarang</button>
            </form>
        @endcan
    </div>
    <div class="kv">
        @foreach ($sources as $k => $label)
            @php $at = $when($k); $info = \App\Models\Setting::get("rates.{$k}.info"); $err = \App\Models\Setting::get("rates.{$k}.error"); @endphp
            <div>
                <small>{{ $label }}</small>
                <b>{{ $at ? 'Diperbarui '.$at : 'Belum pernah diperbarui' }}</b>
                @if ($info)<small>{{ $info }}</small>@endif
                @if ($err)<small style="color:#b91c1c">Gagal terakhir: {{ $err }}</small>@endif
            </div>
        @endforeach
    </div>
</div>
