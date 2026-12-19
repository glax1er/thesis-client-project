import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import GradingPeriodController from '@/actions/App/Http/Controllers/Admin/GradingPeriodController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/admin/grading-periods';
import type { GradingPeriodOption, GradingSchemeOption } from '@/types/grading';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

type CreateProps = {
    schemes: GradingSchemeOption[];
    periods: GradingPeriodOption[];
};

export default function Create({ schemes, periods }: CreateProps) {
    const [schemeId, setSchemeId] = useState('');
    const [parentId, setParentId] = useState('');

    const parentOptions = periods.filter(
        (period) => String(period.grading_scheme_id) === schemeId,
    );

    return (
        <>
            <Head title="New grading period" />

            <div className="space-y-6 p-4">
                <Heading
                    title="New grading period"
                    description="Periods can nest: pick a parent period in the same scheme to sit this one under it."
                />

                <Form
                    {...GradingPeriodController.store.form()}
                    className="max-w-xl space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="grading_scheme_id">
                                    Grading scheme
                                </Label>
                                <select
                                    id="grading_scheme_id"
                                    name="grading_scheme_id"
                                    required
                                    value={schemeId}
                                    onChange={(event) => {
                                        setSchemeId(event.target.value);
                                        // Parents belong to a scheme;
                                        // clear the pick so a period
                                        // from the old scheme is never
                                        // submitted.
                                        setParentId('');
                                    }}
                                    className={selectClassName}
                                >
                                    <option value="" disabled>
                                        Select a grading scheme…
                                    </option>
                                    {schemes.map((scheme) => (
                                        <option
                                            key={scheme.id}
                                            value={scheme.id}
                                        >
                                            {scheme.name}
                                            {scheme.is_default
                                                ? ' (default)'
                                                : ''}
                                        </option>
                                    ))}
                                </select>
                                <InputError
                                    message={errors.grading_scheme_id}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="parent_id">
                                    Parent period (optional)
                                </Label>
                                <select
                                    id="parent_id"
                                    name="parent_id"
                                    value={parentId}
                                    onChange={(event) => {
                                        setParentId(event.target.value);
                                    }}
                                    disabled={schemeId === ''}
                                    className={selectClassName}
                                >
                                    <option value="">
                                        No parent (top level)
                                    </option>
                                    {parentOptions.map((period) => (
                                        <option
                                            key={period.id}
                                            value={period.id}
                                        >
                                            {period.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.parent_id} />
                                {schemeId === '' && (
                                    <p className="text-sm text-muted-foreground">
                                        Pick a grading scheme first — only its
                                        periods can be parents.
                                    </p>
                                )}
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    autoComplete="off"
                                    placeholder="e.g. Prelim"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="sequence">Sequence</Label>
                                <Input
                                    id="sequence"
                                    name="sequence"
                                    type="number"
                                    step="1"
                                    min={1}
                                    required
                                    defaultValue="1"
                                />
                                <InputError message={errors.sequence} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="final_weight">
                                    Final weight (optional)
                                </Label>
                                <Input
                                    id="final_weight"
                                    name="final_weight"
                                    type="number"
                                    step="0.01"
                                    min={0}
                                    max={100}
                                    placeholder="e.g. 25"
                                />
                                <InputError message={errors.final_weight} />
                            </div>

                            <Button
                                disabled={processing}
                                data-test="create-grading-period-button"
                            >
                                Create grading period
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

Create.layout = {
    breadcrumbs: [
        { title: 'Grading Periods', href: index() },
        { title: 'New grading period', href: create() },
    ],
};
