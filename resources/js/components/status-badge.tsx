import { cn } from '@/lib/utils';

/** Record status, always written out so it never depends on color. */
export default function StatusBadge({ active }: { active: boolean }) {
    return (
        <span
            className={cn(
                'inline-flex w-fit items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap',
                active
                    ? 'border-transparent bg-accent text-accent-foreground'
                    : 'border-dashed text-muted-foreground',
            )}
        >
            {active ? 'Active' : 'Inactive'}
        </span>
    );
}
