@props(['rating'])
<span class="text-warning text-nowrap" role="img" aria-label="{{ $rating }} dari 5 bintang">
    @for ($i = 1; $i <= 5; $i++)
        <i class="bi {{ $i <= round($rating) ? 'bi-star-fill' : 'bi-star' }}"></i>
    @endfor
</span>
