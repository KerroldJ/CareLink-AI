export type TenantSummary = {
    id: number;
    name: string;
    code: string;
    slug?: string;
    is_active?: boolean;
};

export type TenantPrincipalSummary = {
    id: number;
    name: string;
    email: string;
};

export type SchoolLevelOption = {
    value: string;
    label: string;
    short_label: string;
};

export type TenantRecord = {
    id: number;
    name: string;
    code: string;
    school_id_code: string | null;
    slug: string;
    address: string | null;
    municipality: string | null;
    district: string | null;
    school_level: string;
    school_level_label: string;
    contact_email: string | null;
    contact_phone: string | null;
    is_active: boolean;
    users_count: number;
    principals_count: number;
    counselors_count: number;
    advisers_count: number;
    students_count: number;
    principals: TenantPrincipalSummary[];
    created_at: string | null;
};

export type RoleOption = {
    value: string;
    label: string;
    campus_scoped: boolean;
    is_employee?: boolean;
};

export type SectionOption = {
    id: number;
    name: string;
};

export type GradeLevelOption = {
    id: number;
    tenant_id: number;
    name: string;
    sections: SectionOption[];
};

export type SectionRecord = {
    id: number;
    tenant_id: number;
    grade_level_id: number;
    adviser_id: number | null;
    adviser: TenantPrincipalSummary | null;
    name: string;
    students_count: number;
};

export type GradeLevelRecord = {
    id: number;
    tenant_id: number;
    tenant: TenantSummary;
    name: string;
    school_level: string;
    school_level_label: string;
    sort_order: number;
    sections_count: number;
    students_count: number;
    sections: SectionRecord[];
};

export type ManagedUser = {
    id: number;
    tenant_id: number | null;
    tenant: TenantSummary | null;
    name: string;
    email: string;
    student_id_number: string | null;
    employee_id: string | null;
    grade_level_id: number | null;
    section_id: number | null;
    grade_level: string | null;
    section: string | null;
    role: string | null;
    role_label: string;
    is_approved?: boolean;
    email_verified_at: string | null;
    created_at: string | null;
    can_update: boolean;
    can_delete: boolean;
    can_impersonate: boolean;
};

export type TenancyContext = {
    currentTenant: TenantSummary | null;
    canSwitchTenant: boolean;
    campuses: TenantSummary[];
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type User = {
    id: number;
    tenant_id?: number | null;
    tenant?: TenantSummary | null;
    name: string;
    email: string;
    student_id_number?: string | null;
    employee_id?: string | null;
    grade_level?: string | null;
    section?: string | null;
    avatar?: string;
    roles?: string[];
    permissions?: string[];
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

export type ImpersonationState = {
    isImpersonating: boolean;
    impersonator: {
        id: number;
        name: string;
        email: string;
    } | null;
};

export type AuditLogRecord = {
    id: number;
    action: string;
    action_label: string;
    description: string | null;
    auditable_type: string | null;
    auditable_id: string | null;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    metadata: Record<string, unknown> | null;
    ip_address: string | null;
    method: string | null;
    url: string | null;
    created_at: string | null;
    created_at_human: string | null;
    user: {
        id: number;
        name: string;
        email: string;
        role: string | null;
        role_label: string;
    } | null;
    impersonator: {
        id: number;
        name: string;
        email: string;
    } | null;
    tenant: {
        id: number;
        name: string;
        code: string;
    } | null;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
