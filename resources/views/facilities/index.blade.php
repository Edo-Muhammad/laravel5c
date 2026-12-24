@extends('layouts.app')
@section('title', 'Fasilitas')
@section('content')
    <form method="POST" action="{{ route('facilities.store') }}" class="card card-body mb-3">
        @csrf
        <div class="row align-items-end">
            <div class="col-md-5"><x-field name="name" label="Nama fasilitas" /></div>
            <div class="col-md-4"><x-field name="icon" label="Ikon" type="select" :options="\App\Http\Controllers\FacilityController::ICONS" value="bi-check-circle" /></div>
            <div class="col-md-3 mb-3"><button class="btn btn-primary">Tambah</button></div>
        </div>
    </form>
    <div class="card">
        <div class="card-body p-0 table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Fasilitas</th><th>Dipakai</th><th></th></tr></thead>
                <tbody>
                    @foreach ($facilities as $facility)
                        <tr>
                            <td>
                                <form id="facility{{ $facility->id }}" method="POST" action="{{ route('facilities.update', $facility) }}" class="d-flex align-items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <i class="bi {{ $facility->icon }}"></i>
                                    <input type="hidden" name="icon" value="{{ $facility->icon }}">
                                    <input name="name" value="{{ $facility->name }}" class="form-control form-control-sm" aria-label="Nama fasilitas" required maxlength="60">
                                </form>
                            </td>
                            <td>{{ $facility->venues_count }} venue</td>
                            <td class="text-end text-nowrap">
                                <button form="facility{{ $facility->id }}" class="btn btn-sm btn-outline-primary">Simpan</button>
                                <x-action :action="route('facilities.destroy', $facility)" method="DELETE" confirm="Hapus fasilitas ini dari semua venue?" class="btn-sm btn-outline-danger">Hapus</x-action>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
