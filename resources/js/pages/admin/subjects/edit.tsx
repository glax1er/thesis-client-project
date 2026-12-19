import { Form, Head } from '@inertiajs/react';
import SubjectController from '@/actions/App/Http/Controllers/Admin/SubjectController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import { index } from '@/routes/admin/subjects';
import type { WeightProfileOption } from '@/types/grading';
import type { SubjectSummary } from '@/types/master-data';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

type EditProps = {
    subject: SubjectSummary;
    weightProfiles: WeightProfileOption[];
};

export default function Edit({ subject, weightProfiles }: EditProps) {
    return (
        <>
            <Head title={`Edit ${subject.title}`} />

            <div className="space-y-10 p-4">
                <div className="space-y-3">
                    <Heading
                        title={subject.title}
                        description={`Code: ${subject.code}`}
                    />
                    <Badge
                        variant={subject.is_active ? 'default' : 'secondary'}
                    >
                        {subject.is_active ? 'Active' : 'Inactive'}
                    </Badge>
                </div>

                <section className="space-y-6">
                    <Heading variant="small" title="Subject details" />
                    <Form
                        {...SubjectController.update.form(subject)}
                        className="max-w-xl space-y-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="code">Subject code</Label>
                                    <Input
                                        id="code"
                                        name="code"
                                        required
                                        autoComplete="off"
                                        defaultValue={subject.code}
                                    />
                                    <InputError message={errors.code} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="title">Title</Label>
                                    <Input
                                        id="title"
                                        name="title"
                                        required
                                        autoComplete="off"
                                        defaultValue={subject.title}
                                    />
                                    <InputError message={errors.title} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="weight_profile_id">
                                        Default weight profile (optional)
                                    </Label>
                                    <select
                                        id="weight_profile_id"
                                        name="weight_profile_id"
                                        defaultValue={
                                            subject.weight_profile_id ?? ''
                                        }
                                        className={selectClassName}
                                    >
                                        <option value="">None</option>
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
                                    data-test="update-subject-button"
                                >
                                    Save changes
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                <section className="space-y-4">
                    <Heading
                        variant="small"
                        title={
                            subject.is_active
                                ? 'Deactivate subject'
                                : 'Reactivate subject'
                        }
                        description={
                            subject.is_active
                                ? 'Deactivating keeps the subject and its history — it is simply no longer offered. Nothing is deleted.'
                                : 'Reactivating makes the subject available again.'
                        }
                    />

                    {subject.is_active ? (
                        <Dialog>
                            <DialogTrigger asChild>
                                <Button
                                    variant="destructive"
                                    data-test="deactivate-subject-button"
                                >
                                    Deactivate subject
                                </Button>
                            </DialogTrigger>
                            <DialogContent>
                                <DialogTitle>
                                    Deactivate {subject.title}?
                                </DialogTitle>
                                <DialogDescription>
                                    The subject stays on record for past classes
                                    and can be reactivated later.
                                </DialogDescription>
                                <Form
                                    {...SubjectController.deactivate.form(
                                        subject,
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
                                                data-test="confirm-deactivate-subject-button"
                                            >
                                                Deactivate
                                            </Button>
                                        </DialogFooter>
                                    )}
                                </Form>
                            </DialogContent>
                        </Dialog>
                    ) : (
                        <Form
                            {...SubjectController.reactivate.form(subject)}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <Button
                                    disabled={processing}
                                    data-test="reactivate-subject-button"
                                >
                                    Reactivate subject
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
    breadcrumbs: [{ title: 'Subjects', href: index() }],
};
