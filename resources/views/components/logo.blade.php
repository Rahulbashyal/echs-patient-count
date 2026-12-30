@props(['class' => 'h-9 w-9'])

<svg {{ $attributes->merge(['class' => $class, 'viewBox' => '0 0 40 40', 'fill' => 'none']) }} aria-hidden="true">
    <rect width="40" height="40" rx="12" fill="currentColor" />
    <path d="M20 11.5v17M11.5 20h17" stroke="#fff" stroke-width="4.4" stroke-linecap="round" />
    <circle cx="30.5" cy="9.5" r="4" fill="#eaa93b" stroke="#14382e" stroke-width="2.5" />
</svg>
