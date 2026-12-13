import { Form, Head, usePage } from '@inertiajs/react';
import TeacherController from '@/actions/App/Http/Controllers/Admin/TeacherController';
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
import { index } from '@/routes/admin/teachers';
import type { Auth } from '@/types';
import type { TeacherSummary } from '@/types/teacher';

type PageProps = {
    auth: Auth;
};

export default function Edit({ teacher }: { teacher: TeacherSummary }) {
    const { auth } = usePage<PageProps>().props;
    const isSelf = auth.user.id === teacher.user.id;

    return (
        <>
            <Head title={`Edit ${teacher.full_name}`} />

            <div className="space-y-10 p-4">
                <div className="space-y-3">
                    <Heading
                        title={teacher.full_name}
                        description={`Username: ${teacher.user.username}`}
                    />
                    <div className="flex gap-2">
                        <Badge
                            variant={
                                teacher.is_active ? 'default' : 'secondary'
                            }
                        >
                            Profile: {teacher.is_active ? 'Active' : 'Inactive'}
                        </Badge>
                        <Badge
                            variant={
                                teacher.user.is_active ? 'default' : 'secondary'
                            }
                        >
                            Login:{' '}
                            {teacher.user.is_active ? 'Active' : 'Inactive'}
                        </Badge>
                    </div>
                </div>

                <section className="space-y-6">
                    <Heading
                        variant="small"
                        title="Teacher details"
                        description="Changing the employee number also changes the teacher's username."
                    />
                    <Form
                        {...TeacherController.update.form(teacher)}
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
                                        defaultValue={teacher.employee_no ?? ''}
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
                                        defaultValue={teacher.full_name}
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
                                        defaultValue={teacher.contact_no ?? ''}
                                    />
                                    <InputError message={errors.contact_no} />
                                </div>

                                <Button
                                    disabled={processing}
                                    data-test="update-teacher-button"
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
                        description="Set a new password for this teacher's login account."
                    />
                    <Form
                        {...TeacherController.resetPassword.form(teacher)}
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
                            teacher.is_active
                                ? 'Deactivate teacher'
                                : 'Reactivate teacher'
                        }
                        description={
                            teacher.is_active
                                ? 'Deactivating also disables the login account. Records are kept — nothing is deleted.'
                                : 'Reactivating also re-enables the login account.'
                        }
                    />

                    {teacher.is_active ? (
                        isSelf ? (
                            <p className="text-sm text-muted-foreground">
                                You cannot deactivate your own account.
                            </p>
                        ) : (
                            <Dialog>
                                <DialogTrigger asChild>
                                    <Button
                                        variant="destructive"
                                        data-test="deactivate-teacher-button"
                                    >
                                        Deactivate teacher
                                    </Button>
                                </DialogTrigger>
                                <DialogContent>
                                    <DialogTitle>
                                        Deactivate {teacher.full_name}?
                                    </DialogTitle>
                                    <DialogDescription>
                                        This disables their login immediately.
                                        Their profile and history are kept and
                                        can be reactivated later.
                                    </DialogDescription>
                                    <Form
                                        {...TeacherController.deactivate.form(
                                            teacher,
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
                                                    data-test="confirm-deactivate-teacher-button"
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
                            {...TeacherController.reactivate.form(teacher)}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <Button
                                    disabled={processing}
                                    data-test="reactivate-teacher-button"
                                >
                                    Reactivate teacher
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
    breadcrumbs: [{ title: 'Teachers', href: index() }],
};
