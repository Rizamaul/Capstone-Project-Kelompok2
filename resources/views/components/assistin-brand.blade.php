@props([
    'size' => 42,
    'variant' => 'light',
])

@php
    $isDark = $variant === 'primary';
@endphp

<div {{ $attributes->merge(['class' => 'assistin-brand']) }} style="display: inline-flex; align-items: center; gap: 12px;">
    <img src="{{ asset('images/logo-assistin.svg') }}"
         alt="Logo ASSISTIN"
         width="{{ $size }}"
         height="{{ $size }}"
         style="width: {{ $size }}px; height: {{ $size }}px; border-radius: 10px; object-fit: contain; flex-shrink: 0; display: block;">
    <div style="display: flex; flex-direction: column; line-height: 1.05; text-align: left;">
        <span style="font-size: 1.15rem; font-weight: 800; letter-spacing: -0.025em; color: {{ $isDark ? '#FFFFFF' : '#0F172A' }};">ASSIST<span style="color: {{ $isDark ? '#FBBF24' : '#155DFC' }};">IN</span></span>
        <span style="margin-top: 3px; font-size: 0.6875rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: {{ $isDark ? 'rgba(255,255,255,0.88)' : '#64748B' }};">PORTAL ASISTEN PRAKTIKUM</span>
    </div>
</div>
