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
    strand: string | null;
    adviser_id: number | null;
    adviser: TeacherOption | null;
};

export type SubjectSummary = {
    id: number;
    code: string;
    title: string;
    is_active: boolean;
    weight_profile_id: number | null;
};

export type SemesterOption = {
    id: number;
    name: string;
    school_year_name: string;
    is_current: boolean;
};

export type SectionOption = {
    id: number;
    code: string;
    year_level: string | null;
};

export type SubjectOption = {
    id: number;
    code: string;
    title: string;
    is_active: boolean;
};

export type ClassOfferingSummary = {
    id: number;
    semester_id: number;
    section_id: number;
    subject_id: number;
    teacher_id: number | null;
    room: string | null;
    grading_scheme_id: number | null;
    weight_profile_id: number | null;
    semester: {
        id: number;
        name: string;
        school_year_name: string;
    };
    section: {
        id: number;
        code: string;
    };
    subject: {
        id: number;
        code: string;
        title: string;
    };
    teacher: {
        id: number;
        full_name: string;
    } | null;
};

export type EnrollmentStudentOption = {
    id: number;
    student_no: string;
    first_name: string;
    last_name: string;
    is_active: boolean;
};

export type EnrollmentSummary = {
    id: number;
    student_id: number;
    section_id: number;
    semester_id: number;
    status: string;
    student: {
        id: number;
        student_no: string;
        first_name: string;
        last_name: string;
    };
    section: {
        id: number;
        code: string;
    };
    semester: {
        id: number;
        name: string;
        school_year_name: string;
    };
};
