@props(['label' => 'Aksi'])
{{-- Menu aksi per baris tabel. Isi: <a class="act-item">, <hr class="act-sep">, atau <form><button class="act-item">. --}}
<details class="act-menu">
    <summary>{{ $label }} <x-icon name="chevron-down" :size="14" /></summary>
    <div class="act-list" role="menu">{{ $slot }}</div>
</details>
