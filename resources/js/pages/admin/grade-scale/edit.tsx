import { Form, Head, router } from '@inertiajs/react';
import GradeScaleController, {
    landing as gradeScaleLanding,
} from '@/actions/App/Http/Controllers/Admin/GradeScaleController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import SchemeSwitcher from '@/components/scheme-switcher';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit as gradeScaleEdit } from '@/routes/admin/grade-scale';
import type {
    DescriptorRowForm,
    GradeScaleSchemeForm,
    GradingSchemeOption,
    TransmutationRowForm,
} from '@/types/grading';

type EditProps = {
    scheme: GradeScaleSchemeForm;
    transmutationRows: TransmutationRowForm[];
    descriptorRows: DescriptorRowForm[];
    schemes: GradingSchemeOption[];
};

export default function Edit({
    scheme,
    transmutationRows,
    descriptorRows,
    schemes,
}: EditProps) {
    return (
        <>
            <Head title={`Grade scale — ${scheme.name}`} />

            <div className="page page-sections">
                <div className="space-y-3">
                    <Heading title={scheme.name} description="Grade scale" />
                    {scheme.is_default && <Badge>Default</Badge>}
                </div>

                <SchemeSwitcher
                    schemes={schemes}
                    currentSchemeId={scheme.id}
                    onSwitch={(next) => router.visit(gradeScaleEdit(next).url)}
                />

                <Form
                    {...GradeScaleController.update.form(scheme)}
                    className="max-w-3xl space-y-10"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="flex items-center space-x-3">
                                <Checkbox
                                    id="uses_transmutation"
                                    name="uses_transmutation"
                                    value="1"
                                    defaultChecked={scheme.uses_transmutation}
                                />
                                <Label htmlFor="uses_transmutation">
                                    Convert the initial grade with the
                                    transmutation table (off = zero-based,
                                    nearest whole number)
                                </Label>
                                <InputError
                                    message={errors.uses_transmutation}
                                />
                            </div>

                            <section className="space-y-4">
                                <Heading
                                    variant="small"
                                    title="Transmutation (initial grade → term grade)"
                                    description="Each row: the lowest initial grade in the band and the term grade it becomes. Rows are edited in place — never deleted."
                                />

                                <div className="space-y-3">
                                    {transmutationRows.map((row, index) => (
                                        <div
                                            key={row.id}
                                            className="grid max-w-md grid-cols-2 gap-3"
                                        >
                                            <input
                                                type="hidden"
                                                name={`transmutation_rows[${index}][id]`}
                                                value={row.id}
                                            />
                                            <div className="grid gap-1">
                                                <Label
                                                    htmlFor={`tmin-${row.id}`}
                                                >
                                                    From initial grade
                                                </Label>
                                                <Input
                                                    id={`tmin-${row.id}`}
                                                    name={`transmutation_rows[${index}][min_score]`}
                                                    type="number"
                                                    step="0.01"
                                                    min={0}
                                                    max={100}
                                                    required
                                                    defaultValue={row.min_score}
                                                />
                                                <InputError
                                                    message={
                                                        errors[
                                                            `transmutation_rows.${index}.min_score`
                                                        ]
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1">
                                                <Label
                                                    htmlFor={`tterm-${row.id}`}
                                                >
                                                    Term grade
                                                </Label>
                                                <Input
                                                    id={`tterm-${row.id}`}
                                                    name={`transmutation_rows[${index}][numeric_equivalent]`}
                                                    type="number"
                                                    step="0.01"
                                                    min={0}
                                                    max={100}
                                                    required
                                                    defaultValue={
                                                        row.numeric_equivalent ??
                                                        ''
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        errors[
                                                            `transmutation_rows.${index}.numeric_equivalent`
                                                        ]
                                                    }
                                                />
                                            </div>
                                        </div>
                                    ))}

                                    {/* Blank adder row: fill it in to add a band. */}
                                    <div className="grid max-w-md grid-cols-2 gap-3">
                                        <div className="grid gap-1">
                                            <Label htmlFor="tmin-new">
                                                New band from (optional)
                                            </Label>
                                            <Input
                                                id="tmin-new"
                                                name={`transmutation_rows[${transmutationRows.length}][min_score]`}
                                                type="number"
                                                step="0.01"
                                                min={0}
                                                max={100}
                                            />
                                        </div>
                                        <div className="grid gap-1">
                                            <Label htmlFor="tterm-new">
                                                New band term grade
                                            </Label>
                                            <Input
                                                id="tterm-new"
                                                name={`transmutation_rows[${transmutationRows.length}][numeric_equivalent]`}
                                                type="number"
                                                step="0.01"
                                                min={0}
                                                max={100}
                                            />
                                        </div>
                                    </div>
                                </div>

                                <InputError
                                    message={errors.transmutation_rows}
                                />
                            </section>

                            <section className="space-y-4">
                                <Heading
                                    variant="small"
                                    title="Descriptors (term grade → label)"
                                    description="Each row: the lowest term grade in the band and its label. Leave the extra row blank for no new band."
                                />

                                <div className="space-y-3">
                                    {descriptorRows.map((row, index) => (
                                        <div
                                            key={row.id}
                                            className="grid max-w-md grid-cols-2 gap-3"
                                        >
                                            <input
                                                type="hidden"
                                                name={`descriptor_rows[${index}][id]`}
                                                value={row.id}
                                            />
                                            <div className="grid gap-1">
                                                <Label
                                                    htmlFor={`dmin-${row.id}`}
                                                >
                                                    From term grade
                                                </Label>
                                                <Input
                                                    id={`dmin-${row.id}`}
                                                    name={`descriptor_rows[${index}][min_score]`}
                                                    type="number"
                                                    step="0.01"
                                                    min={0}
                                                    max={100}
                                                    required
                                                    defaultValue={row.min_score}
                                                />
                                                <InputError
                                                    message={
                                                        errors[
                                                            `descriptor_rows.${index}.min_score`
                                                        ]
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1">
                                                <Label
                                                    htmlFor={`dlabel-${row.id}`}
                                                >
                                                    Descriptor
                                                </Label>
                                                <Input
                                                    id={`dlabel-${row.id}`}
                                                    name={`descriptor_rows[${index}][descriptive_equivalent]`}
                                                    required
                                                    autoComplete="off"
                                                    defaultValue={
                                                        row.descriptive_equivalent ??
                                                        ''
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        errors[
                                                            `descriptor_rows.${index}.descriptive_equivalent`
                                                        ]
                                                    }
                                                />
                                            </div>
                                        </div>
                                    ))}

                                    <div className="grid max-w-md grid-cols-2 gap-3">
                                        <div className="grid gap-1">
                                            <Label htmlFor="dmin-new">
                                                New band from (optional)
                                            </Label>
                                            <Input
                                                id="dmin-new"
                                                name={`descriptor_rows[${descriptorRows.length}][min_score]`}
                                                type="number"
                                                step="0.01"
                                                min={0}
                                                max={100}
                                            />
                                        </div>
                                        <div className="grid gap-1">
                                            <Label htmlFor="dlabel-new">
                                                New band descriptor
                                            </Label>
                                            <Input
                                                id="dlabel-new"
                                                name={`descriptor_rows[${descriptorRows.length}][descriptive_equivalent]`}
                                                autoComplete="off"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <InputError message={errors.descriptor_rows} />
                            </section>

                            <Button
                                disabled={processing}
                                data-test="save-grade-scale-button"
                            >
                                Save grade scale
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

Edit.layout = {
    breadcrumbs: [{ title: 'Grading Rules', href: gradeScaleLanding().url }],
};
