<section class="th-card border border-slate-200/80 bg-white p-6 shadow-sm"
    x-data="{
        preset: @js(old('theme_preset', $theme['preset'])),
        primary: @js(old('theme_primary_color', $theme['primary_hex'])),
        accent: @js(old('theme_accent_color', $theme['accent_hex'])),
        headerStyle: @js(old('theme_header_style', $theme['header_style'])),
        heroStyle: @js(old('theme_hero_style', $theme['hero_style'])),
        cardRadius: @js(old('theme_card_radius', $theme['card_radius'])),
        surfaceStyle: @js(old('theme_surface_style', $theme['surface_style'])),
        presets: @js($themeOptions['presets']),
        selectPreset(key) {
            this.preset = key;
            if (this.presets[key]) {
                this.primary = this.presets[key].primary;
                this.accent = this.presets[key].accent;
            }
        },
        radiusPx() {
            return this.cardRadius === 'sharp' ? '8px' : (this.cardRadius === 'pill' ? '24px' : '16px');
        },
        surfaceBg() {
            return this.surfaceStyle === 'warm' ? '#faf8f5' : (this.surfaceStyle === 'contrast' ? '#eef2f6' : '#f6f8fb');
        }
    }">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Apariencia, paleta y estilo visual</h2>
            <p class="mt-1 text-xs text-slate-500">Elegí una paleta predeterminada o definí los colores y el formato visual propios de tu torneo.</p>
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

        <div class="rounded-xl border border-slate-200 p-4" :style="{ backgroundColor: surfaceBg(), borderRadius: radiusPx() }">
            <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Vista previa rápida</p>
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border px-4 py-2.5"
                :style="headerStyle === 'solid' ? { backgroundColor: primary, color: '#ffffff', borderColor: 'transparent', borderRadius: radiusPx() } : { backgroundColor: '#ffffff', color: '#0f172a', borderColor: '#e2e8f0', borderRadius: radiusPx() }">
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-xs font-extrabold text-white" :style="{ backgroundColor: headerStyle === 'solid' ? accent : primary }">TH</span>
                    <span class="text-xs font-bold">{{ $settings['tournament_title'] }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold text-white" :style="{ backgroundColor: primary }">General</span>
                    <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold text-slate-900" :style="{ backgroundColor: accent }">Destacado</span>
                </div>
            </div>
        </div>

        <div>
            <button class="rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">Aplicar estilo y colores</button>
        </div>
    </form>
</section>
