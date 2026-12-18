<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;

/**
 * Pengurutan kolom daftar di SERVER: berlaku untuk seluruh data yang terfilter, bukan hanya
 * 15 baris yang tampil di halaman itu (pengurutan lewat JavaScript hanya menata baris di layar).
 *
 * Alur: controller mendaftarkan kolom yang boleh diurutkan (kunci di URL => aturan urut), lalu
 *   $sort = TableSort::from($request, [...]);
 *   $sort->apply($query, fn ($q) => $q->orderByDesc('tanggal'))->paginate(15)->withQueryString();
 * Di view, judul kolom memakai <x-sort-th :sort="$sort" by="kunci">.
 *
 * Kunci di URL (?sort=) hanya dikenali bila terdaftar, jadi nama kolom dari URL tidak pernah
 * masuk ke SQL. Klik judul kolom: naik (asc) → turun (desc) → kembali ke urutan awal.
 */
final class TableSort
{
    /** @param array<string, Closure(Builder, string): void> $columns */
    private function __construct(
        private readonly Request $request,
        private readonly array $columns,
        public readonly ?string $key,
        public readonly string $dir,
    ) {}

    /** @param array<string, Closure(Builder, string): void> $columns kunci URL => aturan urut */
    public static function from(Request $request, array $columns): self
    {
        $key = $request->query('sort');
        $key = is_string($key) && array_key_exists($key, $columns) ? $key : null;
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        return new self($request, $columns, $key, $dir);
    }

    /** Ada kolom yang diurutkan di server pada halaman ini? */
    public function enabled(): bool
    {
        return $this->columns !== [];
    }

    /** Kolom ini terdaftar untuk diurutkan di server? */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->columns);
    }

    /**
     * Terapkan urutan pilihan pengguna, lalu urutan awal sebagai pembeda sekaligus
     * penjaga agar baris tidak berpindah-pindah antarhalaman saat nilainya sama.
     *
     * @param  Closure(Builder): mixed  $default
     */
    public function apply(Builder $query, Closure $default): Builder
    {
        if ($this->key !== null) {
            ($this->columns[$this->key])($query, $this->dir);
        }

        $default($query);

        return $query;
    }

    public function ariaSort(string $key): ?string
    {
        return $this->key === $key ? ($this->dir === 'desc' ? 'descending' : 'ascending') : null;
    }

    /** Tautan untuk judul kolom: pertahankan filter, kembali ke halaman 1. */
    public function url(string $key): string
    {
        $next = match (true) {
            $this->key !== $key => ['sort' => $key, 'dir' => 'asc'],
            $this->dir === 'asc' => ['sort' => $key, 'dir' => 'desc'],
            default => ['sort' => null, 'dir' => null],
        };

        return $this->request->fullUrlWithQuery($next + ['page' => null]);
    }

    /** Isian tersembunyi agar urutan tidak hilang saat formulir filter dikirim. */
    public function hidden(): HtmlString
    {
        if ($this->key === null) {
            return new HtmlString('');
        }

        return new HtmlString(
            '<input type="hidden" name="sort" value="'.e($this->key).'">'
            .'<input type="hidden" name="dir" value="'.e($this->dir).'">'
        );
    }

    // ---------- Aturan urut siap pakai ----------
    // Semua: sel kosong (NULL) selalu di bawah, huruf besar/kecil tidak dibedakan pada teks.

    /** Kolom angka atau tanggal pada tabel utama; $then = kolom pembeda yang ikut arah yang sama. */
    public static function column(string $column, ?string $then = null): Closure
    {
        return function (Builder $q, string $dir) use ($column, $then) {
            self::order($q, self::col($q, $column), $dir, false);

            if ($then !== null) {
                $q->orderBy($q->getModel()->qualifyColumn($then), self::dir($dir));
            }
        };
    }

    /** Kolom teks pada tabel utama. */
    public static function text(string $column): Closure
    {
        return fn (Builder $q, string $dir) => self::order($q, self::col($q, $column), $dir, true);
    }

    /** Teks dari tabel lain lewat kunci asing (mis. nama pengirim lewat sender_id). */
    public static function through(string $foreignKey, string $table, string $column): Closure
    {
        return self::custom(fn (Builder $q, Closure $w) => sprintf(
            '(select %s from %s where %s = %s)',
            $w("$table.$column"), $w($table), $w("$table.id"), $w($q->getModel()->qualifyColumn($foreignKey))
        ));
    }

    /** Alias hasil withCount() dan sejenisnya (angka, tidak pernah kosong). */
    public static function alias(string $alias): Closure
    {
        return fn (Builder $q, string $dir) => $q->orderBy($alias, self::dir($dir));
    }

    /**
     * Urut menurut label tampilan sebuah enum, bukan nilai mentahnya di database.
     *
     * @param  \BackedEnum[]  $cases  enum yang punya metode label()
     */
    public static function labels(string $column, array $cases): Closure
    {
        return self::custom(function (Builder $q, Closure $w) use ($column, $cases) {
            $when = array_map(
                fn ($c) => sprintf('when %s then %s', self::literal($c->value), self::literal($c->label())),
                $cases
            );

            return sprintf('case %s %s end', $w($q->getModel()->qualifyColumn($column)), implode(' ', $when));
        });
    }

    /**
     * Ungkapan SQL sendiri. $sql menerima (Builder, fungsi pembungkus nama kolom) dan mengembalikan teks SQL;
     * pakai pembungkus untuk setiap nama tabel/kolom, dan literal() untuk nilai tetap.
     *
     * @param  Closure(Builder, Closure): string  $sql
     */
    public static function custom(Closure $sql, bool $text = true): Closure
    {
        return fn (Builder $q, string $dir) => self::order($q, $sql($q, self::wrapper($q)), $dir, $text);
    }

    /** Nilai tetap milik aplikasi (bukan masukan pengguna) sebagai literal teks SQL. */
    public static function literal(string $value): string
    {
        return "'".str_replace("'", "''", $value)."'";
    }

    // ---------- Internal ----------

    private static function order(Builder $q, string $sql, string $dir, bool $text): void
    {
        $expr = $text ? "lower({$sql})" : $sql;

        $q->orderByRaw("({$sql}) is null")
            ->orderByRaw($expr.' '.self::dir($dir));
    }

    private static function dir(string $dir): string
    {
        return $dir === 'desc' ? 'desc' : 'asc';
    }

    private static function col(Builder $q, string $column): string
    {
        return self::wrapper($q)($q->getModel()->qualifyColumn($column));
    }

    private static function wrapper(Builder $q): Closure
    {
        $grammar = $q->getQuery()->getGrammar();

        return fn (string $name) => $grammar->wrap($name);
    }
}
