/** One tag as it is stored: trimmed, inner whitespace collapsed. */
const clean = (tag: string) => tag.trim().replace(/\s+/g, ' ');

/**
 * `current` with the tags typed in `text` (separated by commas) added:
 * blanks and tags already present (ignoring case) are skipped, and nothing
 * is added beyond `max`.
 */
export function addTags(
    current: string[],
    text: string,
    max: number,
): string[] {
    const tags = [...current];
    const seen = new Set(current.map((tag) => tag.toLowerCase()));

    for (const tag of text.split(',').map(clean)) {
        if (tag === '' || seen.has(tag.toLowerCase()) || tags.length >= max) {
            continue;
        }

        seen.add(tag.toLowerCase());
        tags.push(tag);
    }

    return tags;
}
