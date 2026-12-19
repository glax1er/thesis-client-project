<?php

namespace Database\Seeders;

use App\Models\GradeComponent;
use App\Models\GradeScaleRow;
use App\Models\GradingPeriod;
use App\Models\GradingScheme;
use App\Models\InterventionType;
use App\Models\StatusRule;
use App\Models\WeightProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The Senior High grading rulebook (decisions 11–12): one scheme,
 * "SHS 2026-27", with three terms, the WW/PT/EX components, the DO 015
 * weight profiles, status colors with intervention suggestions, and
 * the adjusted transmutation table.
 *
 * Idempotent by construction (updateOrCreate/sync on the natural
 * keys): running it any number of times creates no duplicates.
 *
 * VERIFY BEFORE PRODUCTION USE: the figures below come from secondary
 * summaries of DO 015 s. 2026 collected during development. The
 * weight profiles must be checked against Table 10 and the
 * transmutation bands against Annex D of the official order; the
 * status color cut-offs and suggestions are ASSUMPTions (see
 * docs/open-questions.md).
 */
class SchemeSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $scheme = $this->scheme();
            $this->periods($scheme);
            $components = $this->components($scheme);
            $this->weightProfiles($scheme, $components);
            $this->statusRules($scheme);
            $this->transmutationRows($scheme);
        });
    }

    private function scheme(): GradingScheme
    {
        $scheme = GradingScheme::updateOrCreate(
            ['name' => 'SHS 2026-27'],
            [
                'passing_grade' => '75.00',
                'decimal_places' => 2,
                'is_default' => true,
                'uses_transmutation' => true,
            ]
        );

        // At most one default scheme (decision 10).
        GradingScheme::query()
            ->where('is_default', true)
            ->whereKeyNot($scheme->id)
            ->update(['is_default' => false]);

        return $scheme;
    }

    private function periods(GradingScheme $scheme): void
    {
        // ASSUMPTION: final_weight null means the final grade is the
        // equal average of the three term grades (decision 12).
        foreach (['Term 1', 'Term 2', 'Term 3'] as $index => $name) {
            GradingPeriod::updateOrCreate(
                ['grading_scheme_id' => $scheme->id, 'name' => $name],
                [
                    'parent_id' => null,
                    'sequence' => $index + 1,
                    'final_weight' => null,
                ]
            );
        }
    }

    /** @return array<string, GradeComponent> components keyed by code */
    private function components(GradingScheme $scheme): array
    {
        $definitions = [
            'WW' => 'Written Works',
            'PT' => 'Performance Tasks',
            'EX' => 'Examinations',
        ];

        $components = [];
        $sequence = 0;

        foreach ($definitions as $code => $name) {
            $components[$code] = GradeComponent::updateOrCreate(
                ['grading_scheme_id' => $scheme->id, 'code' => $code],
                ['name' => $name, 'sequence' => ++$sequence]
            );
        }

        return $components;
    }

    /** @param array<string, GradeComponent> $components */
    private function weightProfiles(GradingScheme $scheme, array $components): void
    {
        // VERIFY weights against DO 015 Table 10 (see class docblock).
        // A profile may omit a component (it simply has no item).
        $definitions = [
            'Core and academic electives' => ['WW' => '20.00', 'PT' => '50.00', 'EX' => '30.00'],
            'Field Exposure, Arts Apprenticeship, Creative Production' => ['WW' => '15.00', 'PT' => '70.00', 'EX' => '15.00'],
            'Arts, Sports, Health and Wellness electives' => ['WW' => '20.00', 'PT' => '60.00', 'EX' => '20.00'],
            'Research electives and Design and Innovation' => ['WW' => '40.00', 'PT' => '60.00'],
            'TechPro electives' => ['WW' => '15.00', 'PT' => '65.00', 'EX' => '20.00'],
            'Work Immersion' => ['WW' => '20.00', 'PT' => '80.00'],
            // ASSUMPTION: DO 8 (2015) SHS weights for Grade 12 learners
            // not yet on Strengthened SHS — confirm against official
            // sources (docs/open-questions.md).
            'Grade 12 not yet on Strengthened SHS (DO 8 2015) core' => ['WW' => '25.00', 'PT' => '50.00', 'EX' => '25.00'],
        ];

        foreach ($definitions as $name => $weights) {
            $profile = WeightProfile::updateOrCreate(
                ['grading_scheme_id' => $scheme->id, 'name' => $name]
            );

            $items = [];

            foreach ($weights as $code => $weight) {
                $items[$components[$code]->id] = ['weight' => $weight];
            }

            $profile->components()->sync($items);
        }
    }

    private function statusRules(GradingScheme $scheme): void
    {
        $interventionTypes = [];

        foreach (['One-on-One Consultation', 'Remedial Classes', 'Parent Conference', 'Reinforcement'] as $name) {
            $interventionTypes[$name] = InterventionType::updateOrCreate(
                ['name' => $name],
                ['description' => null, 'is_active' => true]
            );
        }

        // ASSUMPTION: color cut-offs and per-color suggestions below
        // (docs/open-questions.md). Labels mirror the color names
        // until real labels are confirmed.
        $definitions = [
            'Red' => ['min_score' => '0.00', 'suggestions' => ['One-on-One Consultation', 'Remedial Classes', 'Parent Conference']],
            'Yellow' => ['min_score' => '75.00', 'suggestions' => ['One-on-One Consultation']],
            'Green' => ['min_score' => '85.00', 'suggestions' => ['Reinforcement']],
        ];

        foreach ($definitions as $color => $definition) {
            $rule = StatusRule::updateOrCreate(
                ['grading_scheme_id' => $scheme->id, 'color' => $color],
                ['label' => $color, 'min_score' => $definition['min_score']]
            );

            $rule->interventionTypes()->sync(array_map(
                fn (string $name) => $interventionTypes[$name]->id,
                $definition['suggestions']
            ));
        }
    }

    private function transmutationRows(GradingScheme $scheme): void
    {
        foreach ($this->transmutationBands() as $minScore => $termGrade) {
            GradeScaleRow::updateOrCreate(
                [
                    'grading_scheme_id' => $scheme->id,
                    'type' => GradeScaleRow::TYPE_TRANSMUTATION,
                    'min_score' => $minScore,
                ],
                ['numeric_equivalent' => (string) $termGrade]
            );
        }
    }

    /**
     * The adjusted transmutation bands, derived from the published
     * sample rows — VERIFY AGAINST ANNEX D (see class docblock):
     * - Term grade 60 starts at initial 0.00.
     * - Term grades 61–74: lower bound = ceil(j · 14/3, 2 decimals)
     *   for j = TG − 60 (j = 1 → 4.67, j = 14 → 65.34).
     * - Term grades 75–100: lower bound = 70 + 1.18k for k = TG − 75
     *   (k = 0 → 70.00 → 75; k = 25 → 99.50 → 100).
     * Computed in integer hundredths only — no floats.
     *
     * @return array<string, int> min_score (initial grade) => term grade
     */
    private function transmutationBands(): array
    {
        $bands = ['0.00' => 60];

        for ($j = 1; $j <= 14; $j++) {
            // ceil(j * 1400 / 3) hundredths
            $bands[$this->hundredths(intdiv($j * 1400 + 2, 3))] = 60 + $j;
        }

        for ($k = 0; $k <= 25; $k++) {
            $bands[$this->hundredths(7000 + 118 * $k)] = 75 + $k;
        }

        return $bands;
    }

    private function hundredths(int $value): string
    {
        return sprintf('%d.%02d', intdiv($value, 100), $value % 100);
    }
}
