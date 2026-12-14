export type GradingSchemeSummary = {
    id: number;
    name: string;
    passing_grade: string;
    decimal_places: number;
    is_default: boolean;
};

export type GradingSchemeOption = {
    id: number;
    name: string;
    is_default: boolean;
};

export type GradingPeriodSummary = {
    id: number;
    grading_scheme_id: number;
    parent_id: number | null;
    name: string;
    sequence: number;
    final_weight: string | null;
    scheme_name: string;
    parent_name: string | null;
    depth: number;
};

export type GradingPeriodForm = {
    id: number;
    grading_scheme_id: number;
    parent_id: number | null;
    name: string;
    sequence: number;
    final_weight: string | null;
    scheme_name: string;
};

export type GradingPeriodOption = {
    id: number;
    grading_scheme_id: number;
    parent_id: number | null;
    name: string;
    sequence: number;
};

export type GradeComponentSummary = {
    id: number;
    grading_scheme_id: number;
    code: string;
    name: string;
    sequence: number;
    scheme_name: string;
};

export type GradeComponentOption = {
    id: number;
    grading_scheme_id: number;
    code: string;
    name: string;
    sequence: number;
};

export type WeightProfileSummary = {
    id: number;
    grading_scheme_id: number;
    name: string;
    scheme_name: string;
    items_count: number;
};

export type WeightProfileOption = {
    id: number;
    name: string;
    grading_scheme_id: number;
    scheme_name: string;
};

export type WeightProfileForm = {
    id: number;
    grading_scheme_id: number;
    name: string;
    items: WeightProfileItem[];
};

export type RulebookSchemeSummary = {
    id: number;
    name: string;
    is_default: boolean;
};

export type GradeScaleSchemeForm = RulebookSchemeSummary & {
    uses_transmutation: boolean;
    passing_grade: string;
};

export type TransmutationRowForm = {
    id: number;
    min_score: string;
    numeric_equivalent: string | null;
};

export type DescriptorRowForm = {
    id: number;
    min_score: string;
    descriptive_equivalent: string | null;
};

export type StatusRuleForm = {
    color: string;
    label: string;
    min_score: string | null;
};

export type InterventionTypeSummary = {
    id: number;
    name: string;
    description: string | null;
    is_active: boolean;
};

export type InterventionTypeOption = {
    id: number;
    name: string;
};

export type InterventionStatusRule = {
    id: number;
    color: string;
    label: string;
    suggestion_ids: number[];
};

export type WeightProfileItem = {
    grade_component_id: number;
    weight: string | null;
};
