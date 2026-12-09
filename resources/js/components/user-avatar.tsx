import type { ComponentProps } from 'react';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { cn } from 'cn';

export function initialsOf(name: string): string {
    const words = name.trim().split(/\s+/).filter(Boolean);

    return (words.length > 1 ? words[0][0] + words[words.length - 1][0] : (words[0] ?? '?').slice(0, 2)).toUpperCase();
}

export function Person({ name, className }: { name: string; className?: string }) {
    return (
        <span className={cn('inline-flex items-center gap-2', className)}>
            <UserAvatar name={name} className="size-6" />
            <span>{name}</span>
        </span>
    );
}

export function UserAvatar({ name, src, className, ...props }: { name: string; src?: string | null } & ComponentProps<typeof Avatar>) {
    return (
        <Avatar className={className} {...props}>
            {src && <AvatarImage src={src} alt="" className="object-cover" />}
            <AvatarFallback className={cn('bg-black text-[0.7em] font-medium text-white', className?.includes('rounded') && 'rounded-[inherit]')}>
                {initialsOf(name)}
            </AvatarFallback>
        </Avatar>
    );
}