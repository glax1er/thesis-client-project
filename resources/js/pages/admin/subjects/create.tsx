import { Form, Head } from '@inertiajs/react';
import SubjectController from '@/actions/App/Http/Controllers/Admin/SubjectController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/admin/subjects';
import type { WeightProfileOption } from '@/types/grading';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

export default function Create({
    weightProfiles,
}: {
    weightProfiles: WeightProfileOption[];
}) {
    return (
        <>
            <Head title="New subject" />

            <div className="space-y-6 p-4">
                <Heading
                    title="New subject"
                    description="New subjects start out active."
                />

                <Form
                    {...SubjectController.store.form()}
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
                                    placeholder="e.g. MATH7"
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
                                    placeholder="e.g. Mathematics 7"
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
                                    defaultValue=""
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
                                data-test="create-subject-button"
                            >
                                Create subject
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
        { title: 'Subjects', href: index() },
        { title: 'New subject', href: create() },
    ],
};
