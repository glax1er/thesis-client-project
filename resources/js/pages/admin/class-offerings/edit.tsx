import { Form, Head, Link } from '@inertiajs/react';
import ClassOfferingController from '@/actions/App/Http/Controllers/Admin/ClassOfferingController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin/class-offerings';
import type { GradingSchemeOption, WeightProfileOption } from '@/types/grading';
import type {
    ClassOfferingSummary,
    SectionOption,
    SemesterOption,
    SubjectOption,
    TeacherOption,
} from '@/types/master-data';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

type EditProps = {
    classOffering: ClassOfferingSummary;
    statusRulesUrl: string;
    semesters: SemesterOption[];
    sections: SectionOption[];
    subjects: SubjectOption[];
    teachers: TeacherOption[];
    gradingSchemes: GradingSchemeOption[];
    weightProfiles: WeightProfileOption[];
};

export default function Edit({
    classOffering,
    statusRulesUrl,
    semesters,
    sections,
    subjects,
    teachers,
    gradingSchemes,
    weightProfiles,
}: EditProps) {
    return (
        <>
            <Head
                title={`Edit ${classOffering.subject.code} — ${classOffering.subject.title}`}
            />

            <div className="space-y-10 p-4">
                <Heading
                    title={`${classOffering.subject.code} — ${classOffering.subject.title}`}
                    description={`${classOffering.section.code} · ${classOffering.semester.name} (${classOffering.semester.school_year_name})`}
                />

                <Button variant="outline" asChild>
                    <Link href={statusRulesUrl}>Class status colors</Link>
                </Button>

                <section className="space-y-6">
                    <Heading variant="small" title="Offering details" />
                    <Form
                        {...ClassOfferingController.update.form(classOffering)}
                        className="max-w-xl space-y-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="semester_id">
                                        Semester
                                    </Label>
                                    <select
                                        id="semester_id"
                                        name="semester_id"
                                        required
                                        defaultValue={classOffering.semester_id}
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

                                <div className="grid gap-2">
                                    <Label htmlFor="section_id">Section</Label>
                                    <select
                                        id="section_id"
                                        name="section_id"
                                        required
                                        defaultValue={classOffering.section_id}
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
                                    <Label htmlFor="subject_id">Subject</Label>
                                    <select
                                        id="subject_id"
                                        name="subject_id"
                                        required
                                        defaultValue={classOffering.subject_id}
                                        className={selectClassName}
                                    >
                                        {subjects.map((subject) => (
                                            <option
                                                key={subject.id}
                                                value={subject.id}
                                            >
                                                {subject.code} — {subject.title}
                                                {subject.is_active
                                                    ? ''
                                                    : ' (inactive)'}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.subject_id} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="teacher_id">
                                        Teacher (optional)
                                    </Label>
                                    <select
                                        id="teacher_id"
                                        name="teacher_id"
                                        defaultValue={
                                            classOffering.teacher_id ?? ''
                                        }
                                        className={selectClassName}
                                    >
                                        <option value="">
                                            Not assigned yet
                                        </option>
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
                                    <InputError message={errors.teacher_id} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="room">
                                        Room (optional)
                                    </Label>
                                    <Input
                                        id="room"
                                        name="room"
                                        autoComplete="off"
                                        defaultValue={classOffering.room ?? ''}
                                    />
                                    <InputError message={errors.room} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="grading_scheme_id">
                                        Grading scheme (optional)
                                    </Label>
                                    <select
                                        id="grading_scheme_id"
                                        name="grading_scheme_id"
                                        defaultValue={
                                            classOffering.grading_scheme_id ??
                                            ''
                                        }
                                        className={selectClassName}
                                    >
                                        <option value="">
                                            Use the default grading scheme
                                        </option>
                                        {gradingSchemes.map((scheme) => (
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
                                    <Label htmlFor="weight_profile_id">
                                        Weight profile (optional)
                                    </Label>
                                    <select
                                        id="weight_profile_id"
                                        name="weight_profile_id"
                                        defaultValue={
                                            classOffering.weight_profile_id ??
                                            ''
                                        }
                                        className={selectClassName}
                                    >
                                        <option value="">
                                            Use the subject's weight profile
                                        </option>
                                        {weightProfiles.map((profile) => (
                                            <option
                                                key={profile.id}
                                                value={profile.id}
                                            >
                                                {profile.name} (
                                                {profile.scheme_name})
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={errors.weight_profile_id}
                                    />
                                </div>

                                <Button
                                    disabled={processing}
                                    data-test="update-class-offering-button"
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
    breadcrumbs: [{ title: 'Class Offerings', href: index() }],
};
