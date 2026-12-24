import { Link, router, usePage } from '@inertiajs/react';
import { ChevronsUpDown, KeyRound, LogOut, UserRound } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarMenu, SidebarMenuButton, SidebarMenuItem, useSidebar } from '@/components/ui/sidebar';
import { UserAvatar } from '@/components/user-avatar';
import { useTranslation } from '@/hooks/use-translation';
import type { SharedProps } from '@/types';

// Satu-satunya tempat profil pengguna: footer sidebar.
export function SidebarUserMenu() {
    const { auth, accountUrls: urls } = usePage<SharedProps>().props;
    const { isMobile } = useSidebar();
    const { t } = useTranslation();

    if (!auth.user) {
        return null;
    }

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <SidebarMenuButton size="lg" className="data-[state=open]:bg-sidebar-accent group-data-[collapsible=icon]:p-0!">
                            <UserAvatar name={auth.user.name} src={auth.user.avatarUrl} className="size-8 rounded-lg" />
                            <span className="grid flex-1 text-left leading-tight">
                                <span className="truncate font-medium">{auth.user.name}</span>
                                <span className="truncate text-xs text-muted-foreground">{auth.user.username}</span>
                            </span>
                            <ChevronsUpDown className="ml-auto size-4" />
                        </SidebarMenuButton>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent side={isMobile ? 'bottom' : 'right'} align="end" sideOffset={4} className="w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-lg">
                        <DropdownMenuLabel className="p-0 font-normal">
                            <div className="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <UserAvatar name={auth.user.name} src={auth.user.avatarUrl} className="size-8 rounded-lg" />
                                <span className="grid flex-1 leading-tight">
                                    <span className="truncate font-medium">{auth.user.name}</span>
                                    <span className="truncate text-xs text-muted-foreground">{auth.user.username}</span>
                                </span>
                            </div>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem asChild>
                            <Link href={urls.profile}>
                                <UserRound />
                                {t('auth.profile.menu')}
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuItem asChild>
                            <a href={urls.passwordEdit}>
                                <KeyRound />
                                {t('auth.change_password.title')}
                            </a>
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem variant="destructive" onSelect={() => router.post(urls.logout)}>
                            <LogOut />
                            {t('auth.logout')}
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        </SidebarMenu>
    );
}
