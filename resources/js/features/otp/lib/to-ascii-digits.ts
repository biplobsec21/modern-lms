/** Zero of each digit set people may type a passcode in (Bengali, Arabic-Indic, Persian). */
const DIGIT_ZEROS = [0x09e6, 0x0660, 0x06f0];

/**
 * Converts Bengali and Arabic-Indic digits to 0-9 and drops every other
 * character (spaces, dashes), so "১২৩ ৪৫৬" and "123-456" both become "123456".
 */
export function toAsciiDigits(value: string): string {
    let digits = '';

    for (const character of value) {
        const code = character.codePointAt(0) ?? 0;

        if (code >= 0x30 && code <= 0x39) {
            digits += character;

            continue;
        }

        const zero = DIGIT_ZEROS.find(
            (start) => code >= start && code <= start + 9,
        );

        if (zero !== undefined) {
            digits += String(code - zero);
        }
    }

    return digits;
}
