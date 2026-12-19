import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import GradingPeriodController from '@/actions/App/Http/Controllers/Admin/GradingPeriodController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin/grading-periods';
import type {
    GradingPeriodForm,
    GradingPeriodOption,
    GradingSchemeOption,
} from '@/types/grading';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

type EditProps = {
    gradingPeriod: GradingPeriodForm;
    schemes: GradingSchemeOption[];
    periods: GradingPeriodOption[];
    excludedPeriodIds: number[];
};

export default function Edit({
    gradingPeriod,
    schemes,
    periods,
    excludedPeriodIds,
}: EditProps) {
    const [schemeId, setSchemeId] = useState(
        String(gradingPeriod.grading_scheme_id),
    );
    const [parentId, setParentId] = useState(
        gradingPeriod.parent_id !== null ? String(gradingPeriod.parent_id) : '',
    );

    const parentOptions = periods.filter(
        (period) =>
            String(period.grading_scheme_id) === schemeId &&
            !excludedPeriodIds.includes(period.id),
    );

    return (
        <>
            <Head title={`Edit ${gradingPeriod.name}`} />

            <div className="space-y-10 p-4">
                <Heading
                    title={gradingPeriod.name}
                    description={gradingPeriod.scheme_name}
                />

                <section className="space-y-6">
                    <Heading variant="small" title="Period details" />
                    <Form
                        {...GradingPeriodController.update.form(gradingPeriod)}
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
                                            // The current parent belongs
                                            // to the old scheme; clear it
                                            // so an invalid parent is
                                            // never submitted.
                                            setParentId('');
                                        }}
                                        className={selectClassName}
                                    >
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
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="name">Name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        required
                                        autoComplete="off"
                                        defaultValue={gradingPeriod.name}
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
                                        defaultValue={gradingPeriod.sequence}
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
                                        defaultValue={
                                            gradingPeriod.final_weight ?? ''
                                        }
                                    />
                                    <InputError message={errors.final_weight} />
                                </div>

                                <Button
                                    disabled={processing}
                                    data-test="update-grading-period-button"
                                >
                                    Save changes
                                </Button>
                            </>
                        )}
                    </Form>
                </section>
            </div>
        </>
    );
}

Edit.layout = {
    breadcrumbs: [{ title: 'Grading Periods', href: index() }],
};
