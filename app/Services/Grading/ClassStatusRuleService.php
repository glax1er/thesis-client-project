<?php

namespace App\Services\Grading;

use App\Models\ClassOffering;
use App\Models\ClassStatusRule;
use Illuminate\Support\Facades\DB;

class ClassStatusRuleService
{
    public function saveOverride(ClassOffering $classOffering, bool $useSchemeDefaults, array $rows): void
    {
        DB::transaction(function () use ($classOffering, $useSchemeDefaults, $rows) {
            $classOffering->statusRuleOverrides()->get()->each->delete();

            if ($useSchemeDefaults) {
                return;
            }

            foreach ($rows as $row) {
                ClassStatusRule::create([
                    'class_offering_id' => $classOffering->id,
                    'color' => $row['color'],
                    'label' => $row['label'],
                    'min_score' => $row['min_score'],
                ]);
            }
        });
    }
}
