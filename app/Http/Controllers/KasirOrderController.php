<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Kasir: pesanan masuk dari checkout pelanggan. (Memproses = buka halaman kasir dengan ?order=ID.) */
class KasirOrderController extends Controller
{
    public function index()
    {
        return view('kasir.orders', [
            'pending' => Order::with('items')->where('status', 'pending')->oldest()->get(),
            'recent'  => Order::with(['items', 'handler'])->where('status', '!=', 'pending')->latest('handled_at')->limit(10)->get(),
        ]);
    }

    /** Jumlah pesanan menunggu (dipanggil berkala oleh browser kasir untuk lencana & pemberitahuan). */
    public function count()
    {
        return response()->json(['count' => Order::where('status', 'pending')->count()]);
    }

    public function cancel(Request $request, int $id)
    {
        $order = DB::transaction(function () use ($request, $id) {
            $order = Order::lockForUpdate()->find($id);

            if (! $order || $order->status !== 'pending') {
                return null;
            }

            $order->forceFill([
                'status'     => 'cancelled',
                'handled_by' => $request->user()->id,
                'handled_at' => now(),
            ])->save();

            return $order;
        });

        if (! $order) {
            return redirect()->route('kasir.orders')->with('error', 'Pesanan tidak ditemukan atau sudah diproses.');
        }

        return redirect()->route('kasir.orders')->with('success', 'Pesanan '.$order->order_number.' dibatalkan.');
    }
}
