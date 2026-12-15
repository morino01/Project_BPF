<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Shift;
use App\Models\SupplierBill;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    private const DAY_NAMES = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    /** Dashboard: ringkasan penjualan. */
    public function dashboard()
    {
        $now = now(Sale::TIMEZONE);

        $todayRange = $this->range($now->copy()->startOfDay(), $now->copy()->endOfDay());
        $monthRange = $this->range($now->copy()->startOfMonth(), $now->copy()->endOfMonth());

        // --- grafik 7 hari terakhir (dikelompokkan per hari menurut zona waktu toko) ---
        $chartRange = $this->range($now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay());

        $perDay = Sale::active()->whereBetween('created_at', $chartRange)
            ->get(['created_at', 'total'])
            ->groupBy(fn (Sale $sale) => $sale->local_time->format('Y-m-d'))
            ->map(fn ($group) => (int) $group->sum('total'));

        $days = collect(range(6, 0))->map(function (int $ago) use ($now, $perDay) {
            $date = $now->copy()->subDays($ago);

            return [
                'weekday' => self::DAY_NAMES[$date->dayOfWeek],
                'label'   => $date->format('d/m'),
                'total'   => (int) ($perDay[$date->format('Y-m-d')] ?? 0),
            ];
        });

        $max = max(1, (int) $days->max('total'));
        $days = $days->map(fn (array $day) => $day + [
            'percent' => (int) round($day['total'] / $max * 100),
            'short'   => $this->compact($day['total']),
        ]);

        // tagihan supplier yang sudah lewat atau jatuh tempo dalam 7 hari
        $dueLimit = $now->copy()->addDays(7)->format('Y-m-d');
        $dueQuery = SupplierBill::where('status', 'unpaid')->whereDate('due_date', '<=', $dueLimit);

        return view('admin.dashboard', [
            'attention'   => $this->stockAttention(),
            'dueBills'    => (clone $dueQuery)->orderBy('due_date')->limit(6)->get(),
            'dueCount'    => (clone $dueQuery)->count(),
            'dueTotal'    => (int) (clone $dueQuery)->sum('amount'),
            'openShift'   => Shift::with('cashier')->whereNull('closed_at')->latest('opened_at')->first(),
            'today'       => $this->totals($todayRange),
            'month'       => $this->totals($monthRange),
            'monthName'   => $now->format('m/Y'),
            'days'        => $days,
            'topProducts' => SaleItem::selectRaw('product_name, unit, SUM(quantity) as qty, SUM(quantity * pcs_per_unit) as pcs, SUM(subtotal) as revenue')
                ->whereHas('sale', fn ($q) => $q->active())
                ->whereBetween('created_at', $monthRange)
                ->groupBy('product_name', 'unit')
                ->orderByDesc('pcs')
                ->limit(5)
                ->get(),
            'byMethod'    => Sale::active()->selectRaw('payment_method, COUNT(*) as trx, SUM(total) as revenue')
                ->whereBetween('created_at', $monthRange)
                ->groupBy('payment_method')
                ->orderByDesc('revenue')
                ->get(),
            'byCashier'   => Sale::active()->selectRaw('user_id, COUNT(*) as trx, SUM(total) as revenue')
                ->whereBetween('created_at', $monthRange)
                ->groupBy('user_id')
                ->orderByDesc('revenue')
                ->with('cashier')
                ->get(),
            'recent'      => Sale::with('cashier')->withCount('items')->latest()->limit(6)->get(),
        ]);
    }

    /**
     * Kartu "perlu perhatian stok": jumlah + 3 produk teratas untuk tiap kelompok
     * (perlu restock, segera/sudah expired, tidak laku 30 hari).
     */
    private function stockAttention(): array
    {
        $groups = [
            'restock'  => ['label' => 'Perlu restock', 'hint' => 'Stok di batas minimum atau habis', 'scope' => 'needsRestock', 'order' => ['stock', 'asc'], 'filter' => 'restock'],
            'expiring' => ['label' => 'Segera / sudah expired', 'hint' => 'Kedaluwarsa dalam '.Product::EXPIRY_WARN_DAYS.' hari atau sudah lewat', 'scope' => 'expiredOrSoon', 'order' => ['expiry_date', 'asc'], 'filter' => 'expiring'],
            'slow'     => ['label' => 'Tidak laku '.Product::SLOW_MOVING_DAYS.' hari', 'hint' => 'Ada stok, tidak ada penjualan', 'scope' => 'slowMoving', 'order' => ['stock', 'desc'], 'filter' => 'slow'],
        ];

        foreach ($groups as $key => $group) {
            $scope = $group['scope'];
            $groups[$key]['count'] = Product::query()->{$scope}()->count();
            $groups[$key]['items'] = Product::query()->{$scope}()
                ->orderBy($group['order'][0], $group['order'][1])
                ->orderBy('name')
                ->limit(3)
                ->get(['id', 'name', 'stock', 'min_stock', 'expiry_date']);
        }

        return $groups;
    }

    /** Data penjualan: daftar transaksi + filter. */
    public function sales(Request $request)
    {
        $filters = $request->validate([
            'from'    => ['nullable', 'date_format:Y-m-d'],
            'to'      => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'cashier' => ['nullable', 'integer'],
            'method'  => ['nullable', Rule::in(array_keys(Sale::METHODS))],
            'q'       => ['nullable', 'string', 'max:50'],
        ], [
            'from.date_format'  => 'Format tanggal awal tidak valid.',
            'to.date_format'    => 'Format tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'method.in'         => 'Metode pembayaran tidak valid.',
        ]);

        $query = Sale::query()
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', $this->localDay($from)->startOfDay()->timezone(config('app.timezone'))))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<=', $this->localDay($to)->endOfDay()->timezone(config('app.timezone'))))
            ->when($filters['cashier'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['method'] ?? null, fn ($q, $method) => $q->where('payment_method', $method))
            ->when($filters['q'] ?? null, fn ($q, $search) => $q->where('invoice_number', 'like', '%'.$search.'%'));

        // transaksi batal tetap tampil di daftar, tapi tidak masuk hitungan jumlah & omzet
        $summary = (clone $query)->active()->selectRaw('COUNT(*) as trx, COALESCE(SUM(total), 0) as revenue')->first();

        return view('admin.sales', [
            'sales'    => $query->with('cashier')->withCount('items')->latest()->paginate(15)->withQueryString(),
            'filters'  => $filters,
            'count'    => (int) $summary->trx,
            'revenue'  => (int) $summary->revenue,
            'cashiers' => User::whereIn('id', Sale::query()->select('user_id'))->orderBy('name')->get(['id', 'name']),
            'methods'  => Sale::METHODS,
        ]);
    }

    /** Detail satu transaksi. */
    public function show(Sale $sale)
    {
        return view('admin.sale', [
            'sale' => $sale->load(['items', 'cashier', 'order']),
        ]);
    }

    /** Batalkan transaksi salah input: alasan wajib, stok dikembalikan, transaksi tetap tercatat sebagai BATAL. */
    public function void(Request $request, Sale $sale)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:150'],
        ], [
            'reason.required' => 'Alasan pembatalan wajib diisi.',
            'reason.max'      => 'Alasan maksimal 150 karakter.',
        ]);

        $sale->voidBy($request->user(), trim($data['reason']));

        return redirect()->route('admin.sales.show', $sale)->with('success', 'Transaksi dibatalkan dan stok barang dikembalikan.');
    }

    /* ------------------------------------------------------------------ */

    /** Batas waktu (zona toko) -> pasangan [awal, akhir] dalam zona database (UTC) untuk query. */
    private function range(Carbon $start, Carbon $end): array
    {
        return [
            $start->copy()->timezone(config('app.timezone')),
            $end->copy()->timezone(config('app.timezone')),
        ];
    }

    /** Tanggal "Y-m-d" dari form, dibaca sebagai tanggal di zona waktu toko. */
    private function localDay(string $date): Carbon
    {
        return Carbon::createFromFormat('!Y-m-d', $date, Sale::TIMEZONE);
    }

    /** Jumlah transaksi & omzet pada rentang waktu. */
    private function totals(array $range): array
    {
        $row = Sale::active()->whereBetween('created_at', $range)
            ->selectRaw('COUNT(*) as trx, COALESCE(SUM(total), 0) as revenue')
            ->first();

        return ['count' => (int) $row->trx, 'revenue' => (int) $row->revenue];
    }

    /** 1.250.000 -> "1,3 jt", 45.000 -> "45 rb" (muat di bawah batang grafik) */
    private function compact(int $value): string
    {
        if ($value >= 1_000_000) {
            return str_replace('.', ',', (string) round($value / 1_000_000, 1)).' jt';
        }

        if ($value >= 1_000) {
            return round($value / 1_000).' rb';
        }

        return (string) $value;
    }
}
