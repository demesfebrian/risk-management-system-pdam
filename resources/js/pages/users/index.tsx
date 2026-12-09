import { router, useForm } from '@inertiajs/react';
import { MoreHorizontal, Plus, Users } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Field } from '@/components/form-field';
import { EmptyState, FilterBar, FilterSelect, useListFilters } from '@/components/list-filters';
import { FormDialog } from '@/components/master-data';
import { PageHeader } from '@/components/page-header';
import { Pagination, type PaginationMeta } from '@/components/pagination';
import { Status } from '@/components/status-badge';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { Option, StatusValue } from '@/types';

type UserRow = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    roles: Option[];
    orgUnits: Array<{ id: number; name: string }>;
    status: StatusValue;
    lockedUntil: string | null;
    mustChangePassword: boolean;
    lastLogin: string | null;
    can: { update: boolean; resetPassword: boolean; changeStatus: boolean };
    urls: { update: string; resetPassword: string; status: string };
};

type OrgUnitOption = { value: string; label: string; level: string; isActive: boolean };
type Credentials = { name: string; username: string; password: string };

type Props = {
    filters: { search: string; status: string; role: string };
    options: { roles: Option[]; statuses: Option[]; orgUnits: OrgUnitOption[] };
    users: { data: UserRow[]; meta: PaginationMeta };
    credentials: Credentials | null;
    can: { create: boolean };
    urls: { index: string; store: string; username: string };
};

type Pending = { kind: 'reset' | 'lock' | 'deactivate'; user: UserRow };

// Peran yang membatasi data per unit kerja (FR-UM-06).
const UNIT_SCOPED_ROLES = ['risk-owner', 'risk-officer'];

