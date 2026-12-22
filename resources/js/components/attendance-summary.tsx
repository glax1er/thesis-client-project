import { useId } from 'react';
import type { AttendanceSummary } from '@/types/attendance';

export function AttendanceSummaryTable({ rows }: { rows: AttendanceSummary[] }) {
    return rows.length === 0 ? (
        <p className="rounded-lg border border-dashed p-5 text-sm text-muted-foreground">No subjects are available for this month.</p>
    ) : (
        <div className="overflow-x-auto rounded-lg border">
            <table className="w-full min-w-[680px] text-left text-sm">
                <thead className="bg-muted/50">
                    <tr>{['Subject', 'Present', 'Absent', 'Late', 'Excused', 'Counted days', 'Attendance rate'].map((heading) => <th className="px-3 py-2 font-medium" key={heading}>{heading}</th>)}</tr>
                </thead>
                <tbody>
                    {rows.map((row) => <tr className="border-t" key={row.class_offering_id}>
                        <th className="px-3 py-2 font-medium">{row.subject} <span className="text-muted-foreground">· {row.section}</span></th>
                        <td className="px-3 py-2">{row.present}</td><td className="px-3 py-2">{row.absent}</td><td className="px-3 py-2">{row.late}</td><td className="px-3 py-2">{row.excused}</td><td className="px-3 py-2">{row.counted_days}</td>
                        <td className="px-3 py-2">{row.rate === null ? 'No counted days' : `${row.rate}%`}</td>
                    </tr>)}
                </tbody>
            </table>
        </div>
    );
}

export function AttendanceMonthSelector({ month, action }: { month: string; action: string }) {
    const id = useId();

    return <form method="get" action={action} className="flex flex-wrap items-end gap-3">
        <label className="grid gap-1 text-sm font-medium" htmlFor={id}>Month
            <input id={id} name="month" type="month" value={month} onChange={(event) => event.currentTarget.form?.requestSubmit()} className="h-9 rounded-md border border-input bg-background px-3" />
        </label>
        <noscript><button className="h-9 rounded-md border px-3 text-sm">Show month</button></noscript>
    </form>;
}
