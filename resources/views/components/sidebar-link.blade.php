@props([
    'href' => '#',
    'label' => '',
    'icon' => null,
    'active' => false,
    'disabled' => false,
    'navigate' => true,
])

@php
$classes = $active
    ? 'group flex items-center gap-3 rounded-xl bg-gradient-to-b from-brand-500/30 to-brand-600/20 px-3 py-2.5 text-sm font-semibold text-white shadow-[0_4px_12px_-2px_rgba(0,0,0,0.28),inset_0_1px_0_rgba(255,255,255,0.22)] ring-1 ring-inset ring-brand-400/35'
    : 'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white';
@endphp

@if ($disabled)
    <span class="flex cursor-not-allowed items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-500" :title="collapsed ? '{{ $label }}' : ''">
        @if ($icon)
            <x-icon :name="$icon" class="h-5 w-5 shrink-0" />
        @endif
        <span class="flex-1 truncate whitespace-nowrap" x-show="!collapsed" x-transition.opacity>{{ $label }}</span>
        <span class="rounded bg-white/10 px-1.5 py-0.5 text-[10px] font-semibold text-slate-400" x-show="!collapsed">Segera</span>
    </span>
@else
    <a
        href="{{ $href }}"
        @if ($navigate) wire:navigate @endif
        :title="collapsed ? '{{ $label }}' : ''"
        {{ $attributes->merge(['class' => $classes]) }}
    >
        @if ($icon)
            <x-icon :name="$icon" class="h-5 w-5 shrink-0" />
        @endif
        <span class="flex-1 truncate whitespace-nowrap" x-show="!collapsed" x-transition.opacity>{{ $label }}</span>
        {{ $slot }}
    </a>
@endif