import { Form, Head } from '@inertiajs/react';
import SectionController from '@/actions/App/Http/Controllers/Admin/SectionController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/admin/sections';
import type { TeacherOption } from '@/types/master-data';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

export default function Create({ teachers }: { teachers: TeacherOption[] }) {
    return (
        <>
            <Head title="New section" />

            <div className="space-y-6 p-4">
                <Heading
                    title="New section"
                    description="A section may have an adviser (a teacher) or none."
                />

                <Form
                    {...SectionController.store.form()}
                    className="max-w-xl space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="code">Section code</Label>
                                <Input
                                    id="code"
                                    name="code"
                                    required
                                    autoComplete="off"
                                    placeholder="e.g. RIZAL-7"
                                />
                                <InputError message={errors.code} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="year_level">
                                    Year level (optional)
                                </Label>
                                <Input
                                    id="year_level"
                                    name="year_level"
                                    autoComplete="off"
                                    placeholder="e.g. Grade 7"
                                />
                                <InputError message={errors.year_level} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="adviser_id">
                                    Adviser (optional)
                                </Label>
                                <select
                                    id="adviser_id"
                                    name="adviser_id"
                                    defaultValue=""
                                    className={selectClassName}
                                >
                                    <option value="">No adviser</option>
                                    {teachers.map((teacher) => (
                                        <option
                                            key={teacher.id}
                                            value={teacher.id}
                                        >
                                            {teacher.full_name}
                                            {teacher.employee_no
                                                ? ` (${teacher.employee_no})`
                                                : ''}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.adviser_id} />
                            </div>

                            <Button
                                disabled={processing}
                                data-test="create-section-button"
                            >
                                Create section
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
        { title: 'Sections', href: index() },
        { title: 'New section', href: create() },
    ],
};
