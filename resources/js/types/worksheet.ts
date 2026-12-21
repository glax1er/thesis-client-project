export type WorksheetColumn = {
    id: number;
    title: string;
    given_on: string | null;
    max_score: string | null;
    has_scores: boolean;
    url: string;
};

export type WorksheetComponent = {
    id: number;
    code: string;
    name: string;
    weight: number;
    columns: WorksheetColumn[];
};

export type WorksheetStudent = {
    enrollment_id: number;
    student_no: string;
    name: string;
};

export type WorksheetScore = {
    raw_score: string | null;
    is_missing: boolean;
};

export type WorksheetResult = {
    enrollment_id: number;
    initial_grade: string | null;
    term_grade: string | null;
    status_color: 'green' | 'yellow' | 'red' | null;
    status_label: string | null;
    is_complete: boolean;
};

export type WorksheetInterventionData = {
    period_grade_id: number;
    suggestions: { id: number; name: string }[];
    selected: { intervention_type_id: number; name: string; remarks: string | null }[];
};

export type WorksheetHeader = {
    subject: string;
    section: string;
    room: string | null;
    semester: string;
    term: string;
    profile: string | null;
};
