import { Form, Head } from '@inertiajs/react';
import SemesterController from '@/actions/App/Http/Controllers/Admin/SemesterController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/admin/semesters';
import type { SchoolYearOption } from '@/types/master-data';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

export default function Create({
    school_years,
}: {
    school_years: SchoolYearOption[];
}) {
    return (
        <>
            <Head title="New semester" />

            <div className="space-y-6 p-4">
                <Heading
                    title="New semester"
                    description="A semester belongs to one school year. Marking it current clears the current flag from that year's other semesters."
                />

                <Form
                    {...SemesterController.store.form()}
                    className="max-w-xl space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="school_year_id">
                                    School year
                                </Label>
                                <select
                                    id="school_year_id"
                                    name="school_year_id"
                                    required
                                    defaultValue=""
                                    className={selectClassName}
                                >
                                    <option value="" disabled>
                                        Select a school year…
                                    </option>
                                    {school_years.map((schoolYear) => (
                                        <option
                                            key={schoolYear.id}
                                            value={schoolYear.id}
                                        >
                                            {schoolYear.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.school_year_id} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="name">Semester name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    autoComplete="off"
                                    placeholder="e.g. First Semester"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="start_date">
                                        Start date (optional)
                                    </Label>
                                    <Input
                                        id="start_date"
                                        name="start_date"
                                        type="date"
                                    />
                                    <InputError message={errors.start_date} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="end_date">
                                        End date (optional)
                                    </Label>
                                    <Input
                                        id="end_date"
                                        name="end_date"
                                        type="date"
                                    />
                                    <InputError message={errors.end_date} />
                                </div>
                            </div>

                            <div className="flex items-center space-x-3">
                                <Checkbox
                                    id="is_current"
                                    name="is_current"
                                    value="1"
                                />
                                <Label htmlFor="is_current">
                                    Mark as the current semester of its school
                                    year
                                </Label>
                                <InputError message={errors.is_current} />
                            </div>

                            <Button
                                disabled={processing}
                                data-test="create-semester-button"
                            >
                                Create semester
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
        { title: 'Semesters', href: index() },
        { title: 'New semester', href: create() },
    ],
};
