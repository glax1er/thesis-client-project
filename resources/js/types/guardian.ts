export type GuardianSummary = {
    id: number;
    full_name: string;
    contact_no: string | null;
    is_active: boolean;
    students_count: number;
    user: {
        id: number;
        username: string;
        name: string;
        is_active: boolean;
        role: string;
    };
};

export type LinkedStudent = {
    id: number;
    student_no: string;
    first_name: string;
    last_name: string;
    is_active: boolean;
    relationship: string | null;
};

export type StudentOption = Omit<LinkedStudent, 'relationship'>;
