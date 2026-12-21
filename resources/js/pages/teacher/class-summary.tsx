import { Head } from '@inertiajs/react';
import '../../../css/teacher-class-summary.css';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type ClassSummaryProps = {
    header: { subject: string; section: string; semester: string };
    terms: { id: number; name: string }[];
    students: {
        enrollment_id: number;
        student_no: string;
        name: string;
        term_grades: (string | null)[];
        final_grade: number | null;
        is_provisional: boolean;
    }[];
};

export default function ClassSummary({ header, terms, students }: ClassSummaryProps) {
    return <>
        <Head title={`${header.subject} · Final grade summary`} />
        <div className="space-y-6 p-4">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <Heading title={`${header.subject} · Final grade summary`} description={`${header.section} · ${header.semester}`} />
                <Button className="teacher-class-summary-print-hide" variant="outline" onClick={() => window.print()}>Print</Button>
            </div>
            <p className="text-sm text-muted-foreground">Final grades average the posted term grades and round to the nearest whole number. A provisional average uses the terms posted so far.</p>
            <div className="overflow-x-auto rounded-lg border">
                <table className="teacher-class-summary-table w-full text-left text-sm">
                    <thead className="bg-muted/50"><tr><th className="px-3 py-2">Student</th>{terms.map((term) => <th key={term.id} className="px-3 py-2">{term.name}</th>)}<th className="px-3 py-2">Final grade</th><th className="px-3 py-2">Status</th></tr></thead>
                    <tbody>{students.map((student) => <tr key={student.enrollment_id} className="border-t"><td className="px-3 py-2">{student.student_no} · {student.name}</td>{terms.map((term, index) => <td key={term.id} className="px-3 py-2">{student.term_grades[index] ?? '—'}</td>)}<td className="px-3 py-2">{student.final_grade ?? '—'}</td><td className="px-3 py-2">{student.is_provisional ? <Badge variant="secondary">Provisional</Badge> : <Badge variant="outline">Final</Badge>}</td></tr>)}</tbody>
                </table>
            </div>
        </div>
    </>;
}

ClassSummary.layout = { breadcrumbs: [{ title: 'Final grade summary', href: '#' }] };
