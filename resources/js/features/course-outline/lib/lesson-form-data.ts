import type {
    LessonTypeOption,
    LessonTypeValue,
} from '@/features/course-outline/types';

/**
 * The value of the "estimated time" input as the server takes it: a number
 * of minutes, or null when the input is empty. A value that is not a whole
 * number is sent as typed, so the server says what is wrong with it.
 */
export function toMinutes(value: unknown): number | null {
    const text = typeof value === 'string' ? value.trim() : '';

    if (text === '') {
        return null;
    }

    const minutes = Number(text);

    return Number.isFinite(minutes) ? minutes : null;
}

/** The type a new lesson starts with: text, or the first one offered. */
export function defaultLessonType(types: LessonTypeOption[]): LessonTypeValue {
    return types.some((type) => type.value === 'text')
        ? 'text'
        : (types[0]?.value ?? 'text');
}
