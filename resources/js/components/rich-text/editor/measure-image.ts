/** The width and height of an image file in pixels, as the browser reads it. */
export type ImageSize = { width: number; height: number };

/**
 * Measures an image file before it is sent (CRS-06), so that an image that
 * is too large never leaves the browser and the document can reserve the
 * right space for it. Resolves to null when the file is not an image the
 * browser can read.
 */
export function measureImage(file: File): Promise<ImageSize | null> {
    return new Promise((resolve) => {
        // A local object URL for the chosen file; nothing is fetched.
        const address = URL.createObjectURL(file);
        const image = new Image();

        const finish = (size: ImageSize | null) => {
            URL.revokeObjectURL(address);
            resolve(size);
        };

        image.onload = () =>
            finish(
                image.naturalWidth > 0 && image.naturalHeight > 0
                    ? {
                          width: image.naturalWidth,
                          height: image.naturalHeight,
                      }
                    : null,
            );
        image.onerror = () => finish(null);
        image.src = address;
    });
}
