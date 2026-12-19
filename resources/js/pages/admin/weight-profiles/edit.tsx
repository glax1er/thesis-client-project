import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import WeightProfileController from '@/actions/App/Http/Controllers/Admin/WeightProfileController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin/weight-profiles';
import type {
    GradeComponentOption,
    GradingSchemeOption,
    WeightProfileForm,
} from '@/types/grading';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

type EditProps = {
    weightProfile: WeightProfileForm;
    schemes: GradingSchemeOption[];
    components: GradeComponentOption[];
    locked: boolean;
    offeringsCount: number;
    postedGradesCount: number;
};

export default function Edit({
    weightProfile,
    schemes,
    components,
    locked,
    offeringsCount,
    postedGradesCount,
}: EditProps) {
    const [schemeId, setSchemeId] = useState(
        String(weightProfile.grading_scheme_id),
    );
    const [weights, setWeights] = useState<Record<number, string>>(() => {
        const initial: Record<number, string> = {};

        for (const item of weightProfile.items) {
            initial[item.grade_component_id] = item.weight ?? '';
        }

        return initial;
    });

    const visibleComponents = components.filter(
        (component) => String(component.grading_scheme_id) === schemeId,
    );

    const total =
        Math.round(
            visibleComponents.reduce((sum, component) => {
                const value = parseFloat(weights[component.id] ?? '');

                return sum + (Number.isNaN(value) ? 0 : value);
            }, 0) * 100,
        ) / 100;

    return (
        <>
            <Head title={`Edit ${weightProfile.name}`} />

            <div className="space-y-10 p-4">
                <Heading title={weightProfile.name} />

                {locked && (
                    <section className="max-w-xl space-y-3 rounded-lg border border-amber-300 bg-amber-50 p-4 dark:border-amber-800 dark:bg-amber-950">
                        <Heading
                            variant="small"
                            title="This profile is locked"
                        />
                        <p className="text-sm text-muted-foreground">
                            {offeringsCount} class
                            {offeringsCount === 1 ? '' : 'es'} use this profile
                            and {postedGradesCount} posted grade
                            {postedGradesCount === 1 ? '' : 's'} were computed
                            with it, so its weights can no longer be changed.
                            You can still rename it — or copy it and adjust the
                            copy for future classes.
                        </p>
                        <Form
                            {...WeightProfileController.copy.form(
                                weightProfile,
                            )}
                        >
                            {({ processing }) => (
                                <Button
                                    disabled={processing}
                                    data-test="copy-weight-profile-button"
                                >
                                    Copy as new profile
                                </Button>
                            )}
                        </Form>
                    </section>
                )}

                <section className="space-y-6">
                    <Heading variant="small" title="Profile details" />
                    <Form
                        {...WeightProfileController.update.form(weightProfile)}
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
                                        disabled={locked}
                                        value={schemeId}
                                        onChange={(event) =>
                                            setSchemeId(event.target.value)
                                        }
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
                                    <Label htmlFor="name">Name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        required
                                        autoComplete="off"
                                        defaultValue={weightProfile.name}
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                {visibleComponents.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        This scheme has no grade components yet.
                                        Add some under Grade Components first.
                                    </p>
                                ) : (
                                    <>
                                        <div className="space-y-4">
                                            {visibleComponents.map(
                                                (component, rowIndex) => (
                                                    <div
                                                        key={component.id}
                                                        className="grid gap-2"
                                                    >
                                                        <input
                                                            type="hidden"
                                                            name={`items[${rowIndex}][grade_component_id]`}
                                                            value={component.id}
                                                            disabled={locked}
                                                        />
                                                        <Label
                                                            htmlFor={`weight-${component.id}`}
                                                        >
                                                            {component.code} —{' '}
                                                            {component.name}
                                                        </Label>
                                                        <Input
                                                            id={`weight-${component.id}`}
                                                            name={`items[${rowIndex}][weight]`}
                                                            type="number"
                                                            step="0.01"
                                                            min={0}
                                                            max={100}
                                                            disabled={locked}
                                                            placeholder="Leave blank to exclude"
                                                            value={
                                                                weights[
                                                                    component.id
                                                                ] ?? ''
                                                            }
                                                            onChange={(event) =>
                                                                setWeights({
                                                                    ...weights,
                                                                    [component.id]:
                                                                        event
                                                                            .target
                                                                            .value,
                                                                })
                                                            }
                                                            className="max-w-40"
                                                        />
                                                        <InputError
                                                            message={
                                                                errors[
                                                                    `items.${rowIndex}.grade_component_id`
                                                                ] ??
                                                                errors[
                                                                    `items.${rowIndex}.weight`
                                                                ]
                                                            }
                                                        />
                                                    </div>
                                                ),
                                            )}
                                        </div>

                                        <div className="space-y-1">
                                            <p
                                                className={
                                                    total === 100
                                                        ? 'text-sm font-medium'
                                                        : 'text-sm font-medium text-destructive'
                                                }
                                            >
                                                Total: {total.toFixed(2)} / 100
                                            </p>
                                            <InputError
                                                message={errors.items}
                                            />
                                        </div>
                                    </>
                                )}

                                <Button
                                    disabled={processing || total !== 100}
                                    data-test="update-weight-profile-button"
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
    breadcrumbs: [{ title: 'Weight Profiles', href: index() }],
};
