import type {
    RichTextImages,
    RichTextImageState,
} from '@/components/rich-text/types';

/** The answer to an upload: the stored file, or why it was refused. */
export type RichTextImageUpload =
    | { ok: true; id: string; state: RichTextImageState; url: string | null }
    /** `message` is the server's translated reason, or null when it gave none. */
    | { ok: false; message: string | null };

/**
 * What the editor needs to know and do about images (CRS-06). The limits
 * come from the server; `upload` and `status` are given by the feature that
 * uses the editor, because the routes belong to it.
 */
export type RichTextImageOptions = {
    /** The largest file accepted, in bytes. */
    maxBytes: number;
    /** The largest width and height accepted, in pixels. */
    maxDimension: number;
    /** How many images one document may hold. */
    maxCount: number;
    /** The media types accepted, e.g. "image/png". */
    types: string[];
    /** The accepted types in words, e.g. "PNG, JPEG, WebP". */
    typesLabel: string;
    /** Sends a file to be stored and checked. Never rejects. */
    upload: (file: File) => Promise<RichTextImageUpload>;
    /**
     * Where the named files stand, with a fresh link for each one that may
     * be shown; null when no answer could be had. Never rejects.
     */
    status: (ids: string[]) => Promise<RichTextImages | null>;
};

/** A language a run of text can be marked as. */
export type RichTextLanguage = { code: string; label: string };
