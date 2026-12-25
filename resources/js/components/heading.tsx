export default function Heading({
    title,
    description,
    variant = 'default',
}: {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
}) {
    return (
        <header className={variant === 'small' ? '' : 'space-y-1'}>
            <h2
                className={
                    variant === 'small'
                        ? 'mb-0.5 text-base font-semibold'
                        : 'text-2xl font-semibold tracking-tight text-balance'
                }
            >
                {title}
            </h2>
            {description && (
                <p className="max-w-[70ch] text-sm text-muted-foreground">
                    {description}
                </p>
            )}
        </header>
    );
}
