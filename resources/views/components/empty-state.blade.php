@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'text-center text-muted py-5']) }}>
    <div class="fw-semibold text-body">{{ $title }}</div>

    @if ($description)
        <div class="small mt-1">{{ $description }}</div>
    @endif

    @if (! $slot->isEmpty())
        <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
            {{ $slot }}
        </div>
    @endif
</div>
