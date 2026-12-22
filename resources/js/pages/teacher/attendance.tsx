import { useEffect, useMemo, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import type { AttendanceStatus, AttendanceStudent } from '@/types/attendance';

type Props = { header: { subject: string; section: string; semester: string }; date: string; maxDate: string; students: AttendanceStudent[]; saveUrl: string; summaryUrl: string; backUrl: string; errors: Record<string, string> };
const statuses: { value: AttendanceStatus; label: string }[] = [{ value: 'present', label: 'Present' }, { value: 'absent', label: 'Absent' }, { value: 'late', label: 'Late' }, { value: 'excused', label: 'Excused' }];

export default function AttendancePage({ header, date, maxDate, students, saveUrl, summaryUrl, backUrl, errors }: Props) {
    const initial = useMemo(() => Object.fromEntries(students.map((student) => [student.enrollment_id, student.status])), [students]);
    const [marks, setMarks] = useState<Record<number, AttendanceStatus | null>>(initial);
    const changed = students.filter((student) => marks[student.enrollment_id] !== student.status);
    useEffect(() => {
        const warn = (event: BeforeUnloadEvent) => { if (changed.length) { event.preventDefault(); event.returnValue = ''; } };
        window.addEventListener('beforeunload', warn);
        return () => window.removeEventListener('beforeunload', warn);
    }, [changed.length]);
    const selectDate = (value: string) => { if (value && value <= maxDate) window.location.href = `${window.location.pathname}?date=${encodeURIComponent(value)}`; };
    const save = () => router.post(saveUrl, { date, rows: changed.map((student) => ({ enrollment_id: student.enrollment_id, status: marks[student.enrollment_id] })) }, { preserveScroll: true, onSuccess: () => setMarks(Object.fromEntries(students.map((student) => [student.enrollment_id, marks[student.enrollment_id]]))) });

    return <><Head title="Attendance" /><div className="space-y-5 p-4">
        <Heading title="Attendance" description={`${header.subject} · ${header.section} · ${header.semester}`} />
        <div className="flex flex-wrap items-end gap-3">
            <label className="grid gap-1 text-sm font-medium" htmlFor="date">Date<input id="date" type="date" value={date} max={maxDate} onChange={(event) => selectDate(event.target.value)} className="h-9 rounded-md border border-input bg-background px-3" /></label>
            <Button type="button" variant="outline" onClick={() => setMarks(Object.fromEntries(students.map((student) => [student.enrollment_id, 'present'])))}>Mark all present</Button>
            <Button asChild variant="outline"><a href={summaryUrl}>Monthly summary</a></Button>
            <Button asChild variant="ghost"><a href={backUrl}>Subject load</a></Button>
        </div>
        <div className="overflow-x-auto rounded-lg border"><table className="w-full min-w-[680px] text-left text-sm"><thead className="bg-muted/50"><tr><th className="px-3 py-2">Student</th><th className="px-3 py-2">Status</th><th className="px-3 py-2">Remarks</th></tr></thead><tbody>
            {students.map((student, index) => <tr key={student.enrollment_id} className="border-t"><th className="px-3 py-2 font-medium">{student.student_no} · {student.name}</th><td className="px-3 py-2"><select aria-label={`Attendance status for ${student.name}`} value={marks[student.enrollment_id] ?? ''} onChange={(event) => setMarks({ ...marks, [student.enrollment_id]: (event.target.value || null) as AttendanceStatus | null })} className="h-9 rounded-md border border-input bg-background px-3"><option value="">Unmarked</option>{statuses.map((status) => <option key={status.value} value={status.value}>{status.label}</option>)}</select>{errors[`rows.${student.enrollment_id}.status`] && <p className="mt-1 text-sm text-destructive">{errors[`rows.${student.enrollment_id}.status`]}</p>}{errors[`rows.${student.enrollment_id}.enrollment_id`] && <p className="mt-1 text-sm text-destructive">{errors[`rows.${student.enrollment_id}.enrollment_id`]}</p>}</td><td className="px-3 py-2 text-muted-foreground">Optional</td></tr>)}
        </tbody></table></div>
        {students.length === 0 && <p className="text-sm text-muted-foreground">No active enrolled students in this class.</p>}
        <Button type="button" disabled={changed.length === 0} onClick={save}>Save attendance</Button>
    </div></>;
}
