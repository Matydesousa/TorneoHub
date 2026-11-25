import Alpine from 'alpinejs';
import { createPublicationComposer } from './publication-composer';
import { createAccountPassword } from './account-password';
import { createPrivateDocumentPreview } from './private-document-preview';

window.Alpine = Alpine;

Alpine.data('accountPassword', (options = {}) => createAccountPassword(options));
Alpine.data('privateDocumentPreview', (options = {}) => createPrivateDocumentPreview(options));
Alpine.data('publicationComposer', (options = {}) => createPublicationComposer(options));

Alpine.data('publicationGallery', (options = {}) => ({
    items: [],
    isOpen: false,
    index: 0,
    trigger: null,
    zoom: 1,
    imageWidth: 0,
    imageHeight: 0,
    drag: null,

    init() {
        this.items = options.items ?? JSON.parse(this.$refs.items.textContent);
    },

    currentItem() {
        return this.items[this.index] ?? null;
    },

    openAt(index, trigger) {
        this.resetZoom();
        this.index = index;
        this.trigger = trigger;
        this.isOpen = true;
        this.$nextTick(() => {
            if (!this.isOpen) {
                return;
            }
            if (!this.$refs.dialog.open) {
                this.$refs.dialog.showModal();
            }
            this.fitImage(this.$refs.galleryImage);
            this.$refs.closeButton?.focus();
        });
    },

    close() {
        this.resetZoom();
        this.isOpen = false;
        if (this.$refs.dialog.open) {
            this.$refs.dialog.close();
        }
        this.$nextTick(() => {
            if (!this.isOpen) {
                this.trigger?.focus();
            }
        });
    },

    previous() {
        this.resetZoom();
        this.index = (this.index - 1 + this.items.length) % this.items.length;
    },

    next() {
        this.resetZoom();
        this.index = (this.index + 1) % this.items.length;
    },

    fitImage(image) {
        const viewport = this.$refs.imageViewport;
        if (!viewport || !image?.naturalWidth || !image.naturalHeight) {
            return;
        }
        const scale = Math.min(1, viewport.clientWidth / image.naturalWidth, viewport.clientHeight / image.naturalHeight);
        this.imageWidth = Math.round(image.naturalWidth * scale);
        this.imageHeight = Math.round(image.naturalHeight * scale);
    },

    changeZoom(amount) {
        if (this.currentItem()?.type !== 'image') {
            return;
        }
        const viewport = this.$refs.imageViewport;
        const previousZoom = this.zoom;
        const centerX = (viewport.scrollLeft + viewport.clientWidth / 2) / previousZoom;
        const centerY = (viewport.scrollTop + viewport.clientHeight / 2) / previousZoom;
        this.zoom = Math.min(4, Math.max(1, Math.round((this.zoom + amount) * 100) / 100));
        this.$nextTick(() => {
            viewport.scrollLeft = centerX * this.zoom - viewport.clientWidth / 2;
            viewport.scrollTop = centerY * this.zoom - viewport.clientHeight / 2;
        });
    },

    resetZoom() {
        this.zoom = 1;
        this.drag = null;
        const viewport = this.$refs.imageViewport;
        if (viewport) {
            viewport.scrollLeft = 0;
            viewport.scrollTop = 0;
        }
    },

    startDrag(event) {
        if (this.zoom <= 1 || event.pointerType !== 'mouse' || event.button !== 0 || event.target.tagName !== 'IMG') {
            return;
        }
        event.preventDefault();
        const viewport = this.$refs.imageViewport;
        this.drag = { x: event.clientX, y: event.clientY, left: viewport.scrollLeft, top: viewport.scrollTop };
        viewport.setPointerCapture(event.pointerId);
    },

    moveDrag(event) {
        if (!this.drag) {
            return;
        }
        const viewport = this.$refs.imageViewport;
        viewport.scrollLeft = this.drag.left + this.drag.x - event.clientX;
        viewport.scrollTop = this.drag.top + this.drag.y - event.clientY;
    },
}));

Alpine.data('singleFileUpload', (options = {}) => ({
    file: null,
    previewUrl: null,
    clientError: '',
    dragActive: false,
    allowedTypes: options.allowedTypes ?? [],
    allowedExtensions: options.allowedExtensions ?? [],
    maxBytes: options.maxBytes ?? 0,
    maxLabel: options.maxLabel ?? '',

    chooseFile(fileList) {
        const files = Array.from(fileList ?? []);
        if (files.length > 1) {
            this.clientError = 'Elegí un solo archivo.';
            this.$refs.input.setCustomValidity(this.clientError);
            this.syncInput();

            return;
        }

        const selectedFile = files[0];
        if (!selectedFile) {
            this.syncInput();

            return;
        }

        const validationError = this.validateFile(selectedFile);
        if (validationError) {
            this.clientError = validationError;
            this.$refs.input.setCustomValidity(this.clientError);
            this.syncInput();

            return;
        }

        this.revokePreview();
        this.file = selectedFile;
        this.previewUrl = URL.createObjectURL(selectedFile);
        this.clientError = '';
        this.$refs.input.setCustomValidity('');
        this.syncInput();
    },

    validateFile(file) {
        const extension = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';
        const hasAllowedExtension = this.allowedExtensions.includes(extension);
        const hasAllowedType = file.type === '' || this.allowedTypes.includes(file.type);

        if (!hasAllowedExtension || !hasAllowedType) {
            return `El archivo no tiene un formato permitido. Elegí ${this.allowedExtensions.map((value) => value.toUpperCase()).join(', ')}.`;
        }

        if (this.maxBytes > 0 && file.size > this.maxBytes) {
            return `El archivo supera el máximo de ${this.maxLabel}.`;
        }

        return '';
    },

    clearFile() {
        this.revokePreview();
        this.file = null;
        this.previewUrl = null;
        this.clientError = '';
        this.$refs.input.setCustomValidity('');
        this.$refs.input.value = '';
    },

    syncInput() {
        const transfer = new DataTransfer();
        if (this.file) {
            transfer.items.add(this.file);
        }
        this.$refs.input.files = transfer.files;
    },

    revokePreview() {
        if (this.previewUrl) {
            URL.revokeObjectURL(this.previewUrl);
        }
    },

    isImage() {
        return this.file?.type.startsWith('image/') || /\.(jpe?g|png|webp)$/i.test(this.file?.name ?? '');
    },

    isPdf() {
        return this.file?.type === 'application/pdf' || this.file?.name.toLowerCase().endsWith('.pdf');
    },

    formatBytes(bytes) {
        if (bytes < 1024 * 1024) {
            return `${Math.max(1, Math.round(bytes / 1024))} KB`;
        }

        return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
    },
}));

Alpine.start();
