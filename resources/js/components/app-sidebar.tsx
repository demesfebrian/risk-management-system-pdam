import { Link, usePage } from '@inertiajs/react';
import { ChevronsUpDown } from 'lucide-react';
import { NavIcon } from '@/components/nav-icon';
import { UserMenuItems } from '@/components/user-menu';
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { UserAvatar } from '@/components/user-avatar';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarRail,
} from '@/components/ui/sidebar';
import { useTranslation } from '@/hooks/use-translation';
import type { SharedProps } from '@/types';

export function AppSidebar() {
    const { navigation, organization, auth } = usePage<SharedProps>().props;
    const { t } = useTranslation();

    return (
        <Sidebar collapsible="icon" aria-label={t('app.nav.main')}>
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild tooltip={organization.name}>
                            <Link href={navigation[0]?.items[0]?.href ?? '/'}>
                                {organization.logoUrl ? (
                                    <img src={organization.logoUrl} alt="" className="size-8 shrink-0 rounded-lg bg-white object-contain" />
                                ) : (
                                    <span className="flex aspect-square size-8 items-center justify-center rounded-lg bg-sidebar-primary text-xs font-semibold text-sidebar-primary-foreground" aria-hidden="true">
                                        {organization.shortName.slice(0, 3).toUpperCase()}
                                    </span>
                                )}
                                <span className="grid flex-1 text-left leading-tight">
                                    <span className="truncate font-semibold">{organization.shortName}</span>
                                    <span className="truncate text-xs text-muted-foreground">{organization.name}</span>
                                </span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {navigation.length === 0 && <p className="px-4 py-3 text-sm text-muted-foreground">{t('app.nav.empty')}</p>}
                {navigation.map((section, index) => (
                    <SidebarGroup key={section.title ?? `section-${index}`}>
                        {section.title && <SidebarGroupLabel>{section.title}</SidebarGroupLabel>}
                        <SidebarMenu>
                            {section.items.map((item) => (
                                <SidebarMenuItem key={item.href}>
                                    <SidebarMenuButton asChild isActive={item.active} tooltip={item.label}>
                                        <Link href={item.href} aria-current={item.active ? 'page' : undefined}>
                                            <NavIcon name={item.icon} />
                                            <span>{item.label}</span>
                                        </Link>
                                    </SidebarMenuButton>
                                </SidebarMenuItem>
                            ))}
                        </SidebarMenu>
                    </SidebarGroup>
                ))}
            </SidebarContent>

            {auth.user && (
                <SidebarFooter>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <SidebarMenuButton size="lg" className="group-data-[collapsible=icon]:p-0!">
                                        <UserAvatar name={auth.user.name} src={auth.user.avatarUrl} className="size-8 rounded-lg" />
                                        <span className="grid flex-1 text-left leading-tight group-data-[collapsible=icon]:hidden">
                                            <span className="truncate font-medium">{auth.user.name}</span>
                                            <span className="truncate text-xs text-muted-foreground">{auth.user.username}</span>
                                        </span>
                                        <ChevronsUpDown className="ml-auto size-4 group-data-[collapsible=icon]:hidden" />
                                    </SidebarMenuButton>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent side="top" align="start" className="w-56">
                                    <UserMenuItems />
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarFooter>
            )}
            <SidebarRail />
        </Sidebar>
    );
}