import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/pagination';

/** Laravel paginator labels arrive HTML-entity encoded (&laquo; etc.). */
function decodeLabel(label: string): string {
    return label
        .replaceAll('&laquo;', '«')
        .replaceAll('&raquo;', '»')
        .replaceAll('&hellip;', '…');
}

export default function PaginationLinks<T>({
    paginated,
}: {
    paginated: Paginated<T>;
}) {
    if (paginated.total === 0) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-4">
            <p className="text-sm text-muted-foreground">
                Showing {paginated.from ?? 0}–{paginated.to ?? 0} of{' '}
                {paginated.total}
            </p>

            {paginated.last_page > 1 && (
                <nav
                    aria-label="Pagination"
                    className="flex flex-wrap items-center gap-2"
                >
                    {paginated.links.map((link, i) =>
                        link.url ? (
                            <Button
                                key={i}
                                variant={link.active ? 'default' : 'outline'}
                                size="sm"
                                asChild
                            >
                                <Link
                                    href={link.url}
                                    preserveScroll
                                    aria-current={
                                        link.active ? 'page' : undefined
                                    }
                                >
                                    {decodeLabel(link.label)}
                                </Link>
                            </Button>
                        ) : (
                            <Button
                                key={i}
                                variant="outline"
                                size="sm"
                                disabled
                                aria-disabled="true"
                            >
                                {decodeLabel(link.label)}
                            </Button>
                        ),
                    )}
                </nav>
            )}
        </div>
    );
}
