import { Form, Head } from '@inertiajs/react';
import TeacherController from '@/actions/App/Http/Controllers/Admin/TeacherController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/admin/teachers';

export default function Create() {
    return (
        <>
            <Head title="New teacher" />

            <div className="space-y-6 p-4">
                <Heading
                    title="New teacher"
                    description="Creates the teacher profile and their login account together. The username is the employee number in lowercase."
                />

                <Form
                    {...TeacherController.store.form()}
                    className="max-w-xl space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="employee_no">
                                    Employee no.
                                </Label>
                                <Input
                                    id="employee_no"
                                    name="employee_no"
                                    required
                                    autoComplete="off"
                                    placeholder="e.g. T1001"
                                />
                                <InputError message={errors.employee_no} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="full_name">Full name</Label>
                                <Input
                                    id="full_name"
                                    name="full_name"
                                    required
                                    autoComplete="name"
                                />
                                <InputError message={errors.full_name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="contact_no">
                                    Contact no. (optional)
                                </Label>
                                <Input
                                    id="contact_no"
                                    name="contact_no"
                                    autoComplete="tel"
                                />
                                <InputError message={errors.contact_no} />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="password">
                                        Initial password
                                    </Label>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        required
                                        autoComplete="new-password"
                                    />
                                    <InputError message={errors.password} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="password_confirmation">
                                        Confirm password
                                    </Label>
                                    <PasswordInput
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        required
                                        autoComplete="new-password"
                                    />
                                </div>
                            </div>

                            <Button
                                disabled={processing}
                                data-test="create-teacher-button"
                            >
                                Create teacher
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
        { title: 'Teachers', href: index() },
        { title: 'New teacher', href: create() },
    ],
};
