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

export type WeightProfileItem = {
    grade_component_id: number;
    weight: string | null;
};
