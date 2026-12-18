<?php

namespace App\Http\Controllers;

use App\Enums\ShipmentStatus;
use App\Models\{CompanyProfile, Expedition, InvoiceConfirmation, Sender, Shipment};
use App\Services\InvoiceConfirmationService;
use App\Support\{PdfRenderer, SpreadsheetExporter, TableSort};
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class InvoiceConfirmationController extends Controller
{
    private const KEY = 'invoice_draft';

    private function allow(string $a): void
    {
        abort_unless(auth()->user()->can("invoices.$a"), 403);
    }

    /** @return array{expedition_id: int|null, ids: int[], issues: array<string, array{tracking_no: string, reason: string}>} */
    private function draft(Request $request): array
    {
        return $request->session()->get(self::KEY, []) + ['expedition_id' => null, 'ids' => [], 'issues' => []];
    }

    private function filters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from', now()->startOfMonth()->toDateString()),
            'date_to' => $request->query('date_to', now()->toDateString()),
            'expedition_id' => $request->query('expedition_id'),
            'company_id' => $request->query('company_id'),
            'q' => trim((string) $request->query('q', '')),
        ];
    }

    private function filtered(array $f)
    {
        return InvoiceConfirmation::query()
            ->whereDate('confirmed_date', '>=', $f['date_from'])
            ->whereDate('confirmed_date', '<=', $f['date_to'])
            ->when($f['expedition_id'], fn ($q, $v) => $q->where('expedition_id', $v))
            ->when($f['company_id'], fn ($q, $v) => $q->whereHas('items.shipment.sender', fn ($s) => $s->ofCompany($v)))
            // Cari: No. Konfirmasi, nama ekspedisi, No. Resi, No. Transaksi, atau Penerima.
            ->when($f['q'] !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereLike('confirmation_no', "%{$f['q']}%")
                ->orWhereHas('expedition', fn ($e) => $e->whereLike('name', "%{$f['q']}%"))
                ->orWhereHas('items', fn ($i) => $i->whereLike('tracking_no', "%{$f['q']}%")
                    ->orWhereHas('shipment', fn ($s) => $s->whereLike('transaction_no', "%{$f['q']}%")->orWhereLike('recipient_name', "%{$f['q']}%")))));
    }

    /** Daftar + rekap + ekspor (?export=xlsx|pdf) dalam satu halaman; ekspor mengikuti filter aktif. */
    public function index(Request $request)
    {
        $this->allow('view');

        $f = $this->filters($request);
        $export = $request->query('export');

        if (in_array($export, ['xlsx', 'pdf'], true)) {
            $this->allow('export');

            return $this->export($export, $f);
        }

        $sort = TableSort::from($request, $this->sortColumns());

        return view('invoice-confirmations.index', [
            'sort' => $sort,
            'rows' => $sort->apply(
                $this->filtered($f)->with('expedition')->withCount('items'),
                fn ($q) => $q->orderByDesc('confirmed_date')->orderByDesc('id')
            )->paginate(15)->withQueryString(),
            'totals' => $this->totals($f),
            'f' => $f,
            'expeditions' => Expedition::orderBy('name')->pluck('name', 'id'),
            'companies' => $this->companyOptions(),
        ]);
    }

    /** Kolom daftar yang bisa diurutkan: kunci di URL (?sort=) => aturan urut. */
    private function sortColumns(): array
    {
        return [
            'no' => TableSort::text('confirmation_no'),
            'date' => TableSort::column('confirmed_date', then: 'id'),
            'expedition' => TableSort::through('expedition_id', 'expeditions', 'name'),
            'items' => TableSort::alias('items_count'),
            'packages' => TableSort::column('total_packages'),
            'weight' => TableSort::column('total_weight'),
            'amount' => TableSort::column('total_amount'),
        ];
    }

    /** Pilihan filter perusahaan; "Pribadi" muncul bila ada pengirim pribadi. */
    private function companyOptions()
    {
        $options = CompanyProfile::orderBy('name')->pluck('name', 'id');

        return Sender::where('is_personal', true)->exists()
            ? $options->put(Shipment::PERSONAL_LABEL_KEY, Shipment::PERSONAL_LABEL)
            : $options;
    }

    private function totals(array $f): array
    {
        $t = $this->filtered($f)->selectRaw(
            'count(*) as c, coalesce(sum(total_packages),0) as p, coalesce(sum(total_weight),0) as w, coalesce(sum(total_amount),0) as a'
        )->first();

        return ['count' => (int) $t->c, 'packages' => (int) $t->p, 'weight' => (float) $t->w, 'amount' => (float) $t->a];
    }

    private function export(string $type, array $f)
    {
        // Ekspor diurutkan dari yang terlama (urutan laporan), berbeda dari tampilan layar.
        $rows = $this->filtered($f)->with(['expedition', 'items.shipment.sender.company'])
            ->orderBy('confirmed_date')->orderBy('id')->get();
        $stamp = now()->format('Ymd-His');

        if ($type === 'xlsx') {
            $lines = [];
            foreach ($rows as $c) {
                foreach ($c->items as $i) {
                    $lines[] = [
                        $c->confirmation_no, $c->confirmed_date->format('d/m/Y'), (string) $c->expedition?->name,
                        $i->tracking_no, (string) $i->shipment?->transaction_no, (string) $i->shipment?->recipient_name,
                        (float) ($i->shipment?->weight_kg ?? 0), (float) $i->amount, (string) $i->shipment?->companyLabel(),
                    ];
                }
            }

            return SpreadsheetExporter::download(
                "laporan-konfirmasi-tagihan-{$stamp}.xlsx", 'Konfirmasi Tagihan',
                ['No. Konfirmasi', 'Tanggal', 'Ekspedisi', 'No. Resi', 'No. Transaksi', 'Penerima', 'Berat (KG)', 'Harga', 'Perusahaan'],
                $lines,
                [7]
            );
        }

        return PdfRenderer::download('reports.pdf.invoices', [
            'rows' => $rows, 'totals' => $this->totals($f), 'f' => $f,
            'company' => $f['company_id'] === Shipment::PERSONAL_LABEL_KEY
                ? Shipment::PERSONAL_LABEL
                : (($f['company_id'] ? CompanyProfile::whereKey($f['company_id'])->value('name') : null) ?? CompanyProfile::induk()?->name),
        ], "laporan-konfirmasi-tagihan-{$stamp}.pdf");
    }

    public function create(Request $request)
    {
        $this->allow('create');

        return view('invoice-confirmations.create', ['state' => $this->state($request)]);
    }

    /**
     * Tambah kiriman ke daftar sementara hanya dengan No. Resi (diketik atau hasil scan barcode).
     * Ekspedisi diambil dari kiriman yang ditemukan. Jika resi yang sama ada di beberapa
     * ekspedisi (diizinkan: unik per ekspedisi), pengguna diminta memilih salah satu.
     * Permintaan JSON (scan beruntun) mendapat potongan HTML terbaru; permintaan biasa di-redirect.
     */
    public function add(Request $request)
    {
        $this->allow('create');
        $data = $request->validate([
            'tracking_no' => ['required_without:shipment_id', 'nullable', 'string', 'max:50'],
            'shipment_id' => ['nullable', 'integer'],
        ]);

        $result = $this->tryAdd($request, $data['tracking_no'] ?? null, isset($data['shipment_id']) ? (int) $data['shipment_id'] : null);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => $result['status'],
                'message' => $result['message'],
                'html' => $this->fragments($request, $result['choices'] ?? [], $request->input('tracking_no')),
            ]);
        }

        return match ($result['status']) {
            'added' => back(),
            'choices' => back()->withInput()->with('choices', $result['choices']),
            default => back()->withErrors(['tracking_no' => $result['message']])->withInput(),
        };
    }

    public function remove(Request $request, int $shipmentId)
    {
        $this->allow('create');
        $draft = $this->draft($request);
        $draft['ids'] = array_values(array_diff($draft['ids'], [$shipmentId]));
        $request->session()->put(self::KEY, $draft);

        return $this->respondState($request);
    }

    public function clear(Request $request)
    {
        $this->allow('create');
        $request->session()->forget(self::KEY);

        return $this->respondState($request);
    }

    /** Hapus catatan resi bermasalah: satu resi (tracking_no) atau semuanya bila tidak disebut. */
    public function dismissIssues(Request $request)
    {
        $this->allow('create');
        $draft = $this->draft($request);

        if ($no = $this->normalize((string) $request->input('tracking_no'))) {
            unset($draft['issues'][mb_strtolower($no)]);
        } else {
            $draft['issues'] = [];
        }
        $request->session()->put(self::KEY, $draft);

        return $this->respondState($request);
    }

    /** Buang karakter kontrol (CR/LF/tab sisa scanner) dan spasi di tepi. */
    private function normalize(string $value): string
    {
        return trim(preg_replace('/[\x00-\x1F\x7F]+/', '', $value) ?? $value);
    }

    /** @return array{status: string, message: string, choices?: array} */
    private function tryAdd(Request $request, ?string $trackingNo, ?int $shipmentId): array
    {
        $draft = $this->draft($request);
        $no = $this->normalize((string) $trackingNo);

        // Pencocokan tidak peka huruf besar/kecil (aman di MySQL maupun PostgreSQL).
        // Kiriman antar langsung (tanpa ekspedisi) tidak punya tagihan ekspedisi, jadi tidak ikut dicocokkan.
        $matches = Shipment::with('expedition')->whereNotNull('expedition_id')
            ->when($no !== '', fn ($q) => $q->whereRaw('lower(tracking_no) = ?', [mb_strtolower($no)]))
            ->when($shipmentId, fn ($q, $id) => $q->whereKey($id))
            ->get();

        $label = $no !== '' ? $no : (string) ($matches->first()?->tracking_no ?? $shipmentId);

        if ($matches->isEmpty()) {
            return $this->issue($request, $draft, $label, 'Tidak ada di sistem', 'No. Resi tidak ditemukan.');
        }

        $open = $matches->reject(fn (Shipment $s) => $s->status === ShipmentStatus::Confirmed);
        if ($open->isEmpty()) {
            return $this->issue($request, $draft, $label, 'Sudah dikonfirmasi', 'No. Resi ini sudah dikonfirmasi.');
        }

        // Satu konfirmasi = satu ekspedisi: bila daftar sudah berisi, resi harus dari ekspedisi yang sama.
        if ($draft['ids']) {
            $same = $open->where('expedition_id', (int) $draft['expedition_id']);
            if ($same->isEmpty()) {
                $name = Expedition::whereKey($draft['expedition_id'])->value('name');
                $other = $open->first()->expedition?->name ?? 'lain';

                return $this->issue($request, $draft, $label, "Milik ekspedisi {$other}",
                    "No. Resi ini bukan milik ekspedisi {$name}. Satu konfirmasi hanya untuk satu ekspedisi: posting atau kosongkan daftar sementara dulu.");
            }
            $open = $same;
        }

        if ($open->count() > 1) {
            return [
                'status' => 'choices',
                'message' => 'No. Resi ada di lebih dari satu ekspedisi. Pilih salah satu.',
                'choices' => $open->map(fn (Shipment $s) => [
                    'id' => $s->id,
                    'expedition' => $s->expedition?->name,
                    'transaction_no' => $s->transaction_no,
                    'recipient' => $s->recipient_name,
                ])->values()->all(),
            ];
        }

        $shipment = $open->first();
        if (in_array($shipment->id, $draft['ids'])) {
            return ['status' => 'duplicate', 'message' => 'No. Resi sudah ada di daftar.'];
        }

        $draft['expedition_id'] = (int) $shipment->expedition_id;
        $draft['ids'][] = $shipment->id;
        unset($draft['issues'][mb_strtolower($shipment->tracking_no)]); // yang tadinya bermasalah kini beres
        $request->session()->put(self::KEY, $draft);

        return ['status' => 'added', 'message' => "{$shipment->tracking_no} · {$shipment->recipient_name}"];
    }

    /** Catat resi yang bermasalah supaya muncul di rekonsiliasi (tidak hilang bersama pesan error). */
    private function issue(Request $request, array $draft, string $no, string $reason, string $message): array
    {
        $draft['issues'][mb_strtolower($no)] = ['tracking_no' => $no, 'reason' => $reason];
        $request->session()->put(self::KEY, $draft);

        return ['status' => 'issue', 'message' => $message];
    }

    /** Daftar kiriman dalam draft; yang terakhir dipindai tampil paling atas. */
    private function draftItems(array $draft): Collection
    {
        if (! $draft['ids']) {
            return collect();
        }

        $byId = Shipment::whereIn('id', $draft['ids'])->get()->keyBy('id');

        return collect(array_reverse($draft['ids']))->map(fn ($id) => $byId->get($id))->filter()->values();
    }

    /**
     * Kiriman berstatus Terkirim milik ekspedisi yang sama, bertanggal di antara kiriman yang
     * sudah dipindai, tetapi belum ada di daftar: kandidat "belum muncul di tagihan".
     *
     * @return array{rows: Collection, total: int}
     */
    private function missing(array $draft, Collection $items): array
    {
        if (! $draft['expedition_id'] || $items->isEmpty()) {
            return ['rows' => collect(), 'total' => 0];
        }

        $dates = $items->map(fn (Shipment $s) => $s->transaction_date->toDateString())->sort()->values();

        $q = Shipment::where('expedition_id', $draft['expedition_id'])
            ->where('status', ShipmentStatus::Sent->value)
            ->whereBetween('transaction_date', [$dates->first(), $dates->last()])
            ->whereNotIn('id', $draft['ids']);

        return [
            'rows' => (clone $q)->orderBy('transaction_date')->orderBy('id')->limit(200)->get(),
            'total' => (clone $q)->count(),
        ];
    }

    private function state(Request $request): array
    {
        $draft = $this->draft($request);
        $items = $this->draftItems($draft);
        $missing = $this->missing($draft, $items);

        return [
            'expedition' => $draft['expedition_id'] ? Expedition::whereKey($draft['expedition_id'])->value('name') : null,
            'items' => $items,
            'weight' => $items->sum('weight_kg'),
            'issues' => array_values($draft['issues']),
            'missing' => $missing['rows'],
            'missing_total' => $missing['total'],
        ];
    }

    /** Potongan HTML yang diganti JS setelah tiap pemindaian. */
    private function fragments(Request $request, array $choices = [], ?string $trackingNo = null): array
    {
        $state = $this->state($request);

        return [
            'list' => view('invoice-confirmations._draft', ['state' => $state])->render(),
            'recon' => view('invoice-confirmations._recon', ['state' => $state])->render(),
            'choices' => view('invoice-confirmations._choices', ['choices' => $choices, 'trackingNo' => $trackingNo])->render(),
        ];
    }

    private function respondState(Request $request)
    {
        return $request->expectsJson()
            ? response()->json(['status' => 'ok', 'message' => '', 'html' => $this->fragments($request)])
            : back();
    }

    /** Posting. */
    public function store(Request $request, InvoiceConfirmationService $service)
    {
        $this->allow('create');
        $draft = $request->session()->get(self::KEY);
        abort_if(! $draft || empty($draft['ids']), 422, 'Daftar sementara kosong.');

        $request->validate(['amount' => ['required', 'array'], 'amount.*' => ['nullable', 'numeric', 'min:0']]);

        $amounts = [];
        foreach ($draft['ids'] as $id) {
            $amounts[$id] = $request->input("amount.$id", 0) ?: 0;
        }

        $conf = $service->post((int) $draft['expedition_id'], $amounts, $request->user()->id);
        $request->session()->forget(self::KEY);

        return redirect()->route('invoice-confirmations.show', $conf)->with('ok', "Konfirmasi {$conf->confirmation_no} diposting.");
    }

    public function show(InvoiceConfirmation $invoice_confirmation)
    {
        $this->allow('view');

        return view('invoice-confirmations.show', [
            'conf' => $invoice_confirmation->load(['expedition', 'poster', 'items.shipment']),
        ]);
    }

    public function destroy(InvoiceConfirmation $invoice_confirmation, InvoiceConfirmationService $service)
    {
        $this->allow('delete');
        $service->cancel($invoice_confirmation);

        return redirect()->route('invoice-confirmations.index')->with('ok', 'Konfirmasi dibatalkan; kiriman kembali berstatus Terkirim.');
    }
}
