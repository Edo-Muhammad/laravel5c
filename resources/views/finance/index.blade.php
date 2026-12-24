@extends('layouts.app')
@section('title', 'Keuangan')
@section('actions')
    <a href="{{ route('exports.payouts') }}" class="btn btn-outline-primary"><i class="bi bi-filetype-csv"></i> CSV Pencairan</a>
@endsection
@section('content')
    @if ($summary)
        <div class="row">
            <div class="col-lg-6 mb-3">
                <div class="card h-100">
                    <div class="card-header"><h2 class="card-title">Saldo Anda</h2></div>
                    <div class="card-body">
                        <p class="fs-2 fw-bold mb-3">{{ Format::rupiah($summary['available']) }}</p>
                        <dl class="row mb-0">
                            <dt class="col-7 fw-normal">Pendapatan booking selesai</dt><dd class="col-5 text-end">{{ Format::rupiah($summary['income']) }}</dd>
                            <dt class="col-7 fw-normal">Komisi platform</dt><dd class="col-5 text-end">{{ Format::rupiah(-$summary['commission']) }}</dd>
                            <dt class="col-7 fw-normal">Tunai yang sudah Anda terima</dt><dd class="col-5 text-end">{{ Format::rupiah(-$summary['cash']) }}</dd>
                            <dt class="col-7 fw-normal">Sudah dicairkan</dt><dd class="col-5 text-end">{{ Format::rupiah(-$summary['withdrawn']) }}</dd>
                            <dt class="col-7 fw-normal">Pencairan diproses</dt><dd class="col-5 text-end mb-0">{{ Format::rupiah(-$summary['waiting']) }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 mb-3">
                <form method="POST" action="{{ route('finance.store') }}" class="card h-100">
                    @csrf
                    <div class="card-header"><h2 class="card-title">Ajukan pencairan</h2></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6"><x-field name="amount" label="Jumlah (min. {{ Format::rupiah(config('courtside.min_payout')) }})" type="number" :min="config('courtside.min_payout')" /></div>
                            <div class="col-md-6"><x-field name="bank_name" label="Nama bank" /></div>
                            <div class="col-md-6"><x-field name="account_number" label="Nomor rekening" inputmode="numeric" /></div>
                            <div class="col-md-6"><x-field name="account_name" label="Atas nama" /></div>
                        </div>
                        <button class="btn btn-primary" @disabled($summary['available'] < config('courtside.min_payout'))>Ajukan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
    @if ($owners)
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title">Saldo per owner</h2></div>
            <div class="card-body p-0 table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Owner</th><th class="text-end">Pendapatan</th><th class="text-end">Komisi platform</th><th class="text-end">Dicairkan</th><th class="text-end">Saldo</th></tr></thead>
                    <tbody>
                        @foreach ($owners as [$owner, $row])
                            <tr>
                                <td>{{ $owner->name }}</td>
                                <td class="text-end">{{ Format::rupiah($row['income']) }}</td>
                                <td class="text-end">{{ Format::rupiah($row['commission']) }}</td>
                                <td class="text-end">{{ Format::rupiah($row['withdrawn']) }}</td>
                                <td class="text-end fw-bold">{{ Format::rupiah($row['available']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
    <x-data-card :rows="$payouts" :columns="['Diajukan', 'Owner', 'Jumlah', 'Rekening', 'Status', '']">
        <x-slot:filters>
            <x-filter-select name="status" :options="Format::options(['requested', 'transferred', 'rejected'])" all="Semua status" />
        </x-slot>
        @foreach ($payouts as $payout)
            <tr>
                <td class="text-nowrap">{{ Format::date($payout->created_at, 'd M Y') }}</td>
                <td>{{ $payout->owner->name }}</td>
                <td class="text-nowrap">{{ Format::rupiah($payout->amount) }}</td>
                <td>{{ $payout->bank_name }} {{ $payout->account_number }}<br><small class="text-body-secondary">{{ $payout->account_name }}</small></td>
                <td><x-badge :value="$payout->status" />@if ($payout->note)<br><small class="text-body-secondary">{{ $payout->note }}</small>@endif</td>
                <td>
                    @if ($payout->status === 'requested' && auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('finance.update', $payout) }}" class="d-flex gap-1 justify-content-end">
                            @csrf
                            @method('PATCH')
                            <input name="note" class="form-control form-control-sm" style="min-width: 9rem" placeholder="Catatan" aria-label="Catatan" maxlength="255">
                            <button name="status" value="transferred" class="btn btn-sm btn-success text-nowrap">Sudah ditransfer</button>
                            <button name="status" value="rejected" class="btn btn-sm btn-outline-danger">Tolak</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-data-card>
    @error('note') <p class="text-danger mt-2">{{ $message }}</p> @enderror
@endsection
