<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/** Admin: laporan arus kas (uang masuk dari penjualan vs uang keluar dari pengeluaran), per hari, bisa diekspor. */
class CashflowController extends Controller
{
    private const MAX_DAYS = 366;

    public function index(Request $request)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to'   => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], [
            'from.date_format'  => 'Format tanggal awal tidak valid.',
            'to.date_format'    => 'Format tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        // default: awal bulan ini s/d hari ini (menurut tanggal toko)
        $now = now(Sale::TIMEZONE);
        $fromDate = $filters['from'] ?? $now->copy()->startOfMonth()->format('Y-m-d');
        $toDate = $filters['to'] ?? $now->format('Y-m-d');

        $start = $this->localDay($fromDate)->startOfDay();
        $end = $this->localDay($toDate)->endOfDay();

        if ($toDate < $fromDate) {
            throw ValidationException::withMessages(['to' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);
        }

        if ($start->diffInDays($end) > self::MAX_DAYS) {
            throw ValidationException::withMessages(['to' => 'Rentang maksimal '.self::MAX_DAYS.' hari. Persempit tanggalnya.']);
        }

        $range = [
            $start->copy()->timezone(config('app.timezone')),
            $end->copy()->timezone(config('app.timezone')),
        ];

        $sales = Sale::active()->whereBetween('created_at', $range)->get(['created_at', 'total', 'payment_method']);
        $expenses = Expense::whereNull('voided_at')->whereBetween('created_at', $range)->get(['created_at', 'amount', 'category', 'source']);

        // satu baris per hari (termasuk hari tanpa transaksi)
        $days = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $days[$day->format('Y-m-d')] = ['cash' => 0, 'noncash' => 0, 'expense' => 0];
        }

        foreach ($sales as $sale) {
            $key = $sale->local_time->format('Y-m-d');
            if (isset($days[$key])) {
                $days[$key][$sale->payment_method === 'cash' ? 'cash' : 'noncash'] += (int) $sale->total;
            }
        }

        foreach ($expenses as $expense) {
            $key = $expense->local_time->format('Y-m-d');
            if (isset($days[$key])) {
                $days[$key]['expense'] += (int) $expense->amount;
            }
        }

        $rows = [];
        foreach ($days as $date => $v) {
            $in = $v['cash'] + $v['noncash'];
            $rows[] = [
                'date'    => Carbon::createFromFormat('Y-m-d', $date)->format('d/m/Y'),
                'cash'    => $v['cash'],
                'noncash' => $v['noncash'],
                'in'      => $in,
                'out'     => $v['expense'],
                'net'     => $in - $v['expense'],
            ];
        }

        $totals = [
            'cash'    => array_sum(array_column($rows, 'cash')),
            'noncash' => array_sum(array_column($rows, 'noncash')),
            'in'      => array_sum(array_column($rows, 'in')),
            'out'     => array_sum(array_column($rows, 'out')),
            'net'     => array_sum(array_column($rows, 'net')),
        ];

        $byCategory = $expenses->groupBy('category')
            ->map(fn ($group, $category) => [
                'label'  => Expense::CATEGORIES[$category] ?? $category,
                'count'  => $group->count(),
                'amount' => (int) $group->sum('amount'),
            ])
            ->sortByDesc('amount')
            ->values();

        if ($request->boolean('export')) {
            return $this->csv($rows, $totals, $fromDate, $toDate);
        }

        return view('admin.cashflow', [
            'rows'       => $rows,
            'totals'     => $totals,
            'byCategory' => $byCategory,
            'from'       => $fromDate,
            'to'         => $toDate,
        ]);
    }

    /** CSV berpemisah titik-koma + BOM UTF-8 supaya langsung terbaca benar di Excel (pengaturan Indonesia). */
    private function csv(array $rows, array $totals, string $from, string $to)
    {
        $filename = 'arus-kas_'.$from.'_sd_'.$to.'.csv';

        return response()->streamDownload(function () use ($rows, $totals, $from, $to) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $put = fn (array $fields) => fputcsv($out, $fields, ';', '"', '\\');

            $put(['Laporan Arus Kas', $from.' s/d '.$to]);
            $put([]);
            $put(['Tanggal', 'Penjualan Tunai', 'Penjualan Non-tunai', 'Total Masuk', 'Pengeluaran', 'Selisih (Masuk - Keluar)']);

            foreach ($rows as $row) {
                $put([$row['date'], $row['cash'], $row['noncash'], $row['in'], $row['out'], $row['net']]);
            }

            $put(['TOTAL', $totals['cash'], $totals['noncash'], $totals['in'], $totals['out'], $totals['net']]);

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function localDay(string $date): Carbon
    {
        return Carbon::createFromFormat('!Y-m-d', $date, Sale::TIMEZONE);
    }
}