// FR-UM-01..06: manajemen akun oleh Super Admin; password awal hanya ditampilkan sekali.
export default function UserIndex({ filters, options, users, credentials, can, urls }: Props) {
    const { t } = useTranslation();
    const { search, setSearch, apply, reset } = useListFilters(filters, urls.index);
    const [editing, setEditing] = useState<UserRow | 'new' | null>(null);
    const [pending, setPending] = useState<Pending | null>(null);
    const [shown, setShown] = useState<Credentials | null>(credentials);

    useEffect(() => {
        if (credentials) {
            setShown(credentials);
        }
    }, [credentials]);

    const changeStatus = (user: UserRow, status: string) => router.put(user.urls.status, { status }, { preserveScroll: true });

    const confirmPending = () => {
        if (!pending) {
            return;
        }
        if (pending.kind === 'reset') {
            router.post(pending.user.urls.resetPassword, {}, { preserveScroll: true });
        } else {
            changeStatus(pending.user, pending.kind === 'lock' ? 'locked' : 'inactive');
        }
        setPending(null);
    };

    return (
        <AppLayout title={t('users.title')}>
            <PageHeader
                title={t('users.title')}
                description={t('users.subtitle')}
                actions={
                    can.create && (
                        <Button onClick={() => setEditing('new')}>
                            <Plus aria-hidden="true" />
                            {t('users.actions.create')}
                        </Button>
                    )
                }
            />

            <Card className="gap-0 py-0">
                <FilterBar searchId="user-search" searchLabel={t('users.filters.search')} search={search} onSearch={setSearch} onReset={reset}>
                    <FilterSelect id="user-status" label={t('users.fields.status')} allLabel={t('users.filters.all_status')} value={filters.status} options={options.statuses} onChange={(status) => apply({ status })} />
                    <FilterSelect id="user-role" label={t('users.fields.roles')} allLabel={t('users.filters.all_roles')} value={filters.role} options={options.roles} onChange={(role) => apply({ role })} />
                </FilterBar>

                {users.data.length === 0 ? (
                    <EmptyState icon={Users} title={t('users.empty_title')} />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('users.fields.name')}</TableHead>
                                <TableHead>{t('users.fields.roles')}</TableHead>
                                <TableHead>{t('users.fields.org_units')}</TableHead>
                                <TableHead>{t('users.fields.status')}</TableHead>
                                <TableHead>{t('users.fields.last_login')}</TableHead>
                                <TableHead>
                                    <span className="sr-only">{t('users.fields.actions')}</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {users.data.map((user) => (
                                <TableRow key={user.id}>
                                    <TableCell className="whitespace-normal">
                                        <div className="font-medium">{user.name}</div>
                                        <div className="text-xs text-muted-foreground">
                                            {user.username}
                                            {user.email && ` · ${user.email}`}
                                        </div>
                                    </TableCell>
                                    <TableCell className="whitespace-normal">
                                        <div className="flex flex-wrap gap-1">
                                            {user.roles.map((role) => (
                                                <Tag key={role.value}>{role.label}</Tag>
                                            ))}
                                        </div>
                                    </TableCell>
                                    <TableCell className="whitespace-normal">
                                        {user.orgUnits.length === 0 ? (
                                            <span className="text-muted-foreground">–</span>
                                        ) : (
                                            <div className="flex flex-wrap gap-1">
                                                {user.orgUnits.map((unit) => (
                                                    <Tag key={unit.id}>{unit.name}</Tag>
                                                ))}
                                            </div>
                                        )}
                                    </TableCell>
                                    <TableCell className="whitespace-normal">
                                        <Status status={user.status} />
                                        {user.lockedUntil && <div className="mt-1 text-xs text-muted-foreground">{t('users.locked_until', { time: user.lockedUntil })}</div>}
                                        {user.mustChangePassword && <div className="mt-1 text-xs text-muted-foreground">{t('users.must_change_password')}</div>}
                                    </TableCell>
                                    <TableCell className="text-sm tabular-nums">{user.lastLogin ?? '–'}</TableCell>
                                    <TableCell className="text-right">
                                        <RowMenu user={user} onEdit={() => setEditing(user)} onPending={(kind) => setPending({ kind, user })} onStatus={(status) => changeStatus(user, status)} />
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}

                {(users.meta.prev || users.meta.next) && <Pagination meta={users.meta} />}
            </Card>

            {editing !== null && <UserForm key={editing === 'new' ? 'new' : editing.id} user={editing === 'new' ? null : editing} options={options} urls={urls} onClose={() => setEditing(null)} />}

            <AlertDialog open={pending !== null} onOpenChange={(open) => !open && setPending(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>{t('app.confirm.title')}</AlertDialogTitle>
                        <AlertDialogDescription>{pending && t(`users.confirm.${pending.kind === 'reset' ? 'reset_password' : pending.kind}`, { name: pending.user.name })}</AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>{t('app.actions.cancel')}</AlertDialogCancel>
                        <AlertDialogAction variant={pending?.kind === 'reset' ? 'default' : 'destructive'} onClick={confirmPending}>
                            {pending && t(`users.actions.${pending.kind === 'reset' ? 'reset_password' : pending.kind === 'lock' ? 'lock' : 'deactivate'}`)}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            {shown && <CredentialsDialog credentials={shown} onClose={() => setShown(null)} />}
        </AppLayout>
    );
}

function Tag({ children }: { children: string }) {
    return <span className="rounded-md bg-muted px-2 py-0.5 text-xs">{children}</span>;
}

function RowMenu({ user, onEdit, onPending, onStatus }: { user: UserRow; onEdit: () => void; onPending: (kind: Pending['kind']) => void; onStatus: (status: string) => void }) {
    const { t } = useTranslation();
    const active = user.status.value === 'active';
    const locked = user.status.value === 'locked';

    if (!user.can.update && !user.can.resetPassword && !user.can.changeStatus) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="outline" size="sm">
                    <MoreHorizontal aria-hidden="true" />
                    {t('users.fields.actions')}
                    <span className="sr-only">: {user.name}</span>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                {user.can.update && <DropdownMenuItem onSelect={onEdit}>{t('users.actions.edit')}</DropdownMenuItem>}
                {user.can.resetPassword && <DropdownMenuItem onSelect={() => onPending('reset')}>{t('users.actions.reset_password')}</DropdownMenuItem>}
                {user.can.changeStatus && (
                    <>
                        <DropdownMenuSeparator />
                        {(locked || (active && user.lockedUntil)) && <DropdownMenuItem onSelect={() => onStatus('active')}>{t('users.actions.unlock')}</DropdownMenuItem>}
                        {active && <DropdownMenuItem onSelect={() => onPending('lock')}>{t('users.actions.lock')}</DropdownMenuItem>}
                        {active && (
                            <DropdownMenuItem variant="destructive" onSelect={() => onPending('deactivate')}>
                                {t('users.actions.deactivate')}
                            </DropdownMenuItem>
                        )}
                        {!active && !locked && <DropdownMenuItem onSelect={() => onStatus('active')}>{t('users.actions.activate')}</DropdownMenuItem>}
                    </>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function UserForm({ user, options, urls, onClose }: { user: UserRow | null; options: Props['options']; urls: Props['urls']; onClose: () => void }) {
    const { t } = useTranslation();
    const form = useForm({
        name: user?.name ?? '',
        username: user?.username ?? '',
        email: user?.email ?? '',
        roles: user?.roles.map((role) => role.value) ?? ([] as string[]),
        org_unit_ids: user?.orgUnits.map((unit) => unit.id) ?? ([] as number[]),
    });
    // Username disarankan dari nama hanya untuk akun baru dan selama belum diubah manual.
    const [usernameTouched, setUsernameTouched] = useState(false);
    const errors = form.errors as Record<string, string | undefined>;
    const unitScoped = form.data.roles.some((role) => UNIT_SCOPED_ROLES.includes(role));
    const units = options.orgUnits.filter((unit) => unit.isActive || form.data.org_unit_ids.includes(Number(unit.value)));

    const suggestUsername = async () => {
        const name = form.data.name.trim();
        if (user || usernameTouched || name === '') {
            return;
        }
        const response = await fetch(`${urls.username}?${new URLSearchParams({ name })}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
        if (response.ok) {
            const body = (await response.json()) as { username: string };
            form.setData('username', body.username);
        }
    };

    const toggleRole = (value: string, checked: boolean) => form.setData('roles', checked ? [...form.data.roles, value] : form.data.roles.filter((item) => item !== value));
    const toggleUnit = (value: number, checked: boolean) => form.setData('org_unit_ids', checked ? [...form.data.org_unit_ids, value] : form.data.org_unit_ids.filter((item) => item !== value));

    const submit = () => {
        const callbacks = { preserveScroll: true, onSuccess: onClose };
        if (user) {
            form.put(user.urls.update, callbacks);
        } else {
            form.post(urls.store, callbacks);
        }
    };

    return (
        <FormDialog open onOpenChange={(open) => !open && onClose()} title={user ? t('users.actions.edit') : t('users.actions.create')} onSubmit={submit} processing={form.processing} className="sm:max-w-2xl">
            <div className="grid gap-4 sm:grid-cols-2">
                <Field id="user-name" label={t('users.fields.name')} required error={form.errors.name}>
                    {(aria) => <Input {...aria} autoComplete="off" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} onBlur={suggestUsername} />}
                </Field>
                <Field id="user-username" label={t('users.fields.username')} required help={t('users.help.username')} error={form.errors.username}>
                    {(aria) => (
                        <Input
                            {...aria}
                            autoComplete="off"
                            autoCapitalize="none"
                            spellCheck={false}
                            value={form.data.username}
                            onChange={(event) => {
                                setUsernameTouched(true);
                                form.setData('username', event.target.value);
                            }}
                        />
                    )}
                </Field>
                <Field id="user-email" label={t('users.fields.email')} error={form.errors.email}>
                    {(aria) => <Input {...aria} type="email" autoComplete="off" value={form.data.email} onChange={(event) => form.setData('email', event.target.value)} />}
                </Field>
            </div>

            <fieldset className="grid gap-2">
                <legend className="mb-1 text-sm font-medium">
                    {t('users.fields.roles')} <span aria-hidden="true">*</span>
                </legend>
                <div className="grid gap-2 sm:grid-cols-2">
                    {options.roles.map((role) => (
                        <div key={role.value} className="flex items-center gap-2">
                            <Checkbox id={`role-${role.value}`} checked={form.data.roles.includes(role.value)} onCheckedChange={(checked) => toggleRole(role.value, checked === true)} />
                            <Label htmlFor={`role-${role.value}`}>{role.label}</Label>
                        </div>
                    ))}
                </div>
                {(errors.roles || Object.keys(errors).some((key) => key.startsWith('roles.'))) && (
                    <p role="alert" className="text-sm text-destructive">
                        {errors.roles ?? Object.entries(errors).find(([key]) => key.startsWith('roles.'))?.[1]}
                    </p>
                )}
            </fieldset>

            <fieldset className="grid gap-2">
                <legend className="mb-1 text-sm font-medium">
                    {t('users.fields.org_units')} {unitScoped && <span aria-hidden="true">*</span>}
                </legend>
                {units.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{t('users.help.no_org_units')}</p>
                ) : (
                    <div className="grid max-h-48 gap-2 overflow-y-auto sm:grid-cols-2">
                        {units.map((unit) => (
                            <div key={unit.value} className="flex items-center gap-2">
                                <Checkbox id={`unit-${unit.value}`} checked={form.data.org_unit_ids.includes(Number(unit.value))} onCheckedChange={(checked) => toggleUnit(Number(unit.value), checked === true)} />
                                <Label htmlFor={`unit-${unit.value}`}>
                                    {unit.label} <span className="text-xs text-muted-foreground">({unit.level})</span>
                                </Label>
                            </div>
                        ))}
                    </div>
                )}
                {form.errors.org_unit_ids && (
                    <p role="alert" className="text-sm text-destructive">
                        {form.errors.org_unit_ids}
                    </p>
                )}
            </fieldset>

            {!user && <p className="text-sm text-muted-foreground">{t('users.help.initial_password')}</p>}
        </FormDialog>
    );
}

// Password awal hanya tampil sekali, jadi dialog tidak bisa ditutup tanpa tombol konfirmasi.
function CredentialsDialog({ credentials, onClose }: { credentials: Credentials; onClose: () => void }) {
    const { t } = useTranslation();

    return (
        <Dialog open onOpenChange={() => undefined}>
            <DialogContent showCloseButton={false} onInteractOutside={(event) => event.preventDefault()} onEscapeKeyDown={(event) => event.preventDefault()}>
                <DialogHeader>
                    <DialogTitle>{t('users.credentials.title')}</DialogTitle>
                    <DialogDescription>{t('users.credentials.intro', { name: credentials.name })}</DialogDescription>
                </DialogHeader>
                <dl className="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[auto_1fr]">
                    <dt className="text-muted-foreground">{t('users.fields.username')}</dt>
                    <dd>
                        <code className="text-base">{credentials.username}</code>
                    </dd>
                    <dt className="text-muted-foreground">{t('auth.fields.password')}</dt>
                    <dd>
                        <code className="text-base select-all">{credentials.password}</code>
                    </dd>
                </dl>
                <p role="note" className="rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                    {t('users.credentials.warning')}
                </p>
                <DialogFooter>
                    <Button onClick={onClose}>{t('users.credentials.done')}</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
