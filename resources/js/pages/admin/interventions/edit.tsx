import { Form, Head, router } from '@inertiajs/react';
import InterventionController, {
    landing as interventionsLanding,
} from '@/actions/App/Http/Controllers/Admin/InterventionController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import SchemeSwitcher from '@/components/scheme-switcher';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit as interventionsEdit } from '@/routes/admin/interventions';
import type {
    GradingSchemeOption,
    InterventionStatusRule,
    InterventionTypeOption,
    InterventionTypeSummary,
    RulebookSchemeSummary,
} from '@/types/grading';

type EditProps = {
    scheme: RulebookSchemeSummary;
    types: InterventionTypeSummary[];
    activeTypes: InterventionTypeOption[];
    statusRules: InterventionStatusRule[];
    schemes: GradingSchemeOption[];
};

export default function Edit({
    scheme,
    types,
    activeTypes,
    statusRules,
    schemes,
}: EditProps) {
    return (
        <>
            <Head title={`Interventions — ${scheme.name}`} />

            <div className="space-y-10 p-4">
                <div className="space-y-3">
                    <Heading
                        title={scheme.name}
                        description="Interventions — suggested help per status color, and the types themselves."
                    />
                    {scheme.is_default && <Badge>Default</Badge>}
                </div>

                <SchemeSwitcher
                    schemes={schemes}
                    currentSchemeId={scheme.id}
                    onSwitch={(next) =>
                        router.visit(interventionsEdit(next).url)
                    }
                />

                <section className="space-y-6">
                    <Heading
                        variant="small"
                        title="Suggestions by status color"
                        description="Tick the interventions suggested for learners who land on each color. Inactive types cannot be suggested."
                    />
                    <Form
                        {...InterventionController.updateSuggestions.form(
                            scheme,
                        )}
                        className="max-w-xl space-y-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                {statusRules.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        This scheme has no status colors yet —
                                        set them up under Status Colors first.
                                    </p>
                                ) : activeTypes.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        No active intervention types yet —
                                        create one below.
                                    </p>
                                ) : (
                                    statusRules.map((rule) => (
                                        <div
                                            key={rule.id}
                                            className="space-y-2"
                                        >
                                            <p className="text-sm font-medium">
                                                {rule.color} — {rule.label}
                                            </p>
                                            <div className="space-y-2 pl-4">
                                                {activeTypes.map((type) => (
                                                    <div
                                                        key={type.id}
                                                        className="flex items-center space-x-3"
                                                    >
                                                        <Checkbox
                                                            id={`suggest-${rule.id}-${type.id}`}
                                                            name={`suggestions[${rule.id}][]`}
                                                            value={type.id}
                                                            defaultChecked={rule.suggestion_ids.includes(
                                                                type.id,
                                                            )}
                                                        />
                                                        <Label
                                                            htmlFor={`suggest-${rule.id}-${type.id}`}
                                                        >
                                                            {type.name}
                                                        </Label>
                                                    </div>
                                                ))}
                                            </div>
                                        </div>
                                    ))
                                )}

                                <InputError message={errors.suggestions} />

                                <Button
                                    disabled={processing}
                                    data-test="save-suggestions-button"
                                >
                                    Save suggestions
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                <section className="space-y-6">
                    <Heading
                        variant="small"
                        title="Intervention types"
                        description="The shared list of interventions. Deactivating a type keeps it on record but removes it from the suggestions above."
                    />

                    <Form
                        {...InterventionController.store.form()}
                        className="max-w-xl space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="new_type_name">
                                        New type name
                                    </Label>
                                    <Input
                                        id="new_type_name"
                                        name="name"
                                        required
                                        autoComplete="off"
                                        placeholder="e.g. Peer Tutoring"
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="new_type_description">
                                        Description (optional)
                                    </Label>
                                    <Input
                                        id="new_type_description"
                                        name="description"
                                        autoComplete="off"
                                    />
                                    <InputError message={errors.description} />
                                </div>
                                <Button
                                    disabled={processing}
                                    data-test="create-intervention-type-button"
                                >
                                    Create type
                                </Button>
                            </>
                        )}
                    </Form>

                    <div className="space-y-6">
                        {types.map((type) => (
                            <Form
                                key={type.id}
                                {...InterventionController.updateType.form(
                                    type,
                                )}
                                className="max-w-xl space-y-4 border-t pt-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label
                                                htmlFor={`type-name-${type.id}`}
                                            >
                                                Name
                                            </Label>
                                            <Input
                                                id={`type-name-${type.id}`}
                                                name="name"
                                                required
                                                autoComplete="off"
                                                defaultValue={type.name}
                                            />
                                            <InputError message={errors.name} />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label
                                                htmlFor={`type-desc-${type.id}`}
                                            >
                                                Description (optional)
                                            </Label>
                                            <Input
                                                id={`type-desc-${type.id}`}
                                                name="description"
                                                autoComplete="off"
                                                defaultValue={
                                                    type.description ?? ''
                                                }
                                            />
                                            <InputError
                                                message={errors.description}
                                            />
                                        </div>
                                        <div className="flex items-center space-x-3">
                                            <Checkbox
                                                id={`type-active-${type.id}`}
                                                name="is_active"
                                                value="1"
                                                defaultChecked={type.is_active}
                                            />
                                            <Label
                                                htmlFor={`type-active-${type.id}`}
                                            >
                                                Active (can be suggested)
                                            </Label>
                                            <InputError
                                                message={errors.is_active}
                                            />
                                        </div>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            disabled={processing}
                                            data-test={`update-intervention-type-${type.id}-button`}
                                        >
                                            Save type
                                        </Button>
                                    </>
                                )}
                            </Form>
                        ))}
                    </div>
                </section>
            </div>
        </>
    );
}

Edit.layout = {
    breadcrumbs: [{ title: 'Grading Rules', href: interventionsLanding().url }],
};
