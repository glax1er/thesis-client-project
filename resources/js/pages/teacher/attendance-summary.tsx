import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import type { AttendanceMonthRow } from '@/types/attendance';

type Props = { header: { subject: string; section: string; semester: string }; month: string; students: AttendanceMonthRow[]; attendanceUrl: string };
export default function AttendanceSummaryPage({ header, month, students, attendanceUrl }: Props) {
    return <><Head title="Attendance summary" /><div className="space-y-5 p-4"><Heading title="Monthly attendance" description={`${header.subject} · ${header.section} · ${header.semester}`} />
        <form method="get" className="flex items-end gap-3"><label className="grid gap-1 text-sm font-medium" htmlFor="month">Month<input id="month" name="month" type="month" value={month} onChange={(event) => event.currentTarget.form?.requestSubmit()} className="h-9 rounded-md border border-input bg-background px-3" /></label><a className="text-sm underline" href={attendanceUrl}>Record attendance</a></form>
        <div className="overflow-x-auto rounded-lg border"><table className="w-full min-w-[760px] text-left text-sm"><thead className="bg-muted/50"><tr>{['Student', 'Present', 'Absent', 'Late', 'Excused', 'Counted days', 'Attendance rate'].map((heading) => <th className="px-3 py-2" key={heading}>{heading}</th>)}</tr></thead><tbody>{students.map((student) => <tr key={student.enrollment_id} className="border-t"><th className="px-3 py-2">{student.student_no} · {student.name}</th><td className="px-3 py-2">{student.present}</td><td className="px-3 py-2">{student.absent}</td><td className="px-3 py-2">{student.late}</td><td className="px-3 py-2">{student.excused}</td><td className="px-3 py-2">{student.counted_days}</td><td className="px-3 py-2">{student.rate === null ? 'No counted days' : `${student.rate}%`}</td></tr>)}</tbody></table></div>
    </div></>;
}
