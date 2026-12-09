import {
    CircleHelp,
    ClipboardCheck,
    Database,
    FileChartColumn,
    Gauge,
    History,
    Inbox,
    LayoutDashboard,
    ListChecks,
    Settings,
    ShieldAlert,
    Siren,
    UserCheck,
    Users,
    type LucideIcon,
} from 'lucide-react';

// Nama ikon dari config/navigation.php (format kebab-case Lucide).
const icons: Record<string, LucideIcon> = {
    'clipboard-check': ClipboardCheck,
    database: Database,
    'file-chart-column': FileChartColumn,
    gauge: Gauge,
    history: History,
    inbox: Inbox,
    'layout-dashboard': LayoutDashboard,
    'list-checks': ListChecks,
    settings: Settings,
    'shield-alert': ShieldAlert,
    siren: Siren,
    'user-check': UserCheck,
    users: Users,
};

export function NavIcon({ name }: { name: string }) {
    const Icon = icons[name] ?? CircleHelp;
    return <Icon aria-hidden="true" />;
}