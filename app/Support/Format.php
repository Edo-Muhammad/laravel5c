<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Format tampilan: rupiah, tanggal, dan label status berbahasa Indonesia. */
class Format
{
    private const LABELS = [
        'pending' => ['Menunggu', 'warning'],
        'active' => ['Aktif', 'success'],
        'inactive' => ['Nonaktif', 'secondary'],
        'available' => ['Tersedia', 'success'],
        'maintenance' => ['Perawatan', 'warning'],
        'booked' => ['Dipesan', 'primary'],
        'blocked' => ['Diblokir', 'secondary'],
        'confirmed' => ['Terkonfirmasi', 'primary'],
        'completed' => ['Selesai', 'success'],
        'cancelled' => ['Dibatalkan', 'danger'],
        'paid' => ['Lunas', 'success'],
        'failed' => ['Gagal', 'danger'],
        'refunded' => ['Dikembalikan', 'info'],
        'indoor' => ['Indoor', 'info'],
        'outdoor' => ['Outdoor', 'success'],
        'transfer' => ['Transfer Bank', 'secondary'],
        'e_wallet' => ['E-Wallet', 'secondary'],
        'qris' => ['QRIS', 'secondary'],
        'cash' => ['Tunai', 'secondary'],
        'requested' => ['Diajukan', 'warning'],
        'transferred' => ['Ditransfer', 'success'],
        'rejected' => ['Ditolak', 'danger'],
        'beginner' => ['Pemula', 'success'],
        'intermediate' => ['Menengah', 'primary'],
        'advanced' => ['Mahir', 'danger'],
        'all' => ['Setiap hari', 'secondary'],
        'weekday' => ['Senin–Jumat', 'secondary'],
        'weekend' => ['Sabtu–Minggu', 'secondary'],
        'customer' => ['Customer', 'secondary'],
        'owner' => ['Owner Venue', 'primary'],
        'admin' => ['Admin', 'danger'],
    ];

    public static function rupiah(float|string|null $value): string
    {
        $value = (float) $value;

        return ($value < 0 ? '-' : '').'Rp '.number_format(abs($value), 0, ',', '.');
    }

    /** Untuk label grafik: 1.250.000 menjadi "1,3 jt". */
    public static function compactRupiah(float $value): string
    {
        return match (true) {
            $value >= 1_000_000 => str_replace(',0', '', number_format($value / 1_000_000, 1, ',', '.')).' jt',
            $value >= 1_000 => number_format($value / 1_000, 0, ',', '.').' rb',
            default => number_format($value, 0, ',', '.'),
        };
    }

    public static function date(?CarbonInterface $date, string $format = 'D, d M Y'): string
    {
        return $date?->locale('id')->translatedFormat($format) ?? '-';
    }

    public static function label(string $value): string
    {
        return self::LABELS[$value][0] ?? ucfirst($value);
    }

    public static function color(string $value): string
    {
        return self::LABELS[$value][1] ?? 'secondary';
    }

    /**
     * Pilihan untuk <select>: nilai => label.
     *
     * @param  list<string>  $values
     * @return array<string, string>
     */
    public static function options(array $values): array
    {
        return array_combine($values, array_map(self::label(...), $values));
    }
}
