export type TermStatus = 'not_started' | 'draft' | 'submitted' | 'approved';

export type SubjectLoadTerm = {
    id: number;
    name: string;
    status: TermStatus;
};

export type SubjectLoadClass = {
    id: number;
    subject_code: string;
    subject_title: string;
    section: string;
    room: string | null;
    student_count: number;
    summary_url: string;
    attendance_url: string;
    terms: SubjectLoadTerm[];
};

export type SemesterOption = {
    id: number;
    label: string;
    is_current: boolean;
};
