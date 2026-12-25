import { Head, Link, router } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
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

const statusLabels: Record<TermStatus, string> = {
    not_started: 'Not started',
    draft: 'Draft',
    submitted: 'Submitted',
    approved: 'Approved',
};

// Waiting terms are outlined, finished ones are filled. The label carries the meaning.
const statusClasses: Record<TermStatus, string> = {
    not_started: 'border-dashed text-muted-foreground',
    draft: '',
    submitted: 'border-primary/40 text-foreground',
    approved: 'border-transparent bg-accent text-accent-foreground',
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

            <div className="page">
                <Heading
                    title="Subject load"
                    description="Your classes for the semester. Open a term to enter scores."
                />

                {!hasProfile ? (
                    <p className="empty-state">
                        Your login has no teacher profile yet. Ask the admin to
                        set it up.
                    </p>
                ) : semesters.length === 0 ? (
                    <p className="empty-state">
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
                                className="form-select"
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

                        <div className="grid items-start gap-4 lg:grid-cols-2">
                            {classes.map((item) => (
                                <section
                                    key={item.id}
                                    className="space-y-4 rounded-xl border bg-card p-5"
                                >
                                    <div>
                                        <h2 className="text-base font-semibold">
                                            {item.subject_title}
                                        </h2>
                                        <p className="text-sm text-muted-foreground">
                                            {item.subject_code} · Section{' '}
                                            {item.section} · Room{' '}
                                            {item.room ?? 'N/A'} ·{' '}
                                            {item.student_count} students
                                        </p>
                                    </div>

                                    {item.terms.length === 0 ? (
                                        <p className="text-sm text-muted-foreground">
                                            No grading terms are set up for this
                                            class yet. Ask the admin.
                                        </p>
                                    ) : (
                                        <ul className="divide-y rounded-lg border">
                                            {item.terms.map((term) => (
                                                <li key={term.id}>
                                                    <Link
                                                        href={`/teacher/classes/${item.id}/terms/${term.id}`}
                                                        className="flex items-center gap-3 px-4 py-3 text-sm font-medium outline-none hover:bg-muted/50 focus-visible:ring-[3px] focus-visible:ring-ring/40"
                                                    >
                                                        {term.name}
                                                        <Badge
                                                            variant="outline"
                                                            className={`ml-auto ${statusClasses[term.status]}`}
                                                        >
                                                            {
                                                                statusLabels[
                                                                    term.status
                                                                ]
                                                            }
                                                        </Badge>
                                                        <ChevronRight
                                                            aria-hidden
                                                            className="size-4 text-muted-foreground"
                                                        />
                                                    </Link>
                                                </li>
                                            ))}
                                        </ul>
                                    )}

                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            asChild
                                        >
                                            <Link href={item.attendance_url}>
                                                Attendance
                                            </Link>
                                        </Button>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            asChild
                                        >
                                            <Link href={item.summary_url}>
                                                Final grade summary
                                            </Link>
                                        </Button>
                                    </div>
                                </section>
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
