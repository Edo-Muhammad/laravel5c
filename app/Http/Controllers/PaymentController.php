<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $payments = Payment::visibleTo($request->user())->with(['booking.user', 'booking.court.venue'])
            ->when($request->q, fn ($query, $q) => $query->whereHas('booking.user', fn ($user) => $user->where('name', 'like', "%$q%")))
            ->when($request->input('method'), fn ($query, $method) => $query->where('method', $method))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->latest('id')->paginate(10)->withQueryString();

        return view('payments.index', compact('payments'));
    }

    public function uploadProof(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('own', $payment->booking);
        $request->validate(['proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
        if ($payment->status !== 'pending') {
            return back()->with('error', 'Pembayaran ini sudah diproses.');
        }
        $old = $payment->proof;
        // Disimpan di disk privat; hanya bisa dibuka lewat route proof().
        $payment->update(['proof' => $request->file('proof')->store('payment-proofs', 'local')]);
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return back()->with('success', 'Bukti pembayaran terkirim. Tunggu verifikasi.');
    }

    public function proof(Payment $payment): StreamedResponse
    {
        Gate::authorize('view', $payment->booking);
        abort_unless($payment->proof && Storage::disk('local')->exists($payment->proof), 404);

        return Storage::disk('local')->response($payment->proof);
    }

    public function confirm(Payment $payment, BookingService $service): RedirectResponse
    {
        Gate::authorize('manage', $payment->booking);
        $service->confirmPayment($payment);

        return back()->with('success', 'Pembayaran disetujui. Booking terkonfirmasi.');
    }

    public function reject(Payment $payment, BookingService $service): RedirectResponse
    {
        Gate::authorize('manage', $payment->booking);
        $service->rejectPayment($payment);

        return back()->with('success', 'Pembayaran ditolak dan slot dibuka kembali.');
    }
}
