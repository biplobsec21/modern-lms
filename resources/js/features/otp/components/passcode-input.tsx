import type { ClipboardEvent, ComponentProps, InputEvent } from 'react';
import { Input } from '@/components/ui/input';
import { toAsciiDigits } from '@/features/otp/lib/to-ascii-digits';
import { cn } from '@/lib/utils';

type PasscodeInputProps = Omit<
    ComponentProps<'input'>,
    'type' | 'inputMode' | 'pattern' | 'maxLength'
> & {
    /** Number of digits in the code. */
    length: number;
};

/**
 * One-time passcode input: a single text field (not a box per digit), numeric
 * keypad, one-time-code autofill, left-to-right in any page direction. Typed
 * or pasted Bengali digits become 0-9 and other characters are dropped.
 * Use inside `<Field>`, which supplies `id`, `name` and the `aria-*` wiring.
 */
export function PasscodeInput({
    length,
    className,
    autoComplete = 'one-time-code',
    onInput,
    onPaste,
    ...props
}: PasscodeInputProps) {
    const handleInput = (event: InputEvent<HTMLInputElement>) => {
        const input = event.currentTarget;
        const digits = toAsciiDigits(input.value).slice(0, length);

        if (digits !== input.value) {
            input.value = digits;
        }

        onInput?.(event);
    };

    // A pasted "123 456" would be cut at `maxLength` before it could be
    // cleaned, so clean it first and insert only the digits.
    const handlePaste = (event: ClipboardEvent<HTMLInputElement>) => {
        onPaste?.(event);

        const text = event.clipboardData.getData('text');
        const digits = toAsciiDigits(text);

        if (event.defaultPrevented || digits === text) {
            return;
        }

        event.preventDefault();

        const input = event.currentTarget;
        const start = input.selectionStart ?? input.value.length;
        const end = input.selectionEnd ?? start;

        input.setRangeText(digits, start, end, 'end');
        input.value = input.value.slice(0, length);
    };

    return (
        <Input
            type="text"
            inputMode="numeric"
            pattern="[0-9]*"
            maxLength={length}
            dir="ltr"
            autoComplete={autoComplete}
            autoCapitalize="off"
            autoCorrect="off"
            spellCheck={false}
            className={cn(
                'h-control-lg text-base tracking-[0.3em] tabular-nums',
                className,
            )}
            onInput={handleInput}
            onPaste={handlePaste}
            {...props}
        />
    );
}
