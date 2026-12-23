import type { ReactNode } from 'react';
import {
    BOLD_CLASS,
    CODE_CLASS,
    ITALIC_CLASS,
    languageDirection,
} from '@/components/rich-text/view/classes';

export type MarkViewProps = {
    /** A mark as sent: its attributes are checked here, not assumed. */
    mark: { type: string; attrs?: Record<string, unknown> };
    children: ReactNode;
};

const LANGUAGE_CODE = /^[a-z]{2,3}(-[a-z0-9]{1,8})*$/i;

/**
 * One mark around a piece of text (CRS-21). A mark this does not know adds
 * nothing and the text stays. The link mark is not handled here: `LinkView`
 * wraps the whole run of parts that share a link.
 */
export function MarkView({ mark, children }: MarkViewProps) {
    switch (mark.type) {
        case 'bold':
            return <strong className={BOLD_CLASS}>{children}</strong>;
        case 'italic':
            return <em className={ITALIC_CLASS}>{children}</em>;
        case 'code':
            return <code className={CODE_CLASS}>{children}</code>;
        case 'subscript':
            return <sub>{children}</sub>;
        case 'superscript':
            return <sup>{children}</sup>;
        case 'language': {
            // Declares the language so a screen reader pronounces it right
            // (A11Y-09), with the direction that language is written in.
            const code = mark.attrs?.code;

            if (typeof code !== 'string' || !LANGUAGE_CODE.test(code)) {
                return <>{children}</>;
            }

            return (
                <span lang={code} dir={languageDirection(code)}>
                    {children}
                </span>
            );
        }
        default:
            return <>{children}</>;
    }
}
