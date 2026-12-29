@php
    $upload = $business->cover_image_path ?: $business->logo_path;
    $categoryPhoto = $categoryArtwork[$business->primaryCategory?->slug] ?? null;
@endphp

@if ($upload || $categoryPhoto)
    <img src="{{ $upload ? \Illuminate\Support\Facades\Storage::url($upload) : asset('images/home/'.$categoryPhoto.'.webp') }}" alt="" loading="lazy" decoding="async">
@else
    <i class="bi {{ $business->primaryCategory?->icon_class ?: 'bi-shop' }}" aria-hidden="true"></i>
@endif
