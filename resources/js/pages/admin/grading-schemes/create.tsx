import { Form, Head } from '@inertiajs/react';
import GradingSchemeController from '@/actions/App/Http/Controllers/Admin/GradingSchemeController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/admin/grading-schemes';

export default function Create() {
    return (
        <>
            <Head title="New grading scheme" />

            <div className="space-y-6 p-4">
                <Heading
                    title="New grading scheme"
                    description="Marking a scheme as the default clears the default flag from every other scheme."
                />

                <Form
                    {...GradingSchemeController.store.form()}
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
                                    placeholder="e.g. K-12 Quarterly"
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
                                    defaultValue="75"
                                />
                                <InputError message={errors.passing_grade} />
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
                                    defaultValue="2"
                                />
                                <InputError message={errors.decimal_places} />
                            </div>

                            <div className="flex items-center space-x-3">
                                <Checkbox
                                    id="is_default"
                                    name="is_default"
                                    value="1"
                                />
                                <Label htmlFor="is_default">
                                    Use as the default grading scheme
                                </Label>
                                <InputError message={errors.is_default} />
                            </div>

                            <Button
                                disabled={processing}
                                data-test="create-grading-scheme-button"
                            >
                                Create grading scheme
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
        { title: 'Grading Schemes', href: index() },
        { title: 'New grading scheme', href: create() },
    ],
};
