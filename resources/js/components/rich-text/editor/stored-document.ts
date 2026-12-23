import type {
    RichTextDocument,
    RichTextMark,
    RichTextNode,
} from '@/components/rich-text/types';

/*
 * Turns what the editor holds into the document the server stores (CRS-21).
 * The editor's own export carries attributes the server does not keep (a
 * cell's span of 1, a link's target, a code block's language). They are left
 * out here, so what is sent is what App\Domain\RichText\DocumentCleaner
 * would keep. Parts are never added, removed or moved inside the document,
 * so a part's path stays the same on both sides; only empty paragraphs at
 * the very end are dropped.
 */

/** A part as the editor exports it. */
type ExportedNode = {
    type?: string;
    attrs?: Record<string, unknown>;
    content?: ExportedNode[];
    marks?: { type: string; attrs?: Record<string, unknown> }[];
    text?: string;
};

const PLAIN_MARKS = ['bold', 'italic', 'code', 'subscript', 'superscript'];

/** A whole number of pixels, or nothing. */
function pixels(value: unknown): number | undefined {
    return typeof value === 'number' && Number.isInteger(value) && value >= 1
        ? value
        : undefined;
}

/** The attributes the server keeps for a part of this type. */
function storedAttrs(
    type: string,
    attrs: Record<string, unknown>,
): Record<string, unknown> {
    switch (type) {
        case 'heading':
            return { level: attrs.level };
        case 'orderedList':
            return typeof attrs.start === 'number' && attrs.start > 1
                ? { start: attrs.start }
                : {};
        case 'image': {
            const decorative = attrs.decorative === true;
            const width = pixels(attrs.width);
            const height = pixels(attrs.height);

            return {
                file: attrs.file,
                alt:
                    !decorative && typeof attrs.alt === 'string'
                        ? attrs.alt.trim()
                        : '',
                decorative,
                ...(width ? { width } : {}),
                ...(height ? { height } : {}),
            };
        }
        case 'formula':
        case 'formulaBlock':
            return {
                latex: typeof attrs.latex === 'string' ? attrs.latex : '',
            };
        default:
            return {};
    }
}

function storedMarks(marks: ExportedNode['marks']): RichTextMark[] {
    const stored: RichTextMark[] = [];

    for (const mark of marks ?? []) {
        if (mark.type === 'link' && typeof mark.attrs?.href === 'string') {
            stored.push({ type: 'link', attrs: { href: mark.attrs.href } });
        } else if (
            mark.type === 'language' &&
            typeof mark.attrs?.code === 'string'
        ) {
            stored.push({
                type: 'language',
                attrs: { code: mark.attrs.code },
            });
        } else if (PLAIN_MARKS.includes(mark.type)) {
            stored.push({ type: mark.type } as RichTextMark);
        }
    }

    return stored;
}

function storedNode(node: ExportedNode): RichTextNode {
    const type = node.type ?? '';
    const attrs = storedAttrs(type, node.attrs ?? {});
    const content = (node.content ?? []).map(storedNode);
    const marks = storedMarks(node.marks);

    return {
        type,
        ...(Object.keys(attrs).length > 0 ? { attrs } : {}),
        ...(content.length > 0 ? { content } : {}),
        ...(typeof node.text === 'string' ? { text: node.text } : {}),
        ...(marks.length > 0 ? { marks } : {}),
    };
}

/** Whether a part holds something to read: text, an image or a formula. */
function hasContent(node: RichTextNode): boolean {
    if (
        node.type === 'image' ||
        node.type === 'formula' ||
        node.type === 'formulaBlock'
    ) {
        return true;
    }

    if (node.type === 'text') {
        return (node.text ?? '').trim() !== '';
    }

    return (node.content ?? []).some(hasContent);
}

const isEmptyParagraph = (node: RichTextNode) =>
    node.type === 'paragraph' && (node.content ?? []).length === 0;

/**
 * The document to store, or null when the editor holds nothing to read (no
 * text, image or formula), which the server stores as "no content".
 */
export function toStoredDocument(
    exported: ExportedNode,
): RichTextDocument | null {
    const content = (exported.content ?? []).map(storedNode);

    // The editor keeps an empty paragraph after a table or an image so the
    // cursor has somewhere to go. It is not part of what was written.
    while (
        content.length > 0 &&
        isEmptyParagraph(content[content.length - 1])
    ) {
        content.pop();
    }

    return content.some(hasContent) ? { type: 'doc', content } : null;
}

/** The value of the form field: the document as JSON text, or nothing. */
export function serializeDocument(document: RichTextDocument | null): string {
    return document ? JSON.stringify(document) : '';
}
