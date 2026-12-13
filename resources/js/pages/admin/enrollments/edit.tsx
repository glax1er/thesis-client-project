import { Form, Head } from '@inertiajs/react';
import EnrollmentController from '@/actions/App/Http/Controllers/Admin/EnrollmentController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin/enrollments';
import type {
    EnrollmentStudentOption,
    EnrollmentSummary,
    SectionOption,
    SemesterOption,
} from '@/types/master-data';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

type EditProps = {
    enrollment: EnrollmentSummary;
    students: EnrollmentStudentOption[];
    sections: SectionOption[];
    semesters: SemesterOption[];
};

export default function Edit({
    enrollment,
    students,
    sections,
    semesters,
}: EditProps) {
    return (
        <>
            <Head
                title={`Edit enrollment — ${enrollment.student.first_name} ${enrollment.student.last_name}`}
            />

            <div className="space-y-10 p-4">
                <Heading
                    title={`${enrollment.student.first_name} ${enrollment.student.last_name}`}
                    description={`${enrollment.student.student_no} · ${enrollment.section.code} · ${enrollment.semester.name} (${enrollment.semester.school_year_name})`}
                />

                <section className="space-y-6">
                    <Heading
                        variant="small"
                        title="Enrollment details"
                        description="Move the student to another section or semester here. There is no delete — history stays attached to the enrollment."
                    />
                    <Form
                        {...EnrollmentController.update.form(enrollment)}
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
                                        defaultValue={enrollment.student_id}
                                        className={selectClassName}
                                    >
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
                                        defaultValue={enrollment.section_id}
                                        className={selectClassName}
                                    >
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
                                    <Label htmlFor="semester_id">
                                        Semester
                                    </Label>
                                    <select
                                        id="semester_id"
                                        name="semester_id"
                                        required
                                        defaultValue={enrollment.semester_id}
                                        className={selectClassName}
                                    >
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
                                    data-test="update-enrollment-button"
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
    breadcrumbs: [{ title: 'Enrollments', href: index() }],
};
