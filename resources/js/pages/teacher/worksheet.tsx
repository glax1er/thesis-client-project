import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type {
    WorksheetColumn,
    WorksheetComponent,
    WorksheetHeader,
    WorksheetInterventionData,
    WorksheetResult,
    WorksheetScore,
    WorksheetStudent,
} from '@/types/worksheet';

type Cell = WorksheetScore;
type PageProps = {
    header: WorksheetHeader;
    blocked: string | null;
    period?: { status: string; editable: boolean };
    storeColumnUrl?: string;
    saveScoresUrl?: string;
    postUrl?: string;
    interventionSaveUrl?: string;
    interventionsEditable?: boolean;
    components?: WorksheetComponent[];
    students?: WorksheetStudent[];
    scores?: Record<string, Cell>;
    results?: WorksheetResult[];
    interventions?: Record<number, WorksheetInterventionData>;
};

function cellKey(enrollmentId: number, itemId: number) {
    return `${enrollmentId}-${itemId}`;
}

function ColumnRow({ column, editable }: { column: WorksheetColumn; editable: boolean }) {
    const [title, setTitle] = useState(column.title);
    const [givenOn, setGivenOn] = useState(column.given_on ?? '');
    const [max, setMax] = useState(column.max_score ?? '');
    const save = () => router.patch(column.url, { title, given_on: givenOn || null, max_score: max === '' ? null : max }, { preserveScroll: true });
    const remove = () => {
        if (column.has_scores && !window.confirm('This column has scores. Remove it together with its scores?')) return;
        router.delete(column.url, { data: column.has_scores ? { confirm: true } : {}, preserveScroll: true });
    };
    return <div className="flex flex-wrap items-center gap-2">
        <Input className="w-40" value={title} disabled={!editable} onChange={(e) => setTitle(e.target.value)} aria-label="Title" />
        <Input className="w-40" type="date" value={givenOn} disabled={!editable} onChange={(e) => setGivenOn(e.target.value)} aria-label="Date" />
        <Input className="w-28" type="number" step="0.01" min="0" placeholder="Max" value={max} disabled={!editable} onChange={(e) => setMax(e.target.value)} aria-label="Maximum points" />
        <Button size="sm" variant="outline" disabled={!editable} onClick={save}>Save</Button>
        <Button size="sm" variant="outline" disabled={!editable} onClick={remove}>Remove</Button>
    </div>;
}

function InterventionCell({ data, saveUrl, editable }: { data?: WorksheetInterventionData; saveUrl: string; editable: boolean }) {
    const [selected, setSelected] = useState(data?.selected ?? []);
    useEffect(() => setSelected(data?.selected ?? []), [data]);
    if (!data) return <span className="text-muted-foreground">Enter a score first</span>;

    const options = [...data.suggestions, ...selected.filter((item) => !data.suggestions.some((option) => option.id === item.intervention_type_id)).map((item) => ({ id: item.intervention_type_id, name: item.name }))];
    const changed = JSON.stringify(selected.map(({ intervention_type_id, remarks }) => ({ intervention_type_id, remarks })) .sort((a, b) => a.intervention_type_id - b.intervention_type_id)) !== JSON.stringify(data.selected.map(({ intervention_type_id, remarks }) => ({ intervention_type_id, remarks })).sort((a, b) => a.intervention_type_id - b.intervention_type_id));
    const toggle = (id: number, name: string, checked: boolean) => setSelected((current) => checked
        ? [...current, { intervention_type_id: id, name, remarks: null }]
        : current.filter((item) => item.intervention_type_id !== id));

    return <div className="min-w-56 space-y-2">
        {options.length === 0 && <p className="text-xs text-muted-foreground">No suggested actions for this status.</p>}
        {options.map((option) => {
            const selection = selected.find((item) => item.intervention_type_id === option.id);
            return <div key={option.id} className="space-y-1">
                <label className="flex items-center gap-2 text-xs"><input type="checkbox" checked={Boolean(selection)} disabled={!editable} onChange={(event) => toggle(option.id, option.name, event.target.checked)} />{option.name}</label>
                {selection && <Input className="h-8" value={selection.remarks ?? ''} disabled={!editable} aria-label={`${option.name} remarks`} placeholder="Remarks" onChange={(event) => setSelected((current) => current.map((item) => item.intervention_type_id === option.id ? { ...item, remarks: event.target.value || null } : item))} />}
            </div>;
        })}
        <Button type="button" size="sm" variant="outline" disabled={!editable || !changed} onClick={() => router.post(saveUrl, {
            period_grade_id: data.period_grade_id,
            items: selected.map(({ intervention_type_id, remarks }) => ({ intervention_type_id, remarks })),
        }, { preserveScroll: true })}>Save actions</Button>
    </div>;
}

