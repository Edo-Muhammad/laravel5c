<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $payments = Payment::with(['booking.user', 'booking.court.venue'])
            ->when($request->q, fn ($query, $q) => $query->whereHas('booking.user', fn ($user) => $user->where('name', 'like', "%$q%")))
            ->when($request->input('method'), fn ($query, $method) => $query->where('method', $method))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->latest('id')->paginate(10)->withQueryString();

        return view('payments.index', compact('payments'));
    }
}
