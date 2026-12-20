import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type {
    WorksheetColumn,
    WorksheetComponent,
    WorksheetHeader,
    WorksheetStudent,
} from '@/types/worksheet';

type PageProps = {
    header: WorksheetHeader;
    blocked: string | null;
    period?: { status: string; editable: boolean };
    storeColumnUrl?: string;
    components?: WorksheetComponent[];
    students?: WorksheetStudent[];
};

function ColumnRow({ column, editable }: { column: WorksheetColumn; editable: boolean }) {
    const [title, setTitle] = useState(column.title);
    const [givenOn, setGivenOn] = useState(column.given_on ?? '');
    const [max, setMax] = useState(column.max_score ?? '');

    const save = () =>
        router.patch(
            column.url,
            { title, given_on: givenOn || null, max_score: max === '' ? null : max },
            { preserveScroll: true },
        );

    const remove = () => {
        if (
            column.has_scores &&
            !window.confirm('This column has scores. Remove it together with its scores?')
        ) {
            return;
        }
        router.delete(column.url, {
            data: column.has_scores ? { confirm: true } : {},
            preserveScroll: true,
        });
    };

    return (
        <div className="flex flex-wrap items-center gap-2">
            <Input className="w-40" value={title} disabled={!editable} onChange={(e) => setTitle(e.target.value)} aria-label="Title" />
            <Input className="w-40" type="date" value={givenOn} disabled={!editable} onChange={(e) => setGivenOn(e.target.value)} aria-label="Date" />
            <Input className="w-28" type="number" step="0.01" min="0" placeholder="Max" value={max} disabled={!editable} onChange={(e) => setMax(e.target.value)} aria-label="Maximum points" />
            <Button size="sm" variant="outline" disabled={!editable} onClick={save}>Save</Button>
            <Button size="sm" variant="outline" disabled={!editable} onClick={remove}>Remove</Button>
        </div>
    );
}

export default function Worksheet({ header, blocked, period, storeColumnUrl, components = [], students = [] }: PageProps) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const messages = Object.values(errors ?? {});

    return (
        <>
            <Head title={`${header.subject} · ${header.term}`} />
            <div className="space-y-6 p-4">
                <Heading
                    title={`${header.subject} · ${header.term}`}
                    description={`${header.section} · ${header.room ?? 'No room'} · ${header.semester}${header.profile ? ` · ${header.profile}` : ''}`}
                />

                {blocked ? (
                    <p className="text-sm text-muted-foreground">{blocked}</p>
                ) : (
                    <>
                        <Badge variant="secondary">{period?.status.replace('_', ' ')}</Badge>

                        {messages.length > 0 && (
                            <ul className="text-sm text-red-600">
                                {messages.map((message) => (
                                    <li key={message}>{message}</li>
                                ))}
                            </ul>
                        )}

                        {components.map((component) => (
                            <section key={component.id} className="space-y-3 rounded-lg border p-4">
                                <h2 className="font-medium">
                                    {component.name} ({component.weight}%)
                                </h2>
                                {component.columns.map((column) => (
                                    <ColumnRow key={column.id} column={column} editable={Boolean(period?.editable)} />
                                ))}
                                <Button
                                    size="sm"
                                    variant="outline"
                                    disabled={!period?.editable}
                                    onClick={() =>
                                        router.post(storeColumnUrl ?? '', { grade_component_id: component.id }, { preserveScroll: true })
                                    }
                                >
                                    Add column
                                </Button>
                            </section>
                        ))}

                        <section className="space-y-2">
                            <h2 className="font-medium">Students ({students.length})</h2>
                            <ul className="text-sm">
                                {students.map((student) => (
                                    <li key={student.enrollment_id}>
                                        {student.student_no} · {student.name}
                                    </li>
                                ))}
                            </ul>
                        </section>
                    </>
                )}
            </div>
        </>
    );
}

Worksheet.layout = {
    breadcrumbs: [{ title: 'Worksheet', href: '#' }],
};