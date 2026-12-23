import { landing as gradeScaleLanding } from '@/actions/App/Http/Controllers/Admin/GradeScaleController';
import { current as gradingRulesLanding } from '@/actions/App/Http/Controllers/Admin/GradingSchemeController';
import { landing as interventionsLanding } from '@/actions/App/Http/Controllers/Admin/InterventionController';
import { landing as statusColorsLanding } from '@/actions/App/Http/Controllers/Admin/StatusRuleController';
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

/**
 * The admin sidebar groups (Step C revision): five entries, each with
 * its own tabs. Every tab keeps the URL it always had; this file is
 * the single source of truth shared by the sidebar and TabLayout.
 * The Scheme tab lands on the grading-rules redirect (which opens
 * the default scheme), so it additionally matches the schemes index
 * path itself.
 */
export type AdminTab = {
    title: string;
    href: string;
    activeHrefs?: string[];
};

export type AdminNavGroup = {
    title: string;
    href: string;
    tabs: AdminTab[];
};

export const adminNavGroups: AdminNavGroup[] = [
    {
        title: 'People',
        href: studentsIndex().url,
        tabs: [
            { title: 'Students', href: studentsIndex().url },
            { title: 'Teachers', href: teachersIndex().url },
            { title: 'Guardians', href: guardiansIndex().url },
        ],
    },
    {
        title: 'School Setup',
        href: schoolYearsIndex().url,
        tabs: [
            { title: 'School Years', href: schoolYearsIndex().url },
            { title: 'Semesters', href: semestersIndex().url },
            { title: 'Subjects', href: subjectsIndex().url },
            { title: 'Sections', href: sectionsIndex().url },
        ],
    },
    {
        title: 'Classes',
        href: classOfferingsIndex().url,
        tabs: [
            { title: 'Class Offerings', href: classOfferingsIndex().url },
            { title: 'Enrollments', href: enrollmentsIndex().url },
            { title: 'Term Approvals', href: '/admin/class-periods' },
        ],
    },
    {
        title: 'Grading Rules',
        href: gradingRulesLanding().url,
        tabs: [
            {
                title: 'Scheme',
                href: gradingRulesLanding().url,
                activeHrefs: [gradingSchemesIndex().url],
            },
            { title: 'Periods', href: gradingPeriodsIndex().url },
            { title: 'Components', href: gradeComponentsIndex().url },
            { title: 'Weight Profiles', href: weightProfilesIndex().url },
            {
                title: 'Grade Scale',
                href: gradeScaleLanding().url,
                activeHrefs: [gradeScaleLanding().url],
            },
            {
                title: 'Status Colors',
                href: statusColorsLanding().url,
                activeHrefs: [statusColorsLanding().url],
            },
            {
                title: 'Interventions',
                href: interventionsLanding().url,
                activeHrefs: [interventionsLanding().url],
            },
        ],
    },
    {
        title: 'Notifications',
        href: '/admin/message-templates',
        tabs: [
            { title: 'Templates', href: '/admin/message-templates' },
            { title: 'Delivery Log', href: '/admin/notification-deliveries' },
        ],
    },
    {
        title: 'Audit Log',
        href: '/admin/audit-log',
        tabs: [{ title: 'Activity', href: '/admin/audit-log' }],
    },
];

function pathMatches(path: string, href: string): boolean {
    return path === href || path.startsWith(`${href}/`);
}

/** Whether `path` belongs to a tab (its own URL or a declared alias). */
export function tabMatchesPath(tab: AdminTab, path: string): boolean {
    const hrefs = [tab.href, ...(tab.activeHrefs ?? [])];

    return hrefs.some((href) => pathMatches(path, href));
}

/** The nav group a URL belongs to, or null outside the admin groups. */
export function adminGroupForPath(path: string): AdminNavGroup | null {
    for (const group of adminNavGroups) {
        if (group.tabs.some((tab) => tabMatchesPath(tab, path))) {
            return group;
        }
    }

    return null;
}

/** Whether any tab of the group matches `path` (sidebar highlighting). */
export function isPathInGroup(path: string, group: AdminNavGroup): boolean {
    return group.tabs.some((tab) => tabMatchesPath(tab, path));
}
