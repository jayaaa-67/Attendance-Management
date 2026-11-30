@props(['status'])

@if ($status)
    <x-alert type="success" :message="$status" :dismissible="false" {{ $attributes->merge(['class' => 'py-2 px-3 small']) }} />
@endif
