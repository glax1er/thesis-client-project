import { Form, Head } from '@inertiajs/react';
import SemesterController from '@/actions/App/Http/Controllers/Admin/SemesterController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin/semesters';
import type { SchoolYearOption, SemesterSummary } from '@/types/master-data';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

type EditProps = {
    semester: SemesterSummary;
    school_years: SchoolYearOption[];
};

export default function Edit({ semester, school_years }: EditProps) {
    return (
        <>
            <Head title={`Edit ${semester.name}`} />

            <div className="space-y-10 p-4">
                <div className="space-y-3">
                    <Heading
                        title={semester.name}
                        description={semester.school_year.name}
                    />
                    {semester.is_current && <Badge>Current</Badge>}
                </div>

                <section className="space-y-6">
                    <Heading
                        variant="small"
                        title="Semester details"
                        description="Marking this semester as current clears the current flag from its school year's other semesters."
                    />
                    <Form
                        {...SemesterController.update.form(semester)}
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
                                        defaultValue={semester.school_year_id}
                                        className={selectClassName}
                                    >
                                        {school_years.map((schoolYear) => (
                                            <option
                                                key={schoolYear.id}
                                                value={schoolYear.id}
                                            >
                                                {schoolYear.name}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={errors.school_year_id}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="name">Semester name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        required
                                        autoComplete="off"
                                        defaultValue={semester.name}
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
                                            defaultValue={
                                                semester.start_date ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.start_date}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="end_date">
                                            End date (optional)
                                        </Label>
                                        <Input
                                            id="end_date"
                                            name="end_date"
                                            type="date"
                                            defaultValue={
                                                semester.end_date ?? ''
                                            }
                                        />
                                        <InputError message={errors.end_date} />
                                    </div>
                                </div>

                                <div className="flex items-center space-x-3">
                                    <Checkbox
                                        id="is_current"
                                        name="is_current"
                                        value="1"
                                        defaultChecked={semester.is_current}
                                    />
                                    <Label htmlFor="is_current">
                                        Mark as the current semester of its
                                        school year
                                    </Label>
                                    <InputError message={errors.is_current} />
                                </div>

                                <Button
                                    disabled={processing}
                                    data-test="update-semester-button"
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
    breadcrumbs: [{ title: 'Semesters', href: index() }],
};
