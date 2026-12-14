import { Link, usePage } from '@inertiajs/react';
import {
    Book,
    BookOpen,
    Briefcase,
    CalendarClock,
    CalendarDays,
    CalendarRange,
    FolderGit2,
    GraduationCap,
    Layers,
    LayoutGrid,
    ListChecks,
    Percent,
    Presentation,
    Scale,
    Shapes,
    Users,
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
import { dashboard } from '@/routes';
import { index as classOfferingsIndex } from '@/routes/admin/class-offerings';
import { index as enrollmentsIndex } from '@/routes/admin/enrollments';
import { index as gradeComponentsIndex } from '@/routes/admin/grade-components';
import { index as gradingPeriodsIndex } from '@/routes/admin/grading-periods';
import { index as gradingSchemesIndex } from '@/routes/admin/grading-schemes';
import { index as guardiansIndex } from '@/routes/admin/guardians';
import { index as schoolYearsIndex } from '@/routes/admin/school-years';
import { index as sectionsIndex } from '@/routes/admin/sections';
import { index as semestersIndex } from '@/routes/admin/semesters';
import { index as studentsIndex } from '@/routes/admin/students';
import { index as subjectsIndex } from '@/routes/admin/subjects';
import { index as teachersIndex } from '@/routes/admin/teachers';
import { index as weightProfilesIndex } from '@/routes/admin/weight-profiles';
import type { Auth, NavItem } from '@/types';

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
    const { auth } = usePage<{ auth: Auth }>().props;

    const navItems: NavItem[] =
        auth.user.role === 'admin'
            ? [
                  ...mainNavItems,
                  {
                      title: 'Students',
                      href: studentsIndex(),
                      icon: GraduationCap,
                  },
                  {
                      title: 'Teachers',
                      href: teachersIndex(),
                      icon: Briefcase,
                  },
                  {
                      title: 'Guardians',
                      href: guardiansIndex(),
                      icon: Users,
                  },
                  {
                      title: 'School Years',
                      href: schoolYearsIndex(),
                      icon: CalendarRange,
                  },
                  {
                      title: 'Semesters',
                      href: semestersIndex(),
                      icon: CalendarDays,
                  },
                  {
                      title: 'Sections',
                      href: sectionsIndex(),
                      icon: Layers,
                  },
                  {
                      title: 'Subjects',
                      href: subjectsIndex(),
                      icon: Book,
                  },
                  {
                      title: 'Class Offerings',
                      href: classOfferingsIndex(),
                      icon: Presentation,
                  },
                  {
                      title: 'Enrollments',
                      href: enrollmentsIndex(),
                      icon: ListChecks,
                  },
                  {
                      title: 'Grading Schemes',
                      href: gradingSchemesIndex(),
                      icon: Scale,
                  },
                  {
                      title: 'Grading Periods',
                      href: gradingPeriodsIndex(),
                      icon: CalendarClock,
                  },
                  {
                      title: 'Grade Components',
                      href: gradeComponentsIndex(),
                      icon: Shapes,
                  },
                  {
                      title: 'Weight Profiles',
                      href: weightProfilesIndex(),
                      icon: Percent,
                  },
              ]
            : mainNavItems;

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
