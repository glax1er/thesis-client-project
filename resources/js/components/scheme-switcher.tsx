import { Label } from '@/components/ui/label';
import type { GradingSchemeOption } from '@/types/grading';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

/**
 * Scheme selector for the Grading Rules screens (Steps C/D). Renders
 * nothing when only one scheme exists — with a single scheme there
 * is nothing to switch to.
 */
export default function SchemeSwitcher({
    schemes,
    currentSchemeId,
    onSwitch,
}: {
    schemes: GradingSchemeOption[];
    currentSchemeId: number;
    onSwitch: (scheme: GradingSchemeOption) => void;
}) {
    if (schemes.length <= 1) {
        return null;
    }

    return (
        <div className="grid max-w-xl gap-2">
            <Label htmlFor="switch_scheme">Switch grading scheme</Label>
            <select
                id="switch_scheme"
                value={currentSchemeId}
                onChange={(event) => {
                    const next = schemes.find(
                        (scheme) => scheme.id === Number(event.target.value),
                    );

                    if (next) {
                        onSwitch(next);
                    }
                }}
                className={selectClassName}
            >
                {schemes.map((scheme) => (
                    <option key={scheme.id} value={scheme.id}>
                        {scheme.name}
                        {scheme.is_default ? ' (default)' : ''}
                    </option>
                ))}
            </select>
        </div>
    );
}
