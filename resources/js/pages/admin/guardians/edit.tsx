import { Form, Head, usePage } from '@inertiajs/react';
import GuardianController from '@/actions/App/Http/Controllers/Admin/GuardianController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import StatusBadge from '@/components/status-badge';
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
import { index } from '@/routes/admin/guardians';
import type { Auth } from '@/types';
import type {
    GuardianSummary,
    LinkedStudent,
    StudentOption,
} from '@/types/guardian';

type PageProps = {
    auth: Auth;
};

type EditProps = {
    guardian: GuardianSummary;
    linked_students: LinkedStudent[];
    available_students: StudentOption[];
};

export default function Edit({
    guardian,
    linked_students,
    available_students,
}: EditProps) {
    const { auth } = usePage<PageProps>().props;
    const isSelf = auth.user.id === guardian.user.id;

    return (
        <>
            <Head title={`Edit ${guardian.full_name}`} />

            <div className="page page-sections">
                <div className="space-y-3">
                    <Heading
                        title={guardian.full_name}
                        description={`Username: ${guardian.user.username}`}
                    />
                    <div className="flex flex-wrap gap-4">
                        <span className="flex items-center gap-2 text-sm">
                            Profile <StatusBadge active={guardian.is_active} />
                        </span>
                        <span className="flex items-center gap-2 text-sm">
                            Login{' '}
                            <StatusBadge active={guardian.user.is_active} />
                        </span>
                    </div>
                </div>

                <section className="space-y-6">
                    <Heading
                        variant="small"
                        title="Guardian details"
                        description="Changing the username changes how this guardian signs in."
                    />
                    <Form
                        {...GuardianController.update.form(guardian)}
                        className="panel space-y-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="username">Username</Label>
                                    <Input
                                        id="username"
                                        name="username"
                                        required
                                        autoComplete="off"
                                        defaultValue={guardian.user.username}
                                    />
                                    <InputError message={errors.username} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="full_name">Full name</Label>
                                    <Input
                                        id="full_name"
                                        name="full_name"
                                        required
                                        autoComplete="name"
                                        defaultValue={guardian.full_name}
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
                                        defaultValue={guardian.contact_no ?? ''}
                                    />
                                    <InputError message={errors.contact_no} />
                                </div>

                                <Button
                                    disabled={processing}
                                    data-test="update-guardian-button"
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
                        title="Linked students"
                        description="Students this guardian can see. Unlinking only removes the link — the student and guardian records are kept."
                    />

                    {linked_students.length === 0 ? (
                        <p className="empty-state">No students linked yet.</p>
                    ) : (
                        <div className="table-wrap max-w-2xl">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Student no.</th>
                                        <th>Name</th>
                                        <th>Relationship</th>
                                        <th>
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {linked_students.map((student) => (
                                        <tr key={student.id}>
                                            <td>{student.student_no}</td>
                                            <td>
                                                {student.first_name}{' '}
                                                {student.last_name}
                                            </td>
                                            <td>
                                                {student.relationship ?? '—'}
                                            </td>
                                            <td className="text-right">
                                                <Dialog>
                                                    <DialogTrigger asChild>
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            data-test={`unlink-student-${student.id}-button`}
                                                        >
                                                            Unlink
                                                        </Button>
                                                    </DialogTrigger>
                                                    <DialogContent>
                                                        <DialogTitle>
                                                            Unlink{' '}
                                                            {student.first_name}{' '}
                                                            {student.last_name}?
                                                        </DialogTitle>
                                                        <DialogDescription>
                                                            This guardian will
                                                            no longer see this
                                                            student. Neither
                                                            record is deleted.
                                                        </DialogDescription>
                                                        <Form
                                                            {...GuardianController.unlinkStudent.form(
                                                                [
                                                                    guardian,
                                                                    student,
                                                                ],
                                                            )}
                                                            options={{
                                                                preserveScroll: true,
                                                            }}
                                                        >
                                                            {({
                                                                processing,
                                                            }) => (
                                                                <DialogFooter className="gap-2">
                                                                    <DialogClose
                                                                        asChild
                                                                    >
                                                                        <Button variant="secondary">
                                                                            Cancel
                                                                        </Button>
                                                                    </DialogClose>
                                                                    <Button
                                                                        variant="destructive"
                                                                        disabled={
                                                                            processing
                                                                        }
                                                                        type="submit"
                                                                        data-test={`confirm-unlink-student-${student.id}-button`}
                                                                    >
                                                                        Unlink
                                                                    </Button>
                                                                </DialogFooter>
                                                            )}
                                                        </Form>
                                                    </DialogContent>
                                                </Dialog>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {available_students.length === 0 ? (
                        <p className="empty-state">
                            Every student is already linked to this guardian.
                        </p>
                    ) : (
                        <Form
                            {...GuardianController.linkStudent.form(guardian)}
                            className="panel space-y-4"
                            resetOnSuccess
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="student_id">
                                                Student
                                            </Label>
                                            <select
                                                id="student_id"
                                                name="student_id"
                                                required
                                                defaultValue=""
                                                className="form-select"
                                            >
                                                <option value="" disabled>
                                                    Select a student…
                                                </option>
                                                {available_students.map(
                                                    (student) => (
                                                        <option
                                                            key={student.id}
                                                            value={student.id}
                                                        >
                                                            {student.last_name},{' '}
                                                            {student.first_name}{' '}
                                                            (
                                                            {student.student_no}
                                                            )
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                            <InputError
                                                message={errors.student_id}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="relationship">
                                                Relationship (optional)
                                            </Label>
                                            <Input
                                                id="relationship"
                                                name="relationship"
                                                placeholder="e.g. Mother"
                                                autoComplete="off"
                                            />
                                            <InputError
                                                message={errors.relationship}
                                            />
                                        </div>
                                    </div>

                                    <Button
                                        disabled={processing}
                                        variant="outline"
                                        data-test="link-student-button"
                                    >
                                        Link student
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                </section>

                <section className="space-y-6">
                    <Heading
                        variant="small"
                        title="Reset password"
                        description="Set a new password for this guardian's login account."
                    />
                    <Form
                        {...GuardianController.resetPassword.form(guardian)}
                        className="panel space-y-5"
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
                            guardian.is_active
                                ? 'Deactivate guardian'
                                : 'Reactivate guardian'
                        }
                        description={
                            guardian.is_active
                                ? 'Deactivating also disables the login account. Records are kept — nothing is deleted.'
                                : 'Reactivating also re-enables the login account.'
                        }
                    />

                    {guardian.is_active ? (
                        isSelf ? (
                            <p className="text-sm text-muted-foreground">
                                You cannot deactivate your own account.
                            </p>
                        ) : (
                            <Dialog>
                                <DialogTrigger asChild>
                                    <Button
                                        variant="destructive"
                                        data-test="deactivate-guardian-button"
                                    >
                                        Deactivate guardian
                                    </Button>
                                </DialogTrigger>
                                <DialogContent>
                                    <DialogTitle>
                                        Deactivate {guardian.full_name}?
                                    </DialogTitle>
                                    <DialogDescription>
                                        This disables their login immediately.
                                        Their profile and history are kept and
                                        can be reactivated later.
                                    </DialogDescription>
                                    <Form
                                        {...GuardianController.deactivate.form(
                                            guardian,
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
                                                    data-test="confirm-deactivate-guardian-button"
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
                            {...GuardianController.reactivate.form(guardian)}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <Button
                                    disabled={processing}
                                    data-test="reactivate-guardian-button"
                                >
                                    Reactivate guardian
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
    breadcrumbs: [{ title: 'Guardians', href: index() }],
};
