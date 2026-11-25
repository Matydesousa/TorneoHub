export function createAccountPassword(options = {}, dependencies = {}) {
    const send = dependencies.fetch ?? ((...args) => globalThis.fetch(...args));
    const csrfToken = dependencies.csrfToken ?? (() => document.querySelector('meta[name="csrf-token"]')?.content);
    const copy = dependencies.copy ?? ((text) => navigator.clipboard.writeText(text));

    return {
        available: Boolean(options.available),
        visible: false,
        busy: false,
        password: '',
        currentPassword: '',
        error: '',
        notice: '',
        version: 0,

        hide() {
            this.version++;
            this.visible = false;
            this.password = '';
            this.currentPassword = '';
        },

        async request(url, data = {}) {
            const token = csrfToken();
            if (!token) throw new Error('Actualizá Configuración para continuar.');
            const response = await send(url, {
                method: 'POST', credentials: 'same-origin', cache: 'no-store', redirect: 'error',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify(data),
            });
            let result = {};
            try { result = await response.json(); } catch { /* Aviso amigable debajo. */ }
            if (!response.ok) {
                if (response.status === 409) this.available = false;
                const messages = {
                    401: 'La sesión finalizó. Volvé a iniciar sesión para continuar.',
                    419: 'La sesión finalizó. Actualizá la página y volvé a iniciar sesión.',
                    403: 'Solo el administrador puede consultar las contraseñas.',
                    404: 'La cuenta ya no está disponible. Actualizá Configuración.',
                    429: 'Realizaste varios intentos seguidos. Esperá un momento y volvé a intentar.',
                };
                const validation = [409, 422].includes(response.status)
                    ? result.errors?.current_password?.[0] ?? result.message
                    : null;
                throw new Error(messages[response.status] ?? validation ?? 'No se pudo completar la acción. Intentá nuevamente más tarde.');
            }
            return result;
        },

        async toggle() {
            if (this.visible) { this.hide(); return; }
            if (this.busy || !this.available) return;
            const version = this.version;
            this.busy = true;
            this.error = '';
            this.notice = '';
            try {
                const result = await this.request(options.revealUrl);
                if (version !== this.version) return;
                if (typeof result.password !== 'string' || result.password === '') throw new Error('No se pudo consultar la contraseña actual. Actualizá Configuración e intentá nuevamente.');
                this.password = result.password;
                this.visible = true;
            } catch (error) {
                if (version === this.version) this.error = error instanceof TypeError ? 'No se pudo conectar. Revisá tu conexión e intentá nuevamente.' : error.message;
            } finally {
                this.busy = false;
            }
        },

        async registerPassword() {
            if (this.busy) return;
            this.busy = true;
            this.error = '';
            this.notice = '';
            try {
                const result = await this.request(options.registerUrl, { current_password: this.currentPassword });
                this.available = true;
                this.notice = result.message;
            } catch (error) {
                this.error = error instanceof TypeError ? 'No se pudo conectar. Revisá tu conexión e intentá nuevamente.' : error.message;
            } finally {
                this.currentPassword = '';
                this.busy = false;
            }
        },

        async copyCredentials() {
            if (!this.visible || !this.password) return;
            this.error = '';
            this.notice = '';
            try {
                await copy(`Correo: ${options.email}\nContraseña: ${this.password}`);
                this.notice = 'Correo y contraseña copiados. Compartilos solo con la persona designada.';
            } catch {
                this.error = 'No se pudo copiar automáticamente. Seleccioná el correo y la contraseña visibles para copiarlos.';
            }
        },
    };
}
