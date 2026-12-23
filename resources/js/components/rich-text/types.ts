/*
 * The rich-text document the server sends (CRS-21; openspec: rich-text). It
 * is the Tiptap/ProseMirror JSON shape, already cleaned by
 * App\Domain\RichText\DocumentCleaner. The viewer still treats every field as
 * untrusted and ignores what it does not know.
 */

export type RichTextMark =
    | { type: 'bold' | 'italic' | 'code' | 'subscript' | 'superscript' }
    /** `href` is an http(s) or mailto: address. */
    | { type: 'link'; attrs: { href: string } }
    /** `code` is a language code such as 'bn' or 'ar'. */
    | { type: 'language'; attrs: { code: string } };

/**
 * One part of a document. Block types: paragraph, heading, bulletList,
 * orderedList, listItem, blockquote, codeBlock, horizontalRule, table,
 * tableRow, tableHeader, tableCell, image, formulaBlock. Inline types: text,
 * hardBreak, formula. Empty `attrs`, `content` and `marks` are left out.
 */
export type RichTextNode = {
    type: string;
    attrs?: Record<string, unknown>;
    content?: RichTextNode[];
    marks?: RichTextMark[];
    text?: string;
};

export type RichTextDocument = { type: 'doc'; content: RichTextNode[] };

export type RichTextImageState =
    | 'ready'
    | 'pending'
    | 'refused'
    | 'unavailable';

/** What the server knows about each image of a document, by file id. */
export type RichTextImages = Record<
    string,
    { state: RichTextImageState; url: string | null }
>;

/** One row of the accessibility report (A11Y-09). */
export type RichTextIssue = {
    code: string;
    /** Already translated by the server. */
    message: string;
    /** Indexes from the document down to the part. */
    path: number[];
    excerpt: string;
};
