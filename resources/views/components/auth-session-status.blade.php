@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'text-sm font-medium text-primary-dark dark:text-primary', 'role' => 'status']) }}>
        {{ $status }}
    </div>
@endif
