export type Translations = Record<string, unknown>;

export type NavItem = {
    label: string;
    icon: string;
    href: string;
    active: boolean;
};

export type NavSection = {
    title: string | null;
    items: NavItem[];
};

export type BellNotification = {
    id: string;
    title: string;
    createdAt: string | null;
    readAt: string | null;
    href: string;
    readUrl: string;
};

export type SharedProps = {
    organization: { name: string; shortName: string; logoUrl: string | null; primaryColor: string | null; primaryForeground: string | null };
    auth: { user: { name: string; username: string; initials: string; avatarUrl: string | null } | null };
    navigation: NavSection[];
    notifications: { unread: number; label: string; recent: BellNotification[]; readAllUrl: string };
    accountUrls: { logout: string; passwordEdit: string; profile: string; notifications: string };
    flash: { status: string | null; error: string | null };
    translations: Translations;
    pageTranslations?: Translations;
    errors: Record<string, string>;
    [key: string]: unknown;
};
export type Option = { value: string; label: string; depth?: number };

export type StatusValue = { value: string; label: string; tone: string };

export type Score = { score: number; level: string; color: string; textColor: string };

export type MatrixScale = { value: number; label: string; description?: string | null };

export type MatrixData = {
    name: string;
    likelihoods: MatrixScale[];
    impacts: MatrixScale[];
    cells: Record<string, Score>;
};

export type WorkflowData = {
    url: string;
    approverName: string;
    actions: Array<'submit' | 'approve' | 'return' | 'reject' | 'revise'>;
    isOwnSubmission: boolean;
    history: Array<{ id: number; action: StatusValue; user: string; at: string; comment: string | null }>;
};

export type AttachmentsData = {
    title: string;
    help: string;
    canManage: boolean;
    max: number;
    accept: string;
    uploadUrl: string;
    items: Array<{ id: number; name: string; size: string; uploader: string; at: string; downloadUrl: string; deleteUrl: string | null }>;
};

export type TreatmentRow = {
    id: number;
    href: string;
    riskCode: string | null;
    actionPlan: string;
    response: string;
    pic: string | null;
    dueDate: string | null;
    progress: string | null;
    status: StatusValue;
    monitoring: StatusValue | null;
};

export type KriRow = {
    id: number;
    href: string;
    riskCode: string;
    riskHref: string;
    name: string;
    code: string;
    unit: string;
    frequency: string;
    latestValue: string | null;
    latestPeriod: string | null;
    signal: StatusValue | null;
    status: StatusValue;
};

export type IncidentRow = {
    id: number;
    href: string;
    code: string;
    occurredAt: string;
    title: string;
    netLoss: string;
    status: StatusValue;
    unit?: string;
    type?: string;
    escalated?: boolean;
};