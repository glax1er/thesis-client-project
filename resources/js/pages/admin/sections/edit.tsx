import { Form, Head } from '@inertiajs/react';
import SectionController from '@/actions/App/Http/Controllers/Admin/SectionController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin/sections';
import type { SectionSummary, TeacherOption } from '@/types/master-data';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

type EditProps = {
    section: SectionSummary;
    teachers: TeacherOption[];
};

export default function Edit({ section, teachers }: EditProps) {
    return (
        <>
            <Head title={`Edit ${section.code}`} />

            <div className="space-y-10 p-4">
                <Heading
                    title={section.code}
                    description={
                        section.adviser
                            ? `Adviser: ${section.adviser.full_name}`
                            : 'No adviser assigned'
                    }
                />

                <section className="space-y-6">
                    <Heading variant="small" title="Section details" />
                    <Form
                        {...SectionController.update.form(section)}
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
                                        defaultValue={section.code}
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
                                        defaultValue={section.year_level ?? ''}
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
                                        defaultValue={section.adviser_id ?? ''}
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
                                    data-test="update-section-button"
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
    breadcrumbs: [{ title: 'Sections', href: index() }],
};
