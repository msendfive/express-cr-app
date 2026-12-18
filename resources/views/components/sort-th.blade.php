{{-- Judul kolom yang diurutkan di server (seluruh data, bukan hanya halaman ini). Lihat App\Support\TableSort. --}}
@props(['sort', 'by'])
<th {{ $attributes }} @if ($dir = $sort->ariaSort($by)) aria-sort="{{ $dir }}" @endif>
    <a class="th-sort" href="{{ $sort->url($by) }}" title="Urutkan menurut {{ mb_strtolower(trim((string) $slot)) }}">{{ $slot }}<span class="sort-ico" aria-hidden="true"></span></a>
</th>
