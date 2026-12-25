import { Form, Head } from '@inertiajs/react';
import SchoolYearController from '@/actions/App/Http/Controllers/Admin/SchoolYearController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin/school-years';
import type { SchoolYearSummary } from '@/types/master-data';

export default function Edit({
    schoolYear,
}: {
    schoolYear: SchoolYearSummary;
}) {
    return (
        <>
            <Head title={`Edit ${schoolYear.name}`} />

            <div className="page page-sections">
                <div className="space-y-3">
                    <Heading title={schoolYear.name} />
                    {schoolYear.is_current && <Badge>Current</Badge>}
                </div>

                <section className="space-y-6">
                    <Heading
                        variant="small"
                        title="School year details"
                        description="Marking this year as current clears the current flag from every other year."
                    />
                    <Form
                        {...SchoolYearController.update.form(schoolYear)}
                        className="panel space-y-5"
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
                                        defaultValue={schoolYear.name}
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="flex items-center space-x-3">
                                    <Checkbox
                                        id="is_current"
                                        name="is_current"
                                        value="1"
                                        defaultChecked={schoolYear.is_current}
                                    />
                                    <Label htmlFor="is_current">
                                        Mark as the current school year
                                    </Label>
                                    <InputError message={errors.is_current} />
                                </div>

                                <Button
                                    disabled={processing}
                                    data-test="update-school-year-button"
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
    breadcrumbs: [{ title: 'School Years', href: index() }],
};
