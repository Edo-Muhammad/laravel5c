<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payout;
use App\Support\Csv;
use App\Support\Format;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function bookings(Request $request): StreamedResponse
    {
        $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from'], 'venue_id' => ['nullable', 'integer']]);
        $bookings = Booking::visibleTo($request->user())->with(['user', 'court.venue', 'payment'])
            ->whereBetween('booking_date', [$request->date('from')->toDateString(), $request->date('to')->toDateString()])
            ->when($request->venue_id, fn ($query, $id) => $query->whereHas('court', fn ($court) => $court->where('venue_id', $id)))
            ->orderBy('id')->lazy();

        return Csv::download('booking.csv',
            ['No', 'Kode', 'Tanggal', 'Mulai', 'Selesai', 'Venue', 'Lapangan', 'Customer', 'Status', 'Metode', 'Status bayar', 'Total', 'Refund', 'Komisi'],
            $bookings->map(fn (Booking $b) => [
                $b->id, $b->code, $b->booking_date->toDateString(), $b->start_time, $b->end_time, $b->court->venue->name, $b->court->name,
                $b->user->name, Format::label($b->status), $b->payment ? Format::label($b->payment->method) : '', $b->payment ? Format::label($b->payment->status) : '',
                (int) $b->total_price, (int) $b->payment?->refund_amount, $b->payment?->paid_at ? (int) $b->payment->commission() : 0,
            ]));
    }

    public function payouts(Request $request): StreamedResponse
    {
        return Csv::download('pencairan.csv',
            ['No', 'Diajukan', 'Owner', 'Jumlah', 'Bank', 'No rekening', 'Atas nama', 'Status', 'Diproses', 'Catatan'],
            Payout::visibleTo($request->user())->with('owner')->orderBy('id')->lazy()->map(fn (Payout $p) => [
                $p->id, $p->created_at->toDateString(), $p->owner->name, (int) $p->amount, $p->bank_name, $p->account_number, $p->account_name,
                Format::label($p->status), $p->processed_at?->toDateString(), $p->note,
            ]));
    }
}
