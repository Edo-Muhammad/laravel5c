@props(['rows', 'columns', 'search' => null])
{{-- Kartu daftar: filter di atas, tabel di tengah, paginasi di bawah. --}}
<div class="card">
    <div class="card-header">
        <form method="GET" class="row g-2">
            @if ($search)
                <div class="col-12 col-md-4">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ $search }}" aria-label="{{ $search }}">
                </div>
            @endif
            {{ $filters ?? '' }}
            <div class="col-auto">
                <button class="btn btn-primary"><i class="bi bi-search"></i> Tampilkan</button>
                <a href="{{ url()->current() }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    @foreach ($columns as $column)
                        <th scope="col" class="text-nowrap">{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @if ($rows->isEmpty())
                    <tr><td colspan="{{ count($columns) }}" class="text-center text-body-secondary py-4">Belum ada data yang cocok.</td></tr>
                @endif
                {{ $slot }}
            </tbody>
        </table>
    </div>
    @if ($rows->hasPages())
        <div class="card-footer">{{ $rows->links() }}</div>
    @endif
</div>
