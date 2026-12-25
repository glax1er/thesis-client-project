import { Form, Head, router } from '@inertiajs/react';
import StatusRuleController, {
    landing as statusColorsLanding,
} from '@/actions/App/Http/Controllers/Admin/StatusRuleController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import SchemeSwitcher from '@/components/scheme-switcher';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit as statusColorsEdit } from '@/routes/admin/status-colors';
import type {
    GradingSchemeOption,
    RulebookSchemeSummary,
    StatusRuleForm,
} from '@/types/grading';

type EditProps = {
    scheme: RulebookSchemeSummary;
    statusRules: StatusRuleForm[];
    schemes: GradingSchemeOption[];
};

export default function Edit({ scheme, statusRules, schemes }: EditProps) {
    return (
        <>
            <Head title={`Status colors — ${scheme.name}`} />

            <div className="page page-sections">
                <div className="space-y-3">
                    <Heading
                        title={scheme.name}
                        description="Status colors — decided on the transmuted term grade."
                    />
                    {scheme.is_default && <Badge>Default</Badge>}
                </div>

                <SchemeSwitcher
                    schemes={schemes}
                    currentSchemeId={scheme.id}
                    onSwitch={(next) =>
                        router.visit(statusColorsEdit(next).url)
                    }
                />

                <section className="space-y-6">
                    <Heading
                        variant="small"
                        title="Color cut-offs"
                        description="Every color must be present, minimums must differ, and the lowest color starts at 0."
                    />
                    <Form
                        {...StatusRuleController.update.form(scheme)}
                        className="panel space-y-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                {statusRules.map((rule, index) => (
                                    <div
                                        key={rule.color}
                                        className="grid grid-cols-2 gap-3"
                                    >
                                        <input
                                            type="hidden"
                                            name={`status_rules[${index}][color]`}
                                            value={rule.color}
                                        />
                                        <div className="grid gap-1">
                                            <Label
                                                htmlFor={`slabel-${rule.color}`}
                                            >
                                                {rule.color} label
                                            </Label>
                                            <Input
                                                id={`slabel-${rule.color}`}
                                                name={`status_rules[${index}][label]`}
                                                required
                                                autoComplete="off"
                                                defaultValue={rule.label}
                                            />
                                            <InputError
                                                message={
                                                    errors[
                                                        `status_rules.${index}.label`
                                                    ]
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-1">
                                            <Label
                                                htmlFor={`smin-${rule.color}`}
                                            >
                                                From grade
                                            </Label>
                                            <Input
                                                id={`smin-${rule.color}`}
                                                name={`status_rules[${index}][min_score]`}
                                                type="number"
                                                step="0.01"
                                                min={0}
                                                max={100}
                                                required
                                                defaultValue={
                                                    rule.min_score ?? ''
                                                }
                                            />
                                            <InputError
                                                message={
                                                    errors[
                                                        `status_rules.${index}.min_score`
                                                    ]
                                                }
                                            />
                                        </div>
                                    </div>
                                ))}

                                <InputError message={errors.status_rules} />

                                <Button
                                    disabled={processing}
                                    data-test="save-status-colors-button"
                                >
                                    Save status colors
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
    breadcrumbs: [{ title: 'Grading Rules', href: statusColorsLanding().url }],
};
