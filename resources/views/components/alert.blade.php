@props([
    'type' => 'info',
    'message' => null,
    'dismissible' => true,
])

@php
    $variant = match ($type) {
        'success' => 'alert-success',
        'danger', 'error' => 'alert-danger',
        'warning' => 'alert-warning',
        default => 'alert-info',
    };

    $hasContent = filled($message) || ! $slot->isEmpty();
@endphp

@if ($hasContent)
    <div
        {{ $attributes->merge([
            'class' => "alert {$variant}".($dismissible ? ' alert-dismissible fade show' : ''),
            'role' => 'alert',
        ]) }}
    >
        <div class="d-flex align-items-start gap-2">
            <div class="flex-grow-1">
                {{ $message ?? $slot }}
            </div>

            @if ($dismissible)
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            @endif
        </div>
    </div>
@endif
