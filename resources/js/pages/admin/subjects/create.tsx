import { Form, Head } from '@inertiajs/react';
import SubjectController from '@/actions/App/Http/Controllers/Admin/SubjectController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/admin/subjects';

export default function Create() {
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
