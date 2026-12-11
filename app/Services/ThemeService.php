<?php

namespace App\Services;

use App\Models\GlobalSetting;

class ThemeService
{
    /** @var array<string, array{label: string, description: string, primary: string, accent: string}> */
    public const PRESETS = [
        'ocean' => [
            'label' => 'Océano Deportivo',
            'description' => 'Teal deportivo cálido con acento coral (estilo base)',
            'primary' => '#0f766e',
            'accent' => '#f97316',
        ],
        'emerald' => [
            'label' => 'Estadio Esmeralda',
            'description' => 'Verde deportivo limpio con acento ámbar',
            'primary' => '#059669',
            'accent' => '#f59e0b',
        ],
        'cobalt' => [
            'label' => 'Arena Cobalto',
            'description' => 'Azul vibrante de alto contraste con acento naranja',
            'primary' => '#2563eb',
            'accent' => '#f97316',
        ],
        'crimson' => [
            'label' => 'Competencia Carmesí',
            'description' => 'Rojo intenso de competencia con acento dorado',
            'primary' => '#e11d48',
            'accent' => '#eab308',
        ],
        'violet' => [
            'label' => 'Índigo Moderno',
            'description' => 'Violeta contemporáneo con acento cian',
            'primary' => '#7c3aed',
            'accent' => '#06b6d4',
        ],
        'slate' => [
            'label' => 'Minimalista Carbón',
            'description' => 'Grafito sobrio con acento turquesa',
            'primary' => '#0f172a',
            'accent' => '#14b8a6',
        ],
    ];

    /** @var array<string, string> */
    public const HEADER_STYLES = [
        'solid' => 'Portal clásico en dos niveles',
        'glass' => 'Barra clara flotante',
        'minimal' => 'Barra editorial minimalista',
    ];

    /** @var array<string, string> */
    public const HERO_STYLES = [
        'banner' => 'Portada destacada con resumen',
        'split' => 'Portada moderna con métricas',
        'compact' => 'Encabezado compacto',
    ];

    /** @var array<string, string> */
    public const CARD_RADII = [
        'rounded' => 'Redondeado moderno',
        'sharp' => 'Clásico estructurado',
        'pill' => 'Suave amplio',
    ];

    /** @var array<string, string> */
    public const SURFACE_STYLES = [
        'clean' => 'Blanco frío deportivo',
        'warm' => 'Marfil cálido',
        'contrast' => 'Gris pizarra suave',
    ];

    /** @var array<string, string> */
    public const LOGO_ICONS = [
        'trophy' => 'Copa',
        'shield' => 'Escudo',
        'medal' => 'Medalla',
        'ball' => 'Pelota',
        'flame' => 'Antorcha',
        'star' => 'Estrella',
        'crown' => 'Corona',
        'flag' => 'Bandera',
        'initials' => 'Iniciales',
    ];

    /** @return array<string, mixed> */
    public function current(): array
    {
        $preset = GlobalSetting::themePreset();
        if ($preset !== 'custom' && ! array_key_exists($preset, self::PRESETS)) {
            $preset = 'ocean';
        }

        $primaryHex = $preset === 'custom'
            ? GlobalSetting::themePrimaryColor()
            : self::PRESETS[$preset]['primary'];

        $accentHex = $preset === 'custom'
            ? GlobalSetting::themeAccentColor()
            : self::PRESETS[$preset]['accent'];

        $headerStyle = GlobalSetting::themeHeaderStyle();
        if (! array_key_exists($headerStyle, self::HEADER_STYLES)) {
            $headerStyle = 'solid';
        }

        $heroStyle = GlobalSetting::themeHeroStyle();
        if (! array_key_exists($heroStyle, self::HERO_STYLES)) {
            $heroStyle = 'banner';
        }

        $cardRadius = GlobalSetting::themeCardRadius();
        if (! array_key_exists($cardRadius, self::CARD_RADII)) {
            $cardRadius = 'rounded';
        }

        $surfaceStyle = GlobalSetting::themeSurfaceStyle();
        if (! array_key_exists($surfaceStyle, self::SURFACE_STYLES)) {
            $surfaceStyle = 'clean';
        }

        $radiusCss = match ($cardRadius) {
            'sharp' => '0.5rem',
            'pill' => '1.5rem',
            default => '0.875rem',
        };

        $surfaceHex = match ($surfaceStyle) {
            'warm' => '#faf8f5',
            'contrast' => '#eef2f6',
            default => '#f7f9f9',
        };

        $logoIcon = GlobalSetting::themeLogoIcon();
        if (! array_key_exists($logoIcon, self::LOGO_ICONS)) {
            $logoIcon = 'trophy';
        }

        $logoBgColor = GlobalSetting::themeLogoBgColor();
        $logoFgColor = GlobalSetting::themeLogoFgColor();

        return [
            'preset' => $preset,
            'primary_hex' => $primaryHex,
            'accent_hex' => $accentHex,
            'header_style' => $headerStyle,
            'hero_style' => $heroStyle,
            'card_radius' => $cardRadius,
            'surface_style' => $surfaceStyle,
            'logo_icon' => $logoIcon,
            'logo_bg_color' => $logoBgColor,
            'logo_fg_color' => $logoFgColor,
            'logo_bg_effective' => $logoBgColor ?: $primaryHex,
            'logo_fg_effective' => $logoFgColor ?: $accentHex,
            'radius_css' => $radiusCss,
            'surface_hex' => $surfaceHex,
            'brand_scale' => $this->buildBrandScale($primaryHex),
            'accent_scale' => $this->buildAccentScale($accentHex),
        ];
    }

