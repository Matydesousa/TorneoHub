@props([
    'size' => 'md',
    'context' => 'light',
])
@php
    $theme = app(\App\Services\ThemeService::class)->current();
    $icon = $theme['logo_icon'];
    $hasCustomColors = $theme['logo_bg_color'] !== null || $theme['logo_fg_color'] !== null;
    $title = \App\Models\GlobalSetting::tournamentTitle();
    $initials = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $title) ?: 'TH', 0, 2));

    $sizeClasses = match ($size) {
        'sm' => 'h-9 w-9 rounded-lg text-xs',
        'lg' => 'h-12 w-12 rounded-2xl text-base',
        default => 'h-11 w-11 rounded-xl text-sm',
    };

    $svgSize = match ($size) {
        'sm' => 'h-4 w-4',
        'lg' => 'h-6 w-6',
        default => 'h-5 w-5',
    };

    $defaultSurface = $context === 'dark'
        ? 'bg-white/15 text-accent-300 ring-1 ring-white/20'
        : 'bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-sm';

    $customStyle = $hasCustomColors
        ? 'background-color: '.$theme['logo_bg_effective'].'; color: '.$theme['logo_fg_effective'].';'
        : '';
@endphp
<span {{ $attributes->merge(['class' => 'flex shrink-0 items-center justify-center font-bold '.($hasCustomColors ? 'shadow-sm ring-1 ring-black/10 ' : $defaultSurface.' ').$sizeClasses]) }} @if($customStyle) style="{{ $customStyle }}" @endif>
    @if($icon === 'initials')
        <span>{{ $initials }}</span>
    @elseif($icon === 'shield')
        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="{{ $svgSize }}">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4.5 6.2v5.4c0 4.6 3.2 8.7 7.5 9.9 4.3-1.2 7.5-5.3 7.5-9.9V6.2L12 3Z" />
        </svg>
    @elseif($icon === 'medal')
        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="{{ $svgSize }}">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 3h9l-2 5.5h-5L7.5 3ZM12 8.5a6.5 6.5 0 1 0 0 13 6.5 6.5 0 0 0 0-13Z" />
        </svg>
    @elseif($icon === 'ball')
        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="{{ $svgSize }}">
            <circle cx="12" cy="12" r="9" />
            <path stroke-linecap="round" stroke-linejoin="round" d="m12 7 3.5 2.5-1.3 4.1H9.8L8.5 9.5 12 7Zm0-4v4m6.5 1.5-3 1m1 9.5-2.3-3.4M5.5 18l2.3-3.4M3.5 9.5l5 0" />
        </svg>
    @elseif($icon === 'flame')
        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="{{ $svgSize }}">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.5 3 5 5.6 5 9a5 5 0 1 1-10 0c0-2 .9-3.9 2.2-5.4.3 1.4 1.3 2.4 2.4 2.4.2-2 .2-4 .4-6Z" />
        </svg>
    @elseif($icon === 'star')
        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="{{ $svgSize }}">
            <path stroke-linecap="round" stroke-linejoin="round" d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8-4.3-4.1 5.9-.9L12 3.5Z" />
        </svg>
    @elseif($icon === 'crown')
        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="{{ $svgSize }}">
            <path stroke-linecap="round" stroke-linejoin="round" d="m3.5 8 4.5 4 4-6 4 6 4.5-4-1.5 10h-14L3.5 8Z" />
        </svg>
    @elseif($icon === 'flag')
        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="{{ $svgSize }}">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 20V4m0 1h11l-1.5 4L16 13H5" />
        </svg>
    @else
        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="{{ $svgSize }}">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4m-5-9a5 5 0 0 0 10 0V4H7v8Zm10-7h2a2 2 0 0 1 0 4h-2M7 5H5a2 2 0 0 0 0 4h2" />
        </svg>
    @endif
</span>
