import { Form, Head } from '@inertiajs/react';
import EnrollmentController from '@/actions/App/Http/Controllers/Admin/EnrollmentController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/admin/enrollments';
import type {
    EnrollmentStudentOption,
    SectionOption,
    SemesterOption,
} from '@/types/master-data';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

type CreateProps = {
    students: EnrollmentStudentOption[];
    sections: SectionOption[];
    semesters: SemesterOption[];
};

export default function Create({ students, sections, semesters }: CreateProps) {
    return (
        <>
            <Head title="New enrollment" />

            <div className="space-y-6 p-4">
                <Heading
                    title="New enrollment"
                    description="Places a student in a section for one semester. A student can only be enrolled once per semester."
                />

                <Form
                    {...EnrollmentController.store.form()}
                    className="max-w-xl space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="student_id">Student</Label>
                                <select
                                    id="student_id"
                                    name="student_id"
                                    required
                                    defaultValue=""
                                    className={selectClassName}
                                >
                                    <option value="" disabled>
                                        Select a student…
                                    </option>
                                    {students.map((student) => (
                                        <option
                                            key={student.id}
                                            value={student.id}
                                        >
                                            {student.last_name},{' '}
                                            {student.first_name} (
                                            {student.student_no})
                                            {student.is_active
                                                ? ''
                                                : ' (inactive)'}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.student_id} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="section_id">Section</Label>
                                <select
                                    id="section_id"
                                    name="section_id"
                                    required
                                    defaultValue=""
                                    className={selectClassName}
                                >
                                    <option value="" disabled>
                                        Select a section…
                                    </option>
                                    {sections.map((section) => (
                                        <option
                                            key={section.id}
                                            value={section.id}
                                        >
                                            {section.code}
                                            {section.year_level
                                                ? ` (${section.year_level})`
                                                : ''}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.section_id} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="semester_id">Semester</Label>
                                <select
                                    id="semester_id"
                                    name="semester_id"
                                    required
                                    defaultValue=""
                                    className={selectClassName}
                                >
                                    <option value="" disabled>
                                        Select a semester…
                                    </option>
                                    {semesters.map((semester) => (
                                        <option
                                            key={semester.id}
                                            value={semester.id}
                                        >
                                            {semester.name} —{' '}
                                            {semester.school_year_name}
                                            {semester.is_current
                                                ? ' (current)'
                                                : ''}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.semester_id} />
                            </div>

                            <Button
                                disabled={processing}
                                data-test="create-enrollment-button"
                            >
                                Enroll student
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
        { title: 'Enrollments', href: index() },
        { title: 'New enrollment', href: create() },
    ],
};
