import { Link, router, usePage } from '@inertiajs/react';
import { KeyRound, LogOut, UserRound } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { UserAvatar } from '@/components/user-avatar';
import { useTranslation } from '@/hooks/use-translation';
import type { SharedProps } from '@/types';

export function UserMenuItems() {
    const { accountUrls: urls } = usePage<SharedProps>().props;
    const { t } = useTranslation();

    return (
        <>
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
            <DropdownMenuItem onSelect={() => router.post(urls.logout)}>
                <LogOut />
                {t('auth.logout')}
            </DropdownMenuItem>
        </>
    );
}

export function UserMenu() {
    const { auth } = usePage<SharedProps>().props;

    if (!auth.user) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="ghost" className="h-9 gap-2 px-2">
                    <UserAvatar name={auth.user.name} src={auth.user.avatarUrl} className="size-7" />
                    <span className="hidden font-medium sm:inline">{auth.user.name}</span>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-56">
                <DropdownMenuLabel className="font-normal">
                    <span className="block font-medium">{auth.user.name}</span>
                    <span className="block text-xs text-muted-foreground">{auth.user.username}</span>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <UserMenuItems />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}