<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Saldo owner dihitung dari transaksi, tidak disimpan sebagai kolom.
 *
 * Pembayaran non-tunai diterima platform, jadi owner berhak atas nilai bersih dikurangi komisi.
 * Pembayaran tunai diterima langsung oleh owner, jadi yang tersisa hanya kewajiban komisinya.
 */
class OwnerFinance
{
    /** @return array{income: float, commission: float, cash: float, withdrawn: float, waiting: float, available: float} */
    public function summary(User $owner): array
    {
        // Pendapatan diakui setelah booking selesai, atau batal dengan refund tidak penuh.
        $payments = Payment::visibleTo($owner)->received()
            ->whereHas('booking', fn ($booking) => $booking->whereIn('status', ['completed', 'cancelled']))->get();
        $income = (float) $payments->sum(fn (Payment $payment) => $payment->netAmount());
        $commission = (float) $payments->sum(fn (Payment $payment) => $payment->commission());
        $cash = (float) $payments->where('method', 'cash')->sum(fn (Payment $payment) => $payment->netAmount());
        $withdrawn = (float) Payout::where('owner_id', $owner->id)->where('status', 'transferred')->sum('amount');
        $waiting = (float) Payout::where('owner_id', $owner->id)->where('status', 'requested')->sum('amount');

        return [
            'income' => $income,
            'commission' => $commission,
            'cash' => $cash,
            'withdrawn' => $withdrawn,
            'waiting' => $waiting,
            'available' => $income - $commission - $cash - $withdrawn - $waiting,
        ];
    }

    /** @param array{amount: float|string, bank_name: string, account_number: string, account_name: string} $data */
    public function request(User $owner, array $data): Payout
    {
        return DB::transaction(function () use ($owner, $data) {
            // Kunci baris owner agar dua permintaan bersamaan tidak melebihi saldo.
            User::whereKey($owner->id)->lockForUpdate()->first();
            if ((float) $data['amount'] > $this->summary($owner)['available']) {
                throw new BookingException('Jumlah pencairan melebihi saldo yang tersedia.');
            }

            return Payout::create([...$data, 'owner_id' => $owner->id]);
        });
    }

    public function process(Payout $payout, User $admin, string $status, ?string $note): void
    {
        $updated = Payout::whereKey($payout->id)->where('status', 'requested')->update([
            'status' => $status, 'note' => $note, 'processed_by' => $admin->id, 'processed_at' => now(),
        ]);
        if (! $updated) {
            throw new BookingException('Permintaan pencairan ini sudah diproses.');
        }
    }
}
