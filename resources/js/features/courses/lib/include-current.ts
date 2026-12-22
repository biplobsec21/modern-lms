/**
 * `options` followed by any of `current` that the options lack, so a choice
 * already saved (an owner or instructor who can no longer be picked) is
 * still shown and can be kept or taken off.
 */
export function includeCurrent<T extends { id: string }>(
    options: T[],
    current: T[],
): T[] {
    const offered = new Set(options.map((option) => option.id));

    return [...options, ...current.filter((item) => !offered.has(item.id))];
}
