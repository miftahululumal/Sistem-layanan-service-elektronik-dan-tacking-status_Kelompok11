<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;

/** Pembayaran: riwayat semua pembayaran / bukti yang pernah dikirim pelanggan. */
class PaymentHistoryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $payments = Payment::whereHas('serviceOrder.customer', fn ($q) => $q->where('user_id', $user->id))
            ->with(['serviceOrder', 'channel'])->latest('id')->paginate(10);

        // membuka halaman ini = notifikasi pembayaran dianggap sudah dibaca
        $user->notifications()->where('type', 'payment')->whereNull('read_at')->update(['read_at' => now()]);

        return view('customer.payments', ['payments' => $payments]);
    }
}
