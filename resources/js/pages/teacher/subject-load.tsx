import { Head, Link, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import type {
    SemesterOption,
    SubjectLoadClass,
    TermStatus,
} from '@/types/subject-load';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

const statusLabels: Record<TermStatus, string> = {
    not_started: 'Not started',
    draft: 'Draft',
    submitted: 'Submitted',
    approved: 'Approved',
};

const statusVariants: Record<
    TermStatus,
    'outline' | 'secondary' | 'default'
> = {
    not_started: 'outline',
    draft: 'secondary',
    submitted: 'default',
    approved: 'default',
};

type PageProps = {
    semesters: SemesterOption[];
    selectedSemesterId: number | null;
    classes: SubjectLoadClass[];
    hasProfile: boolean;
};

export default function SubjectLoad({
    semesters,
    selectedSemesterId,
    classes,
    hasProfile,
}: PageProps) {
    return (
        <>
            <Head title="Subject load" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Subject load"
                    description="Your classes for the semester. Open a term to enter scores."
                />

                {!hasProfile ? (
                    <p className="text-sm text-muted-foreground">
                        Your login has no teacher profile yet. Ask the admin to
                        set it up.
                    </p>
                ) : semesters.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        You have no classes assigned yet.
                    </p>
                ) : (
                    <>
                        <div className="grid max-w-sm gap-2">
                            <Label htmlFor="semester">Semester</Label>
                            <select
                                id="semester"
                                value={selectedSemesterId ?? ''}
                                onChange={(event) =>
                                    router.get(
                                        '/teacher',
                                        { semester: event.target.value },
                                        { preserveScroll: true },
                                    )
                                }
                                className={selectClassName}
                            >
                                {semesters.map((semester) => (
                                    <option
                                        key={semester.id}
                                        value={semester.id}
                                    >
                                        {semester.label}
                                        {semester.is_current
                                            ? ' (current)'
                                            : ''}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            {classes.map((item) => (
                                <div
                                    key={item.id}
                                    className="space-y-4 rounded-lg border p-4"
                                >
                                    <div>
                                        <p className="font-medium">
                                            {item.subject_code}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {item.subject_title}
                                        </p>
                                    </div>

                                    <dl className="grid grid-cols-3 gap-2 rounded-md bg-muted/50 p-3 text-sm">
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Section
                                            </dt>
                                            <dd className="font-medium">
                                                {item.section}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Room
                                            </dt>
                                            <dd className="font-medium">
                                                {item.room ?? 'N/A'}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Students
                                            </dt>
                                            <dd className="font-medium">
                                                {item.student_count}
                                            </dd>
                                        </div>
                                    </dl>

                                    <Button variant="outline" size="sm" asChild>
                                        <Link href={item.summary_url}>Final grade summary</Link>
                                    </Button>
                                    <Button variant="outline" size="sm" asChild>
                                        <Link href={item.attendance_url}>Attendance</Link>
                                    </Button>

                                    {item.terms.length === 0 ? (
                                        <p className="text-sm text-muted-foreground">
                                            No grading terms are set up for
                                            this class yet. Ask the admin.
                                        </p>
                                    ) : (
                                        <ul className="space-y-2">
                                            {item.terms.map((term) => (
                                                <li
                                                    key={term.id}
                                                    className="flex items-center justify-between gap-2"
                                                >
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        asChild
                                                    >
                                                        <Link
                                                            href={`/teacher/classes/${item.id}/terms/${term.id}`}
                                                        >
                                                            {term.name}
                                                        </Link>
                                                    </Button>
                                                    <Badge
                                                        variant={
                                                            statusVariants[
                                                                term.status
                                                            ]
                                                        }
                                                    >
                                                        {
                                                            statusLabels[
                                                                term.status
                                                            ]
                                                        }
                                                    </Badge>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </div>
                            ))}
                        </div>
                    </>
                )}
            </div>
        </>
    );
}

SubjectLoad.layout = {
    breadcrumbs: [
        {
            title: 'Subject load',
            href: dashboard(),
        },
    ],
};
