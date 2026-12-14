import { Form, Head } from '@inertiajs/react';
import GradeComponentController from '@/actions/App/Http/Controllers/Admin/GradeComponentController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/admin/grade-components';
import type { GradingSchemeOption } from '@/types/grading';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

export default function Create({
    schemes,
}: {
    schemes: GradingSchemeOption[];
}) {
    return (
        <>
            <Head title="New grade component" />

            <div className="space-y-6 p-4">
                <Heading
                    title="New grade component"
                    description="Codes are unique within a grading scheme and at most 10 characters."
                />

                <Form
                    {...GradeComponentController.store.form()}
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
                                    defaultValue=""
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
                                <Label htmlFor="code">Code</Label>
                                <Input
                                    id="code"
                                    name="code"
                                    required
                                    maxLength={10}
                                    autoComplete="off"
                                    placeholder="e.g. WR"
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
                                    placeholder="e.g. Written Work"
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

                            <Button
                                disabled={processing}
                                data-test="create-grade-component-button"
                            >
                                Create grade component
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
        { title: 'Grade Components', href: index() },
        { title: 'New grade component', href: create() },
    ],
};
