import { Link, usePage } from '@inertiajs/react';
import {
    Bell,
    BookOpen,
    Building2,
    ClipboardList,
    FolderGit2,
    LayoutGrid,
    MessageSquare,
    Presentation,
    Scale,
    Users,
    type LucideIcon,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { adminNavGroups, isPathInGroup } from '@/lib/admin-navigation';
import { dashboard } from '@/routes';
import type { Auth, NavItem } from '@/types';

// One sidebar entry per admin nav group (Step C revision); the tabs
// themselves live in lib/admin-navigation.ts.
const groupIcons: Record<string, LucideIcon> = {
    People: Users,
    'School Setup': Building2,
    Classes: Presentation,
    'Grading Rules': Scale,
    Notifications: MessageSquare,
    'Audit Log': ClipboardList,
};

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    const { auth, unread_notifications } = usePage<{ auth: Auth }>().props;
    const { currentUrl } = useCurrentUrl();

    const navItems: NavItem[] =
        auth.user.role === 'admin'
            ? [
                  ...mainNavItems,
                  ...adminNavGroups.map((group): NavItem => ({
                      title: group.title,
                      href: group.href,
                      icon: groupIcons[group.title] ?? null,
                      // Highlighted for any tab of the group.
                      isActive: isPathInGroup(currentUrl, group),
                  })),
              ]
            : [...mainNavItems];

    navItems.push({
        // ASSUMPTION: admins see "My Notifications", because their menu also has a "Notifications" management group.
        title:
            auth.user.role === 'admin' ? 'My Notifications' : 'Notifications',
        href: '/notifications',
        icon: Bell,
        unread: unread_notifications,
    });

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={navItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
