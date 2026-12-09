import { Link } from '@inertiajs/react';
import { Fragment, type ReactNode } from 'react';
import { Breadcrumb, BreadcrumbItem, BreadcrumbLink, BreadcrumbList, BreadcrumbPage, BreadcrumbSeparator } from '@/components/ui/breadcrumb';

type Crumb = { label: string; href?: string };

type Props = {
    title: ReactNode;
    description?: ReactNode;
    crumbs?: Crumb[];
    actions?: ReactNode;
    children?: ReactNode;
};

export function PageHeader({ title, description, crumbs, actions, children }: Props) {
    return (
        <div className="mb-6 flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
            <div className="min-w-0 space-y-1">
                {crumbs && crumbs.length > 0 && (
                    <Breadcrumb>
                        <BreadcrumbList>
                            {crumbs.map((crumb, index) => (
                                <Fragment key={index}>
                                    {index > 0 && <BreadcrumbSeparator />}
                                    <BreadcrumbItem>
                                        {crumb.href ? (
                                            <BreadcrumbLink asChild>
                                                <Link href={crumb.href}>{crumb.label}</Link>
                                            </BreadcrumbLink>
                                        ) : (
                                            <BreadcrumbPage className="tabular-nums">{crumb.label}</BreadcrumbPage>
                                        )}
                                    </BreadcrumbItem>
                                </Fragment>
                            ))}
                        </BreadcrumbList>
                    </Breadcrumb>
                )}
                <h1 className="text-2xl font-semibold tracking-tight text-balance">{title}</h1>
                {description && <div className="text-sm text-muted-foreground">{description}</div>}
                {children}
            </div>
            {actions && <div className="flex shrink-0 flex-wrap gap-2">{actions}</div>}
        </div>
    );
}
