type HeadingProps = {
    /** Already translated (or organization content such as a team name). */
    title: string;
    description?: string;
    variant?: 'default' | 'small';
};

/** Section heading (`<h2>`) with an optional description. */
export function Heading({
    title,
    description,
    variant = 'default',
}: HeadingProps) {
    return (
        <header className={variant === 'small' ? '' : 'mb-5 space-y-0.5'}>
            <h2
                className={
                    variant === 'small'
                        ? 'mb-0.5 text-base font-semibold'
                        : 'text-xl font-semibold tracking-tight'
                }
            >
                {title}
            </h2>
            {description && (
                <p className="text-sm text-muted-foreground">{description}</p>
            )}
        </header>
    );
}
