import { Link } from '@inertiajs/react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { tabMatchesPath, type AdminNavGroup } from '@/lib/admin-navigation';
import { cn } from '@/lib/utils';

/**
 * Reusable tab bar for a sidebar group (Step C revision). Mounted by
 * AppLayout for every admin page whose URL belongs to a group; each
 * tab keeps its own URL, and the tab matching the current URL (or a
 * child of it, e.g. a create/edit page) is highlighted.
 */
export default function TabLayout({
    group,
    children,
}: {
    group: AdminNavGroup;
    children: React.ReactNode;
}) {
    const { currentUrl } = useCurrentUrl();

    return (
        <div>
            <nav
                aria-label={group.title}
                className="flex gap-1 overflow-x-auto border-b bg-card px-4 pt-2 md:px-8"
            >
                {group.tabs.map((tab) => {
                    const active = tabMatchesPath(tab, currentUrl);

                    return (
                        <Link
                            key={tab.title}
                            href={tab.href}
                            aria-current={active ? 'page' : undefined}
                            className={cn(
                                'border-b-2 px-3 py-2.5 text-sm font-medium whitespace-nowrap transition-colors',
                                active
                                    ? 'border-primary text-foreground'
                                    : 'border-transparent text-muted-foreground hover:border-muted-foreground/40 hover:text-foreground',
                            )}
                        >
                            {tab.title}
                        </Link>
                    );
                })}
            </nav>
            {children}
        </div>
    );
}