export default function Worksheet({ header, blocked, period, storeColumnUrl, saveScoresUrl, postUrl, interventionSaveUrl = '', interventionsEditable = false, components = [], students = [], scores = {}, results = [], interventions = {} }: PageProps) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [values, setValues] = useState<Record<string, Cell>>(scores);
    const [serverErrors, setServerErrors] = useState<Record<string, string>>({});
    const editable = Boolean(period?.editable);
    const resultByStudent = useMemo(() => new Map(results.map((result) => [result.enrollment_id, result])), [results]);
    const columns = useMemo(() => components.flatMap((component) => component.columns.map((column) => ({ component, column }))), [components]);
    const dirty = useMemo(() => columns.flatMap(({ column }) => students.flatMap((student) => {
        const key = cellKey(student.enrollment_id, column.id);
        const value = values[key] ?? { raw_score: null, is_missing: false };
        const original = scores[key] ?? { raw_score: null, is_missing: false };
        return value.raw_score !== original.raw_score || value.is_missing !== original.is_missing
            ? [{ assessment_item_id: column.id, enrollment_id: student.enrollment_id, raw_score: value.is_missing ? null : value.raw_score, is_missing: value.is_missing }]
            : [];
    })), [columns, students, values, scores]);

    useEffect(() => {
        const warn = (event: BeforeUnloadEvent) => { if (dirty.length) { event.preventDefault(); event.returnValue = ''; } };
        window.addEventListener('beforeunload', warn);
        return () => window.removeEventListener('beforeunload', warn);
    }, [dirty.length]);

    const setCell = (key: string, update: Partial<Cell>) => {
        setServerErrors((current) => { const next = { ...current }; delete next[key]; return next; });
        setValues((current) => ({ ...current, [key]: { ...(current[key] ?? { raw_score: null, is_missing: false }), ...update } }));
    };
    const save = () => {
        setServerErrors({});
        router.post(saveScoresUrl ?? '', { cells: dirty }, {
            preserveScroll: true,
            onSuccess: () => { setValues((current) => ({ ...current })); },
            onError: (validationErrors) => {
                const mapped: Record<string, string> = {};
                Object.entries(validationErrors).forEach(([path, message]) => {
                    const match = path.match(/^cells\.(\d+)\.(?:raw_score|is_missing)$/);
                    const index = match ? Number(match[1]) : -1;
                    if (index >= 0 && dirty[index]) mapped[cellKey(dirty[index].enrollment_id, dirty[index].assessment_item_id)] = message;
                });
                setServerErrors(mapped);
            },
        });
    };
    const moveToNextStudent = (event: React.KeyboardEvent<HTMLInputElement>, rowIndex: number, itemId: number) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        const next = document.querySelector<HTMLInputElement>(`[data-score-cell="${rowIndex + 1}-${itemId}"]`);
        next?.focus();
    };
    const messages = Object.values(errors ?? {});

    return <>
        <Head title={`${header.subject} · ${header.term}`} />
        <div className="space-y-6 p-4">
            <Heading title={`${header.subject} · ${header.term}`} description={`${header.section} · ${header.room ?? 'No room'} · ${header.semester}${header.profile ? ` · ${header.profile}` : ''}`} />
            {blocked ? <p className="text-sm text-muted-foreground">{blocked}</p> : <>
                <div className="flex items-center gap-3"><Badge variant="secondary">{period?.status.replace('_', ' ')}</Badge><Button disabled={!editable || dirty.length === 0} onClick={save}>SAVE</Button><Button disabled={!editable} onClick={() => router.post(postUrl ?? '', {}, { preserveScroll: true })}>POST term</Button></div>
                {messages.length > 0 && <ul className="text-sm text-red-600">{messages.map((message) => <li key={message}>{message}</li>)}</ul>}
                <div className="space-y-3">
                    {components.map((component) => <section key={component.id} className="space-y-3 rounded-lg border p-4">
                        <h2 className="font-medium">{component.name} ({component.weight}%)</h2>
                        {component.columns.map((column) => <ColumnRow key={column.id} column={column} editable={editable} />)}
                        <Button size="sm" variant="outline" disabled={!editable} onClick={() => router.post(storeColumnUrl ?? '', { grade_component_id: component.id }, { preserveScroll: true })}>Add column</Button>
                    </section>)}
                </div>
                <div className="overflow-x-auto rounded-md border">
                    <table className="min-w-full border-collapse text-sm">
                        <thead className="bg-muted/70">
                            <tr><th className="sticky left-0 z-20 min-w-56 border-b bg-muted px-3 py-2 text-left" rowSpan={2}>Student</th>{components.map((component) => <th key={component.id} className="border-b px-3 py-2 text-center" colSpan={Math.max(component.columns.length, 1)}>{component.name} {component.weight}%</th>)}<th className="border-b px-3 py-2" rowSpan={2}>Initial</th><th className="border-b px-3 py-2" rowSpan={2}>Term</th><th className="border-b px-3 py-2" rowSpan={2}>Status</th><th className="border-b px-3 py-2" rowSpan={2}>Completion</th><th className="border-b px-3 py-2" rowSpan={2}>Interventions</th></tr>
                            <tr>{components.flatMap((component) => component.columns.map((column) => <th key={column.id} className="min-w-36 border-b px-2 py-2 text-left"><span className="block">{column.title}</span><span className="font-normal text-muted-foreground">{column.given_on ?? 'No date'} · Max {column.max_score ?? '—'}</span></th>))}</tr>
                        </thead>
                        <tbody>{students.map((student, rowIndex) => {
                            const result = resultByStudent.get(student.enrollment_id);
                            const statusColor = result?.status_color?.toLowerCase();
                            const statusClass = statusColor === 'green' ? 'border-green-600 text-green-700' : statusColor === 'yellow' ? 'border-yellow-600 text-yellow-800' : 'border-red-600 text-red-700';
                            return <tr key={student.enrollment_id} className="border-b last:border-0">
                                <th className="sticky left-0 z-10 bg-background px-3 py-2 text-left font-medium">{student.student_no} · {student.name}</th>
                                {components.flatMap((component) => component.columns.map((column) => {
                                    const key = cellKey(student.enrollment_id, column.id);
                                    const value = values[key] ?? { raw_score: null, is_missing: false };
                                    const error = serverErrors[key];
                                    return <td key={column.id} className="px-2 py-2 align-top">
                                        <div className="flex items-center gap-1"><Input className="w-20" type="number" min="0" max={column.max_score ?? undefined} step="0.01" value={value.is_missing ? '' : value.raw_score ?? ''} disabled={!editable || column.max_score === null} aria-label={`${student.name} ${column.title} score`} aria-invalid={Boolean(error)} data-score-cell={`${rowIndex}-${column.id}`} onKeyDown={(event) => moveToNextStudent(event, rowIndex, column.id)} onChange={(event) => setCell(key, { raw_score: event.target.value === '' ? null : event.target.value, is_missing: false })} /><Button type="button" size="sm" variant={value.is_missing ? 'default' : 'outline'} aria-label={`${student.name} ${column.title} missing`} aria-pressed={value.is_missing} disabled={!editable || column.max_score === null} onClick={() => setCell(key, { raw_score: null, is_missing: !value.is_missing })}>M</Button></div>
                                        {error && <p className="mt-1 max-w-36 text-xs text-red-600">{error}</p>}
                                    </td>;
                                }))}
                                <td className="px-3 py-2">{result?.initial_grade ?? '—'}</td><td className="px-3 py-2">{result?.term_grade ?? '—'}</td><td className="px-3 py-2">{result?.status_label ? <Badge variant="outline" className={statusClass}>{result.status_label}</Badge> : '—'}</td><td className="px-3 py-2">{result ? result.is_complete ? 'Complete' : 'Incomplete' : 'Incomplete'}</td><td className="px-3 py-2 align-top"><InterventionCell data={interventions[student.enrollment_id]} saveUrl={interventionSaveUrl} editable={interventionsEditable} /></td>
                            </tr>;
                        })}</tbody>
                    </table>
                </div>
            </>}
        </div>
    </>;
}

Worksheet.layout = { breadcrumbs: [{ title: 'Worksheet', href: '#' }] };
