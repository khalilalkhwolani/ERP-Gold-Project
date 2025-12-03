@php
    $text = $text ?? 'رجوع';
    $href = $href ?? url()->previous();
@endphp
<a href="{{ $href }}" class="btn btn-outline-secondary" style="background-color: transparent; border-color: rgba(0,0,0,.15); color: inherit;">
    <i class="fas fa-arrow-right"></i> {{ $text }}
</a>