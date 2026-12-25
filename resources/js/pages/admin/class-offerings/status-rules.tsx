import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Rule = {
    color: 'Green' | 'Yellow' | 'Red';
    label: string;
    min_score: string | null;
};
type PageProps = {
    classOffering: { id: number; subject: string; section: string };
    scheme: { id: number; name: string };
    use_scheme_defaults: boolean;
    defaults: Rule[];
    status_rules: Rule[];
    update_url: string;
};

export default function StatusRules({
    classOffering,
    scheme,
    use_scheme_defaults,
    defaults,
    status_rules,
    update_url,
}: PageProps) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [useDefaults, setUseDefaults] = useState(use_scheme_defaults);
    const [rows, setRows] = useState(status_rules);
    const updateRow = (
        index: number,
        key: 'label' | 'min_score',
        value: string,
    ) => {
        setRows((current) =>
            current.map((row, rowIndex) =>
                rowIndex === index ? { ...row, [key]: value } : row,
            ),
        );
    };

    return (
        <>
            <Head title={`Class status colors · ${classOffering.subject}`} />
            <div className="page">
                <Heading
                    title="Class status colors"
                    description={`${classOffering.subject} · ${classOffering.section} · scheme defaults from ${scheme.name}`}
                />
                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={useDefaults}
                        onChange={(event) =>
                            setUseDefaults(event.target.checked)
                        }
                    />
                    Use the grading scheme's status colors
                </label>
                <div className="space-y-4">
                    {rows.map((row, index) => (
                        <section
                            key={row.color}
                            className="grid gap-3 rounded-xl border bg-card p-4 sm:grid-cols-[1fr_1.5fr_1fr]"
                        >
                            <div className="font-medium">{row.color}</div>
                            <label className="grid gap-1 text-sm">
                                Label
                                <Input
                                    value={row.label}
                                    disabled={useDefaults}
                                    onChange={(event) =>
                                        updateRow(
                                            index,
                                            'label',
                                            event.target.value,
                                        )
                                    }
                                    aria-label={`${row.color} label`}
                                />
                            </label>
                            <label className="grid gap-1 text-sm">
                                Minimum grade
                                <Input
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    value={row.min_score ?? ''}
                                    disabled={useDefaults}
                                    onChange={(event) =>
                                        updateRow(
                                            index,
                                            'min_score',
                                            event.target.value,
                                        )
                                    }
                                    aria-label={`${row.color} minimum grade`}
                                />
                            </label>
                            {useDefaults && (
                                <p className="text-xs text-muted-foreground sm:col-span-3">
                                    Scheme default:{' '}
                                    {defaults[index]?.label || 'Not set'} from{' '}
                                    {defaults[index]?.min_score ?? '—'}.
                                </p>
                            )}
                        </section>
                    ))}
                </div>
                {Object.entries(errors ?? {}).map(([key, error]) => (
                    <InputError key={key} message={error} />
                ))}
                <Button
                    onClick={() =>
                        router.patch(
                            update_url,
                            useDefaults
                                ? { use_scheme_defaults: true }
                                : {
                                      use_scheme_defaults: false,
                                      status_rules: rows,
                                  },
                            { preserveScroll: true },
                        )
                    }
                >
                    Save status colors
                </Button>
            </div>
        </>
    );
}

StatusRules.layout = {
    breadcrumbs: [{ title: 'Class status colors', href: '#' }],
};
