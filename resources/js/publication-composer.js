import { optimizePublicationImage } from './image-optimizer.js';

export function createPublicationComposer(options = {}) {
    return {
        files: [],
        errors: [],
        dragActive: false,
        isSubmitting: false,
        isProcessing: false,
        nextId: 1,
        maxBytes: options.maxBytes ?? 150 * 1024 * 1024,
        maxImageBytes: options.maxImageBytes ?? 10 * 1024 * 1024,
        maxVideoBytes: options.maxVideoBytes ?? 50 * 1024 * 1024,
        minTextHeight: options.minTextHeight ?? 128,
        maxTextHeight: options.maxTextHeight ?? 384,

        init() {
            this.$nextTick(() => this.resizePublicationText(this.$refs.body));
        },

        resizePublicationText(textarea) {
            if (!textarea) {
                return;
            }

            textarea.style.height = 'auto';
            const naturalHeight = Math.max(textarea.scrollHeight, this.minTextHeight);
            textarea.style.height = `${Math.min(naturalHeight, this.maxTextHeight)}px`;
            textarea.style.overflowY = naturalHeight > this.maxTextHeight ? 'auto' : 'hidden';
        },

        async addFiles(fileList) {
            if (this.isProcessing || this.isSubmitting) {
                this.syncInput();
                return;
            }
            const incoming = Array.from(fileList ?? []).filter((file) => !this.files.some((item) => (
                item.originalName === file.name
                && item.originalSize === file.size
                && item.file.lastModified === file.lastModified
            )));
            this.isProcessing = true;
            this.errors = [];
            try {
                const prepared = [];
                for (const original of incoming) {
                    const file = await optimizePublicationImage(original, this.maxImageBytes);
                    prepared.push({ file, originalName: original.name, originalSize: original.size });
                }
                const errors = this.validateFiles([...this.files.map((item) => item.file), ...prepared.map((item) => item.file)]);
                if (errors.length > 0) {
                    this.errors = errors;
                    return;
                }
                prepared.forEach((item) => {
                    this.files.push({
                        ...item,
                        id: this.nextId++,
                        url: URL.createObjectURL(item.file),
                        description: '',
                        type: this.isVideo(item.file) ? 'video' : 'image',
                    });
                });
            } catch (error) {
                this.errors = [error.message || 'No pudimos preparar las fotos. Volvé a elegirlas.'];
            } finally {
                this.isProcessing = false;
                this.syncInput();
            }
        },

        removeFile(id) {
            if (this.isProcessing || this.isSubmitting) {
                return;
            }
            const item = this.files.find((file) => file.id === id);
            if (item) {
                URL.revokeObjectURL(item.url);
            }
            this.files = this.files.filter((file) => file.id !== id);
            this.errors = [];
            this.syncInput();
        },

        clearFiles() {
            if (this.isProcessing || this.isSubmitting) {
                return;
            }
            this.files.forEach((item) => URL.revokeObjectURL(item.url));
            this.files = [];
            this.errors = [];
            this.syncInput();
        },

        validateFiles(files) {
            const errors = [];
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/webm'];
            const allowedExtension = /\.(jpe?g|png|webp|mp4|webm)$/i;
            const unsupported = files.find((file) => !allowedTypes.includes(file.type) || !allowedExtension.test(file.name));
            const totalBytes = files.reduce((total, file) => total + file.size, 0);

            if (unsupported) {
                errors.push(`El archivo ${unsupported.name} no es una imagen JPG, PNG o WEBP ni un video MP4 o WEBM.`);
            }
            const oversizedImage = files.find((file) => !this.isVideo(file) && file.size > this.maxImageBytes);
            const oversizedVideo = files.find((file) => this.isVideo(file) && file.size > this.maxVideoBytes);
            if (oversizedImage) {
                errors.push(`La imagen ${oversizedImage.name} supera el máximo de ${this.formatBytes(this.maxImageBytes)}.`);
            }
            if (oversizedVideo) {
                errors.push(`El video ${oversizedVideo.name} supera el máximo de ${this.formatBytes(this.maxVideoBytes)}.`);
            }
            if (totalBytes > this.maxBytes) {
                errors.push('Los archivos seleccionados superan el máximo total de 150 MB.');
            }

            return errors;
        },

        isVideo(file) {
            return file.type.startsWith('video/') || /\.(mp4|webm)$/i.test(file.name);
        },

        syncInput() {
            const transfer = new DataTransfer();
            this.files.forEach((item) => transfer.items.add(item.file));
            this.$refs.mediaInput.files = transfer.files;
        },

        formatBytes(bytes) {
            if (bytes < 1024 * 1024) {
                return `${Math.max(1, Math.round(bytes / 1024))} KB`;
            }

            return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
        },

        totalSize() {
            return this.formatBytes(this.files.reduce((total, item) => total + item.file.size, 0));
        },

        prepareSubmit() {
            if (this.isProcessing || this.isSubmitting) {
                return false;
            }
            const errors = this.validateFiles(this.files.map((item) => item.file));
            if (errors.length > 0) {
                this.errors = errors;

                return false;
            }

            this.syncInput();
            this.isSubmitting = true;

            return true;
        },
    };
}
