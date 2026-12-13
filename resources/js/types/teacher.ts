export type TeacherSummary = {
    id: number;
    employee_no: string | null;
    full_name: string;
    contact_no: string | null;
    is_active: boolean;
    user: {
        id: number;
        username: string;
        name: string;
        is_active: boolean;
        role: string;
    };
};
