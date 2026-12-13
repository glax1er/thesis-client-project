import { Form, Head } from '@inertiajs/react';
import SchoolYearController from '@/actions/App/Http/Controllers/Admin/SchoolYearController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/admin/school-years';

export default function Create() {
    return (
        <>
            <Head title="New school year" />

            <div className="space-y-6 p-4">
                <Heading
                    title="New school year"
                    description="Marking a year as current clears the current flag from every other year."
                />

                <Form
                    {...SchoolYearController.store.form()}
                    className="max-w-xl space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">School year</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    autoComplete="off"
                                    placeholder="e.g. 2026-2027"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="flex items-center space-x-3">
                                <Checkbox
                                    id="is_current"
                                    name="is_current"
                                    value="1"
                                />
                                <Label htmlFor="is_current">
                                    Mark as the current school year
                                </Label>
                                <InputError message={errors.is_current} />
                            </div>

                            <Button
                                disabled={processing}
                                data-test="create-school-year-button"
                            >
                                Create school year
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
        { title: 'School Years', href: index() },
        { title: 'New school year', href: create() },
    ],
};
