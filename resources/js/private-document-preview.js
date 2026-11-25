export function createPrivateDocumentPreview(options = {}, dependencies = {}) {
    const request = dependencies.fetch ?? ((...args) => fetch(...args));
    const createUrl = dependencies.createObjectURL ?? ((blob) => URL.createObjectURL(blob));
    const revokeUrl = dependencies.revokeObjectURL ?? ((url) => URL.revokeObjectURL(url));
    return {
        isOpen: false,
        loading: false,
        error: '',
        objectUrl: null,
        mimeType: null,
        zoom: 1,
        controller: null,
        disposed: false,

        async toggle() {
            this.isOpen = !this.isOpen;
            if (this.isOpen && !this.objectUrl && !this.loading) {
                await this.load();
            }
        },

        async load() {
            if (this.loading || this.disposed) {
                return;
            }
            this.loading = true;
            this.error = '';
            this.controller = new AbortController();
            try {
                const response = await request(options.url, {
                    credentials: 'same-origin',
                    redirect: 'error',
                    cache: 'no-store',
                    signal: this.controller.signal,
                });
                if (!response.ok) {
                    this.error = response.status === 403
                        ? 'Tu cuenta no tiene permiso para ver este documento.'
                        : 'No pudimos mostrar el documento. Probá nuevamente o avisá a la organización.';
                    return;
                }
                const blob = await response.blob();
                if (this.disposed) {
                    return;
                }
                const mimeType = blob.type.split(';')[0].trim().toLowerCase();
                if (!blob.size || !['application/pdf', 'image/jpeg', 'image/png', 'image/webp'].includes(mimeType)) {
                    this.error = 'No pudimos mostrar este archivo. Probá con la opción Descargar.';
                    return;
                }
                this.mimeType = mimeType;
                this.objectUrl = createUrl(blob);
            } catch {
                if (!this.disposed) {
                    this.error = 'No pudimos cargar el documento. Si tu sesión venció, volvé a iniciar sesión.';
                }
            } finally {
                if (!this.disposed) {
                    this.loading = false;
                }
            }
        },

        changeZoom(amount) {
            this.zoom = Math.max(1, Math.min(3, this.zoom + amount));
        },

        destroy() {
            this.disposed = true;
            this.controller?.abort();
            if (this.objectUrl) {
                revokeUrl(this.objectUrl);
                this.objectUrl = null;
            }
        },
    };
}
