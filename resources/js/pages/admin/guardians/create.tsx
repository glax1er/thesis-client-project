import { Form, Head } from '@inertiajs/react';
import GuardianController from '@/actions/App/Http/Controllers/Admin/GuardianController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/admin/guardians';

export default function Create() {
    return (
        <>
            <Head title="New guardian" />

            <div className="space-y-6 p-4">
                <Heading
                    title="New guardian"
                    description="Creates the guardian profile and their login account together. Students are linked afterwards from the guardian's edit page."
                />

                <Form
                    {...GuardianController.store.form()}
                    className="max-w-xl space-y-6"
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
                                    placeholder="e.g. maria.santos"
                                />
                                <InputError message={errors.username} />
                                <p className="text-sm text-muted-foreground">
                                    The guardian signs in with this username
                                    (stored in lowercase).
                                </p>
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
                                data-test="create-guardian-button"
                            >
                                Create guardian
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
        { title: 'Guardians', href: index() },
        { title: 'New guardian', href: create() },
    ],
};
