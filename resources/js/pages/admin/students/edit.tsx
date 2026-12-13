import { Form, Head, usePage } from '@inertiajs/react';
import StudentController from '@/actions/App/Http/Controllers/Admin/StudentController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin/students';
import type { Auth } from '@/types';
import type { StudentSummary } from '@/types/student';

type PageProps = {
    auth: Auth;
};

export default function Edit({ student }: { student: StudentSummary }) {
    const { auth } = usePage<PageProps>().props;
    const isSelf = auth.user.id === student.user.id;

    return (
        <>
            <Head title={`Edit ${student.first_name} ${student.last_name}`} />

            <div className="space-y-10 p-4">
                <div className="space-y-3">
                    <Heading
                        title={`${student.first_name} ${student.last_name}`}
                        description={`Username: ${student.user.username}`}
                    />
                    <div className="flex gap-2">
                        <Badge
                            variant={
                                student.is_active ? 'default' : 'secondary'
                            }
                        >
                            Profile: {student.is_active ? 'Active' : 'Inactive'}
                        </Badge>
                        <Badge
                            variant={
                                student.user.is_active ? 'default' : 'secondary'
                            }
                        >
                            Login:{' '}
                            {student.user.is_active ? 'Active' : 'Inactive'}
                        </Badge>
                    </div>
                </div>

                <section className="space-y-6">
                    <Heading
                        variant="small"
                        title="Student details"
                        description="Changing the student number also changes the student's username."
                    />
                    <Form
                        {...StudentController.update.form(student)}
                        className="max-w-xl space-y-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="student_no">
                                        Student no.
                                    </Label>
                                    <Input
                                        id="student_no"
                                        name="student_no"
                                        required
                                        autoComplete="off"
                                        defaultValue={student.student_no}
                                    />
                                    <InputError message={errors.student_no} />
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="first_name">
                                            First name
                                        </Label>
                                        <Input
                                            id="first_name"
                                            name="first_name"
                                            required
                                            autoComplete="given-name"
                                            defaultValue={student.first_name}
                                        />
                                        <InputError
                                            message={errors.first_name}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="last_name">
                                            Last name
                                        </Label>
                                        <Input
                                            id="last_name"
                                            name="last_name"
                                            required
                                            autoComplete="family-name"
                                            defaultValue={student.last_name}
                                        />
                                        <InputError
                                            message={errors.last_name}
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="contact_no">
                                        Contact no. (optional)
                                    </Label>
                                    <Input
                                        id="contact_no"
                                        name="contact_no"
                                        autoComplete="tel"
                                        defaultValue={student.contact_no ?? ''}
                                    />
                                    <InputError message={errors.contact_no} />
                                </div>

                                <Button
                                    disabled={processing}
                                    data-test="update-student-button"
                                >
                                    Save changes
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                <section className="space-y-6">
                    <Heading
                        variant="small"
                        title="Reset password"
                        description="Set a new password for this student's login account."
                    />
                    <Form
                        {...StudentController.resetPassword.form(student)}
                        className="max-w-xl space-y-6"
                        resetOnSuccess
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="password">
                                            New password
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
                                            Confirm new password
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
                                    variant="outline"
                                    data-test="reset-password-button"
                                >
                                    Reset password
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                <section className="space-y-4">
                    <Heading
                        variant="small"
                        title={
                            student.is_active
                                ? 'Deactivate student'
                                : 'Reactivate student'
                        }
                        description={
                            student.is_active
                                ? 'Deactivating also disables the login account. Records are kept — nothing is deleted.'
                                : 'Reactivating also re-enables the login account.'
                        }
                    />

                    {student.is_active ? (
                        isSelf ? (
                            <p className="text-sm text-muted-foreground">
                                You cannot deactivate your own account.
                            </p>
                        ) : (
                            <Dialog>
                                <DialogTrigger asChild>
                                    <Button
                                        variant="destructive"
                                        data-test="deactivate-student-button"
                                    >
                                        Deactivate student
                                    </Button>
                                </DialogTrigger>
                                <DialogContent>
                                    <DialogTitle>
                                        Deactivate {student.first_name}{' '}
                                        {student.last_name}?
                                    </DialogTitle>
                                    <DialogDescription>
                                        This disables their login immediately.
                                        Their profile and history are kept and
                                        can be reactivated later.
                                    </DialogDescription>
                                    <Form
                                        {...StudentController.deactivate.form(
                                            student,
                                        )}
                                        options={{ preserveScroll: true }}
                                    >
                                        {({ processing }) => (
                                            <DialogFooter className="gap-2">
                                                <DialogClose asChild>
                                                    <Button variant="secondary">
                                                        Cancel
                                                    </Button>
                                                </DialogClose>
                                                <Button
                                                    variant="destructive"
                                                    disabled={processing}
                                                    type="submit"
                                                    data-test="confirm-deactivate-student-button"
                                                >
                                                    Deactivate
                                                </Button>
                                            </DialogFooter>
                                        )}
                                    </Form>
                                </DialogContent>
                            </Dialog>
                        )
                    ) : (
                        <Form
                            {...StudentController.reactivate.form(student)}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <Button
                                    disabled={processing}
                                    data-test="reactivate-student-button"
                                >
                                    Reactivate student
                                </Button>
                            )}
                        </Form>
                    )}
                </section>
            </div>
        </>
    );
}

Edit.layout = {
    breadcrumbs: [{ title: 'Students', href: index() }],
};
