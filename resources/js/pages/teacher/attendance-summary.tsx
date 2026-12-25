import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { AttendanceMonthRow } from '@/types/attendance';

type Props = {
    header: { subject: string; section: string; semester: string };
    month: string;
    students: AttendanceMonthRow[];
    attendanceUrl: string;
};
export default function AttendanceSummaryPage({
    header,
    month,
    students,
    attendanceUrl,
}: Props) {
    return (
        <>
            <Head title="Attendance summary" />
            <div className="page">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Monthly attendance"
                        description={`${header.subject} · ${header.section} · ${header.semester}`}
                    />
                    <Button asChild>
                        <a href={attendanceUrl}>Record attendance</a>
                    </Button>
                </div>
                <form method="get">
                    <label
                        className="grid gap-2 text-sm font-medium"
                        htmlFor="month"
                    >
                        Month
                        <Input
                            id="month"
                            name="month"
                            type="month"
                            value={month}
                            onChange={(event) =>
                                event.currentTarget.form?.requestSubmit()
                            }
                            className="w-48"
                        />
                    </label>
                </form>
                {students.length === 0 ? (
                    <p className="empty-state">
                        No students to summarize in this class.
                    </p>
                ) : (
                    <div className="table-wrap">
                        <table className="data-table min-w-[760px]">
                            <thead>
                                <tr>
                                    {[
                                        'Student',
                                        'Present',
                                        'Absent',
                                        'Late',
                                        'Excused',
                                        'Counted days',
                                        'Attendance rate',
                                    ].map((heading) => (
                                        <th key={heading}>{heading}</th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {students.map((student) => (
                                    <tr key={student.enrollment_id}>
                                        <th>
                                            {student.student_no} ·{' '}
                                            {student.name}
                                        </th>
                                        <td>{student.present}</td>
                                        <td>{student.absent}</td>
                                        <td>{student.late}</td>
                                        <td>{student.excused}</td>
                                        <td>{student.counted_days}</td>
                                        <td>
                                            {student.rate === null
                                                ? 'No counted days'
                                                : `${student.rate}%`}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}

AttendanceSummaryPage.layout = {
    breadcrumbs: [{ title: 'Attendance summary', href: '#' }],
};
