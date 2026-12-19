import { Form, Head } from '@inertiajs/react';
import GradeComponentController from '@/actions/App/Http/Controllers/Admin/GradeComponentController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin/grade-components';
import type {
    GradeComponentSummary,
    GradingSchemeOption,
} from '@/types/grading';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

type EditProps = {
    gradeComponent: GradeComponentSummary;
    schemes: GradingSchemeOption[];
};

export default function Edit({ gradeComponent, schemes }: EditProps) {
    return (
        <>
            <Head title={`Edit ${gradeComponent.name}`} />

            <div className="space-y-10 p-4">
                <Heading
                    title={gradeComponent.name}
                    description={`Code: ${gradeComponent.code} · ${gradeComponent.scheme_name}`}
                />

                <section className="space-y-6">
                    <Heading variant="small" title="Component details" />
                    <Form
                        {...GradeComponentController.update.form(
                            gradeComponent,
                        )}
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
                                        defaultValue={
                                            gradeComponent.grading_scheme_id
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
                                    <Label htmlFor="code">Code</Label>
                                    <Input
                                        id="code"
                                        name="code"
                                        required
                                        maxLength={10}
                                        autoComplete="off"
                                        defaultValue={gradeComponent.code}
                                    />
                                    <InputError message={errors.code} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="name">Name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        required
                                        autoComplete="off"
                                        defaultValue={gradeComponent.name}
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
                                        defaultValue={gradeComponent.sequence}
                                    />
                                    <InputError message={errors.sequence} />
                                </div>

                                <Button
                                    disabled={processing}
                                    data-test="update-grade-component-button"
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
    breadcrumbs: [{ title: 'Grade Components', href: index() }],
};
