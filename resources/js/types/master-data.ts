export type SchoolYearSummary = {
    id: number;
    name: string;
    is_current: boolean;
};

export type SchoolYearOption = {
    id: number;
    name: string;
};

export type SemesterSummary = {
    id: number;
    school_year_id: number;
    school_year: SchoolYearOption;
    name: string;
    start_date: string | null;
    end_date: string | null;
    is_current: boolean;
};

export type TeacherOption = {
    id: number;
    full_name: string;
    employee_no: string | null;
};

export type SectionSummary = {
    id: number;
    code: string;
    year_level: string | null;
    adviser_id: number | null;
    adviser: TeacherOption | null;
};

export type SubjectSummary = {
    id: number;
    code: string;
    title: string;
    is_active: boolean;
};
