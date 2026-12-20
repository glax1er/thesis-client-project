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

export type WorksheetHeader = {
    subject: string;
    section: string;
    room: string | null;
    semester: string;
    term: string;
    profile: string | null;
};