    public function cssVariables(): string
    {
        $theme = $this->current();
        $lines = [];

        foreach ($theme['brand_scale'] as $shade => $rgb) {
            $lines[] = "--brand-{$shade}: {$rgb};";
        }
        foreach ($theme['accent_scale'] as $shade => $rgb) {
            $lines[] = "--accent-{$shade}: {$rgb};";
        }

        $lines[] = "--th-radius: {$theme['radius_css']};";
        $lines[] = "--th-surface: {$theme['surface_hex']};";

        return implode(' ', $lines);
    }

    /** @return array<string, array<string, mixed>> */
    public function options(): array
    {
        return [
            'presets' => self::PRESETS,
            'headerStyles' => self::HEADER_STYLES,
            'heroStyles' => self::HERO_STYLES,
            'cardRadii' => self::CARD_RADII,
            'surfaceStyles' => self::SURFACE_STYLES,
            'logoIcons' => self::LOGO_ICONS,
        ];
    }

    /** @return array<int, string> */
    private function buildBrandScale(string $hex): array
    {
        $base = $this->hexToRgb($hex);
        $white = [255, 255, 255];
        $dark = [11, 17, 32];

        return [
            50 => $this->mix($base, $white, 0.93),
            100 => $this->mix($base, $white, 0.85),
            200 => $this->mix($base, $white, 0.70),
            300 => $this->mix($base, $white, 0.50),
            400 => $this->mix($base, $white, 0.25),
            500 => $this->mix($base, $white, 0.10),
            600 => $this->formatRgb($base),
            700 => $this->mix($base, $dark, 0.16),
            800 => $this->mix($base, $dark, 0.30),
            900 => $this->mix($base, $dark, 0.45),
            950 => $this->mix($base, $dark, 0.62),
        ];
    }

    /** @return array<int, string> */
    private function buildAccentScale(string $hex): array
    {
        $base = $this->hexToRgb($hex);
        $white = [255, 255, 255];
        $dark = [15, 23, 42];

        return [
            50 => $this->mix($base, $white, 0.92),
            100 => $this->mix($base, $white, 0.84),
            200 => $this->mix($base, $white, 0.65),
            300 => $this->mix($base, $white, 0.42),
            400 => $this->mix($base, $white, 0.20),
            500 => $this->formatRgb($base),
            700 => $this->mix($base, $dark, 0.22),
            900 => $this->mix($base, $dark, 0.48),
        ];
    }

    /** @return array{0: int, 1: int, 2: int} */
    private function hexToRgb(string $hex): array
    {
        $clean = ltrim($hex, '#');
        if (! preg_match('/^[0-9A-Fa-f]{6}$/', $clean)) {
            return [15, 118, 110];
        }

        return [
            hexdec(substr($clean, 0, 2)),
            hexdec(substr($clean, 2, 2)),
            hexdec(substr($clean, 4, 2)),
        ];
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $from
     * @param  array{0: int, 1: int, 2: int}  $to
     */
    private function mix(array $from, array $to, float $weight): string
    {
        return sprintf(
            '%d %d %d',
            (int) round($from[0] * (1 - $weight) + $to[0] * $weight),
            (int) round($from[1] * (1 - $weight) + $to[1] * $weight),
            (int) round($from[2] * (1 - $weight) + $to[2] * $weight),
        );
    }

    /** @param array{0: int, 1: int, 2: int} $rgb */
    private function formatRgb(array $rgb): string
    {
        return sprintf('%d %d %d', $rgb[0], $rgb[1], $rgb[2]);
    }
}
