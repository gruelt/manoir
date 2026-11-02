export type AdminMenuEntry = {
    title: string;
    href: string;
    icon: string;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        links: PaginationLink[];
    };
};

export type Role = {
    id: number;
    name: string;
    description: string | null;
    active: boolean;
    assignments_count?: number;
    created_at: string | null;
    updated_at: string | null;
};

export type UserSummary = {
    id: number;
    name: string;
    email: string;
};

export type RoleAssignment = {
    id: number;
    user_id: number;
    role_id: number;
    game_id: number | null;
    global: boolean;
    user?: UserSummary;
    role?: Role;
    created_at: string | null;
};

export type CrudOption = {
    value: string | number;
    label: string;
    group?: number;
};

export type CrudField = {
    name: string;
    label: string;
    type:
        | 'text'
        | 'textarea'
        | 'number'
        | 'boolean'
        | 'select'
        | 'json'
        | 'relation'
        | 'readonly';
    list: boolean;
    options?: CrudOption[];
};

export type CrudAction = { label: string; href: string; download: boolean };

export type CrudMeta = {
    title: string;
    singular: string;
    base: string;
    fields: CrudField[];
    actions: CrudAction[];
    readonly?: boolean;
};

export type CrudItem = { id: number; [key: string]: unknown };
