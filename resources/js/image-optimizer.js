export async function optimizePublicationImage(file, maxBytes = 10 * 1024 * 1024) {
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        return file;
    }

    const url = URL.createObjectURL(file);
    const image = new Image();
    const canvas = document.createElement('canvas');

    try {
        await new Promise((resolve, reject) => {
            image.onload = resolve;
            image.onerror = () => reject(new Error(`No pudimos leer la imagen ${file.name}. Probá guardarla nuevamente como JPG, PNG o WEBP.`));
            image.src = url;
        });

        const context = canvas.getContext('2d');
        if (!context || !image.naturalWidth || !image.naturalHeight) {
            throw new Error(`No pudimos preparar la imagen ${file.name}. Probá desde otro navegador o elegí otra foto.`);
        }

        let longestSide = 2560;
        let result;
        const targetBytes = Math.min(2 * 1024 * 1024, maxBytes);

        for (const quality of [0.84, 0.76, 0.68, 0.68, 0.68]) {
            const scale = Math.min(1, longestSide / Math.max(image.naturalWidth, image.naturalHeight));
            canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
            canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
            context.drawImage(image, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', quality));
            if (!blob) {
                throw new Error(`No pudimos comprimir la imagen ${file.name}. Probá guardarla nuevamente o elegí otra foto.`);
            }
            if (!result || blob.size < result.size) {
                result = blob;
            }
            if (result.size <= targetBytes) {
                break;
            }
            if (quality <= 0.68) {
                longestSide = Math.max(1024, Math.round(longestSide * 0.75));
            }
        }

        if (file.size <= result.size && Math.max(image.naturalWidth, image.naturalHeight) <= 2560 && file.size <= maxBytes) {
            return file;
        }
        if (result.size > maxBytes) {
            throw new Error(`No pudimos reducir lo suficiente la imagen ${file.name}. Elegí una versión más pequeña.`);
        }

        const extension = result.type === 'image/webp' ? 'webp' : 'png';

        return new File([result], `${file.name.replace(/\.[^.]+$/, '')}.${extension}`, {
            type: result.type,
            lastModified: file.lastModified,
        });
    } catch (error) {
        if (error.message?.startsWith('No pudimos')) {
            throw error;
        }
        throw new Error(`No pudimos preparar la imagen ${file.name}. Probá guardarla nuevamente o elegí otra foto.`);
    } finally {
        URL.revokeObjectURL(url);
        image.src = '';
        canvas.width = 0;
        canvas.height = 0;
    }
}
