import { Form, Head, router } from '@inertiajs/react';
import GradingSchemeController from '@/actions/App/Http/Controllers/Admin/GradingSchemeController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit, index } from '@/routes/admin/grading-schemes';
import type {
    GradingSchemeOption,
    GradingSchemeSummary,
} from '@/types/grading';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

type EditProps = {
    gradingScheme: GradingSchemeSummary;
    schemes: GradingSchemeOption[];
};

export default function Edit({ gradingScheme, schemes }: EditProps) {
    return (
        <>
            <Head title={`Edit ${gradingScheme.name}`} />

            <div className="space-y-10 p-4">
                <div className="space-y-3">
                    <Heading title={gradingScheme.name} />
                    {gradingScheme.is_default && <Badge>Default</Badge>}
                </div>

                <section className="space-y-6">
                    <Heading variant="small" title="Scheme details" />

                    {/* Only shown when more than one scheme exists (Step C). */}
                    {schemes.length > 1 && (
                        <div className="grid max-w-xl gap-2">
                            <Label htmlFor="switch_scheme">
                                Switch grading scheme
                            </Label>
                            <select
                                id="switch_scheme"
                                value={gradingScheme.id}
                                onChange={(event) => {
                                    const next = schemes.find(
                                        (scheme) =>
                                            scheme.id ===
                                            Number(event.target.value),
                                    );

                                    if (next) {
                                        router.visit(edit(next).url);
                                    }
                                }}
                                className={selectClassName}
                            >
                                {schemes.map((scheme) => (
                                    <option key={scheme.id} value={scheme.id}>
                                        {scheme.name}
                                        {scheme.is_default ? ' (default)' : ''}
                                    </option>
                                ))}
                            </select>
                        </div>
                    )}

                    <Form
                        {...GradingSchemeController.update.form(gradingScheme)}
                        className="max-w-xl space-y-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        required
                                        autoComplete="off"
                                        defaultValue={gradingScheme.name}
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="passing_grade">
                                        Passing grade
                                    </Label>
                                    <Input
                                        id="passing_grade"
                                        name="passing_grade"
                                        type="number"
                                        step="0.01"
                                        min={0}
                                        max={100}
                                        required
                                        defaultValue={
                                            gradingScheme.passing_grade
                                        }
                                    />
                                    <InputError
                                        message={errors.passing_grade}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="decimal_places">
                                        Decimal places
                                    </Label>
                                    <Input
                                        id="decimal_places"
                                        name="decimal_places"
                                        type="number"
                                        step="1"
                                        min={0}
                                        max={4}
                                        required
                                        defaultValue={
                                            gradingScheme.decimal_places
                                        }
                                    />
                                    <InputError
                                        message={errors.decimal_places}
                                    />
                                </div>

                                <div className="flex items-center space-x-3">
                                    <Checkbox
                                        id="is_default"
                                        name="is_default"
                                        value="1"
                                        defaultChecked={
                                            gradingScheme.is_default
                                        }
                                    />
                                    <Label htmlFor="is_default">
                                        Use as the default grading scheme
                                    </Label>
                                    <InputError message={errors.is_default} />
                                </div>

                                <Button
                                    disabled={processing}
                                    data-test="update-grading-scheme-button"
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
    breadcrumbs: [{ title: 'Grading Schemes', href: index() }],
};
