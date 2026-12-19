import TabLayout from '@/components/tab-layout';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { adminGroupForPath } from '@/lib/admin-navigation';
import AppLayoutTemplate from '@/layouts/app/app-sidebar-layout';
import type { BreadcrumbItem } from '@/types';

export default function AppLayout({
    breadcrumbs = [],
    children,
}: {
    breadcrumbs?: BreadcrumbItem[];
    children: React.ReactNode;
}) {
    const { currentUrl } = useCurrentUrl();
    const group = adminGroupForPath(currentUrl);

    return (
        <AppLayoutTemplate breadcrumbs={breadcrumbs}>
            {group ? <TabLayout group={group}>{children}</TabLayout> : children}
        </AppLayoutTemplate>
    );
}
