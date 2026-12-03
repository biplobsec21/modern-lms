// Look-alike characters (0/O, 1/l/I) are left out: the password is read
// aloud or typed from a note by the person receiving it.
const LOWER = 'abcdefghijkmnpqrstuvwxyz';
const UPPER = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
const DIGITS = '23456789';
const SYMBOLS = '!@#$%*?-_+=';
const PASSWORD_LENGTH = 16;

/** Uniform random integer in [0, max) from the platform CSPRNG. */
function randomIndex(max: number): number {
    const limit = Math.floor(0x1_0000_0000 / max) * max;
    const buffer = new Uint32Array(1);

    for (;;) {
        crypto.getRandomValues(buffer);

        if (buffer[0] < limit) {
            return buffer[0] % max;
        }
    }
}

function pick(alphabet: string): string {
    return alphabet[randomIndex(alphabet.length)];
}

/** 16 characters with at least one lower, upper, digit and symbol. */
export function generateTemporaryPassword(): string {
    const all = LOWER + UPPER + DIGITS + SYMBOLS;
    const characters = [pick(LOWER), pick(UPPER), pick(DIGITS), pick(SYMBOLS)];

    while (characters.length < PASSWORD_LENGTH) {
        characters.push(pick(all));
    }

    for (let index = characters.length - 1; index > 0; index--) {
        const other = randomIndex(index + 1);

        [characters[index], characters[other]] = [
            characters[other],
            characters[index],
        ];
    }

    return characters.join('');
}
