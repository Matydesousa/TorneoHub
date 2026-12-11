@php
    $titleInitials = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $settings['tournament_title']) ?: 'TH', 0, 2));
@endphp
<section class="th-card border border-slate-200/80 bg-white p-6 shadow-sm"
    x-data="{
        preset: @js(old('theme_preset', $theme['preset'])),
        primary: @js(old('theme_primary_color', $theme['primary_hex'])),
        accent: @js(old('theme_accent_color', $theme['accent_hex'])),
        headerStyle: @js(old('theme_header_style', $theme['header_style'])),
        heroStyle: @js(old('theme_hero_style', $theme['hero_style'])),
        cardRadius: @js(old('theme_card_radius', $theme['card_radius'])),
        surfaceStyle: @js(old('theme_surface_style', $theme['surface_style'])),
        logoIcon: @js(old('theme_logo_icon', $theme['logo_icon'])),
        logoCustomColors: @js((bool) old('theme_logo_custom_colors', $theme['logo_bg_color'] !== null || $theme['logo_fg_color'] !== null)),
        logoBg: @js(old('theme_logo_bg_color', $theme['logo_bg_effective'])),
        logoFg: @js(old('theme_logo_fg_color', $theme['logo_fg_effective'])),
        presets: @js($themeOptions['presets']),
        selectPreset(key) {
            this.preset = key;
            if (this.presets[key]) {
                this.primary = this.presets[key].primary;
                this.accent = this.presets[key].accent;
                if (!this.logoCustomColors) {
                    this.logoBg = this.primary;
                    this.logoFg = this.accent;
                }
            }
        },
        radiusPx() {
            return this.cardRadius === 'sharp' ? '8px' : (this.cardRadius === 'pill' ? '24px' : '14px');
        },
        surfaceBg() {
            return this.surfaceStyle === 'warm' ? '#faf8f5' : (this.surfaceStyle === 'contrast' ? '#eef2f6' : '#f7f9f9');
        },
        previewLogoStyle() {
            if (this.logoCustomColors) {
                return { backgroundColor: this.logoBg, color: this.logoFg };
            }
            return this.headerStyle === 'solid'
                ? { backgroundColor: 'rgba(255,255,255,0.16)', color: this.accent }
                : { backgroundColor: this.primary, color: '#ffffff' };
        }
    }">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-brand-950">Apariencia, logo y estilo visual</h2>
            <p class="mt-1 text-xs text-slate-500">Elegí una paleta predeterminada o definí colores, emblema y formato visual propios de tu torneo.</p>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">
            <span class="h-2 w-2 rounded-full bg-brand-600"></span>
            Personalización en vivo
        </span>
    </div>

    <form method="POST" action="{{ route('admin.appearance.update') }}" class="mt-5 space-y-6">
        @csrf

        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Paletas predefinidas</p>
            <div class="mt-2.5 grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
                @foreach($themeOptions['presets'] as $key => $info)
                    <button type="button" @click="selectPreset('{{ $key }}')"
                        :class="preset === '{{ $key }}' ? 'border-slate-900 ring-2 ring-slate-900/15 bg-slate-50' : 'border-slate-200 bg-white hover:border-slate-300'"
                        class="flex flex-col items-start gap-2 rounded-xl border p-3 text-left">
                        <div class="flex items-center gap-1.5">
                            <span class="h-5 w-5 rounded-full border border-black/10" style="background-color: {{ $info['primary'] }}"></span>
                            <span class="h-5 w-5 rounded-full border border-black/10" style="background-color: {{ $info['accent'] }}"></span>
                        </div>
                        <span class="text-xs font-bold text-slate-900">{{ $info['label'] }}</span>
                    </button>
                @endforeach

                <button type="button" @click="preset = 'custom'"
                    :class="preset === 'custom' ? 'border-slate-900 ring-2 ring-slate-900/15 bg-slate-50' : 'border-slate-200 bg-white hover:border-slate-300'"
                    class="flex flex-col items-start gap-2 rounded-xl border p-3 text-left">
                    <div class="flex items-center gap-1.5">
                        <span class="h-5 w-5 rounded-full border border-black/10" :style="{ backgroundColor: primary }"></span>
                        <span class="h-5 w-5 rounded-full border border-black/10" :style="{ backgroundColor: accent }"></span>
                    </div>
                    <span class="text-xs font-bold text-slate-900">Personalizado</span>
                </button>
            </div>
            <input type="hidden" name="theme_preset" :value="preset">
        </div>

        <div class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:grid-cols-2 lg:grid-cols-4">
            <label class="text-xs font-medium text-slate-700">Color principal
                <div class="mt-1.5 flex items-center gap-2">
                    <input type="color" name="theme_primary_color" x-model="primary" @input="preset = 'custom'" class="h-9 w-12 cursor-pointer rounded-lg border border-slate-300 bg-white p-0.5">
                    <input type="text" x-model="primary" @input="preset = 'custom'" maxlength="7" class="w-24 rounded-lg border-slate-300 font-mono text-xs uppercase">
                </div>
            </label>

            <label class="text-xs font-medium text-slate-700">Color de acento
                <div class="mt-1.5 flex items-center gap-2">
                    <input type="color" name="theme_accent_color" x-model="accent" @input="preset = 'custom'" class="h-9 w-12 cursor-pointer rounded-lg border border-slate-300 bg-white p-0.5">
                    <input type="text" x-model="accent" @input="preset = 'custom'" maxlength="7" class="w-24 rounded-lg border-slate-300 font-mono text-xs uppercase">
                </div>
            </label>

            <label class="text-xs font-medium text-slate-700">Estilo de barra superior
                <select name="theme_header_style" x-model="headerStyle" class="mt-1.5 w-full rounded-lg border-slate-300 text-xs">
                    @foreach($themeOptions['headerStyles'] as $val => $lbl)
                        <option value="{{ $val }}">{{ $lbl }}</option>
                    @endforeach
                </select>
            </label>

            <label class="text-xs font-medium text-slate-700">Estilo de portada
                <select name="theme_hero_style" x-model="heroStyle" class="mt-1.5 w-full rounded-lg border-slate-300 text-xs">
                    @foreach($themeOptions['heroStyles'] as $val => $lbl)
                        <option value="{{ $val }}">{{ $lbl }}</option>
                    @endforeach
                </select>
            </label>

            <label class="text-xs font-medium text-slate-700 sm:col-span-1 lg:col-span-2">Bordes de tarjetas
                <select name="theme_card_radius" x-model="cardRadius" class="mt-1.5 w-full rounded-lg border-slate-300 text-xs">
                    @foreach($themeOptions['cardRadii'] as $val => $lbl)
                        <option value="{{ $val }}">{{ $lbl }}</option>
                    @endforeach
                </select>
            </label>

            <label class="text-xs font-medium text-slate-700 sm:col-span-1 lg:col-span-2">Fondo del portal
                <select name="theme_surface_style" x-model="surfaceStyle" class="mt-1.5 w-full rounded-lg border-slate-300 text-xs">
                    @foreach($themeOptions['surfaceStyles'] as $val => $lbl)
                        <option value="{{ $val }}">{{ $lbl }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <div class="space-y-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Logo y emblema del torneo</p>
                    <p class="mt-0.5 text-xs text-slate-500">Elegí un ícono predeterminado o iniciales y, si querés, asignale colores propios.</p>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="hidden" name="theme_logo_custom_colors" value="0">
                    <input type="checkbox" name="theme_logo_custom_colors" value="1" x-model="logoCustomColors" class="rounded border-slate-300 text-brand-700">
                    <span>Personalizar colores del logo</span>
                </label>
            </div>

            <input type="hidden" name="theme_logo_icon" :value="logoIcon">
            <div class="grid grid-cols-3 gap-2 sm:grid-cols-5 lg:grid-cols-9">
                @foreach($themeOptions['logoIcons'] as $iconKey => $iconLabel)
                    <button type="button" @click="logoIcon = '{{ $iconKey }}'"
                        :class="logoIcon === '{{ $iconKey }}' ? 'border-brand-700 bg-white ring-2 ring-brand-700/20 text-brand-900' : 'border-slate-200 bg-white/80 text-slate-600 hover:border-slate-300'"
                        class="flex flex-col items-center justify-center gap-1.5 rounded-xl border px-2 py-2.5 text-center">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg" :style="previewLogoStyle()">
                            @if($iconKey === 'initials')
                                <span class="text-[11px] font-bold">{{ $titleInitials }}</span>
                            @elseif($iconKey === 'shield')
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4.5 6.2v5.4c0 4.6 3.2 8.7 7.5 9.9 4.3-1.2 7.5-5.3 7.5-9.9V6.2L12 3Z" /></svg>
                            @elseif($iconKey === 'medal')
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 3h9l-2 5.5h-5L7.5 3ZM12 8.5a6.5 6.5 0 1 0 0 13 6.5 6.5 0 0 0 0-13Z" /></svg>
                            @elseif($iconKey === 'ball')
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><circle cx="12" cy="12" r="9" /><path stroke-linecap="round" stroke-linejoin="round" d="m12 7 3.5 2.5-1.3 4.1H9.8L8.5 9.5 12 7Zm0-4v4m6.5 1.5-3 1m1 9.5-2.3-3.4M5.5 18l2.3-3.4M3.5 9.5l5 0" /></svg>
                            @elseif($iconKey === 'flame')
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.5 3 5 5.6 5 9a5 5 0 1 1-10 0c0-2 .9-3.9 2.2-5.4.3 1.4 1.3 2.4 2.4 2.4.2-2 .2-4 .4-6Z" /></svg>
                            @elseif($iconKey === 'star')
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8-4.3-4.1 5.9-.9L12 3.5Z" /></svg>
                            @elseif($iconKey === 'crown')
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m3.5 8 4.5 4 4-6 4 6 4.5-4-1.5 10h-14L3.5 8Z" /></svg>
                            @elseif($iconKey === 'flag')
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 20V4m0 1h11l-1.5 4L16 13H5" /></svg>
                            @else
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4m-5-9a5 5 0 0 0 10 0V4H7v8Zm10-7h2a2 2 0 0 1 0 4h-2M7 5H5a2 2 0 0 0 0 4h2" /></svg>
                            @endif
                        </span>
                        <span class="text-[11px] font-semibold">{{ $iconLabel }}</span>
                    </button>
                @endforeach
            </div>

            <div x-cloak x-show="logoCustomColors" class="grid gap-4 border-t border-slate-200 pt-3 sm:grid-cols-2">
                <label class="text-xs font-medium text-slate-700">Color de fondo del logo
                    <div class="mt-1.5 flex items-center gap-2">
                        <input type="color" name="theme_logo_bg_color" x-model="logoBg" :disabled="!logoCustomColors" class="h-9 w-12 cursor-pointer rounded-lg border border-slate-300 bg-white p-0.5">
                        <input type="text" x-model="logoBg" :disabled="!logoCustomColors" maxlength="7" class="w-24 rounded-lg border-slate-300 font-mono text-xs uppercase">
                    </div>
                </label>
                <label class="text-xs font-medium text-slate-700">Color del ícono / texto
                    <div class="mt-1.5 flex items-center gap-2">
                        <input type="color" name="theme_logo_fg_color" x-model="logoFg" :disabled="!logoCustomColors" class="h-9 w-12 cursor-pointer rounded-lg border border-slate-300 bg-white p-0.5">
                        <input type="text" x-model="logoFg" :disabled="!logoCustomColors" maxlength="7" class="w-24 rounded-lg border-slate-300 font-mono text-xs uppercase">
                    </div>
                </label>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 p-4" :style="{ backgroundColor: surfaceBg(), borderRadius: radiusPx() }">
            <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Vista previa rápida</p>
            <div class="overflow-hidden border"
                :style="{ backgroundColor: '#ffffff', color: '#0f172a', borderColor: '#e2e8f0', borderRadius: radiusPx() }">
                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5"
                    :style="headerStyle === 'solid' ? { backgroundColor: primary, color: '#ffffff' } : {}">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-xs font-bold" :style="previewLogoStyle()">
                            <template x-if="logoIcon === 'initials'"><span>{{ $titleInitials }}</span></template>
                            <template x-if="logoIcon === 'shield'"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4.5 6.2v5.4c0 4.6 3.2 8.7 7.5 9.9 4.3-1.2 7.5-5.3 7.5-9.9V6.2L12 3Z" /></svg></template>
                            <template x-if="logoIcon === 'medal'"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 3h9l-2 5.5h-5L7.5 3ZM12 8.5a6.5 6.5 0 1 0 0 13 6.5 6.5 0 0 0 0-13Z" /></svg></template>
                            <template x-if="logoIcon === 'ball'"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><circle cx="12" cy="12" r="9" /><path stroke-linecap="round" stroke-linejoin="round" d="m12 7 3.5 2.5-1.3 4.1H9.8L8.5 9.5 12 7Zm0-4v4m6.5 1.5-3 1m1 9.5-2.3-3.4M5.5 18l2.3-3.4M3.5 9.5l5 0" /></svg></template>
                            <template x-if="logoIcon === 'flame'"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.5 3 5 5.6 5 9a5 5 0 1 1-10 0c0-2 .9-3.9 2.2-5.4.3 1.4 1.3 2.4 2.4 2.4.2-2 .2-4 .4-6Z" /></svg></template>
                            <template x-if="logoIcon === 'star'"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8-4.3-4.1 5.9-.9L12 3.5Z" /></svg></template>
                            <template x-if="logoIcon === 'crown'"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m3.5 8 4.5 4 4-6 4 6 4.5-4-1.5 10h-14L3.5 8Z" /></svg></template>
                            <template x-if="logoIcon === 'flag'"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 20V4m0 1h11l-1.5 4L16 13H5" /></svg></template>
                            <template x-if="logoIcon === 'trophy'"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4m-5-9a5 5 0 0 0 10 0V4H7v8Zm10-7h2a2 2 0 0 1 0 4h-2M7 5H5a2 2 0 0 0 0 4h2" /></svg></template>
                        </span>
                        <span class="text-xs font-bold">{{ $settings['tournament_title'] }}</span>
                    </div>
                    <span class="rounded-lg px-2.5 py-1 text-[11px] font-semibold" :style="headerStyle === 'solid' ? { backgroundColor: '#ffffff', color: primary } : { backgroundColor: primary, color: '#ffffff' }">Iniciar sesión</span>
                </div>
                <div x-show="headerStyle === 'solid'" class="flex gap-3 border-t border-slate-200 bg-white px-4 text-[11px]">
                    <span class="border-b-2 py-2 font-semibold" :style="{ borderColor: primary, color: primary }">General</span>
                    <span class="py-2 font-medium text-slate-500">Fixture</span>
                    <span class="py-2 font-medium text-slate-500">{{ $settings['team_label_plural'] }}</span>
                </div>
            </div>
        </div>

        <div>
            <button class="rounded-lg bg-brand-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-900">Aplicar estilo y colores</button>
        </div>
    </form>
</section>
