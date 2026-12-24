import { router } from '@inertiajs/react';
import {
    Button,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import PasskeyError from '@/components/passkey-error';
import AppLayout from '@/layouts/app-layout';
import { downloadJson } from '@/lib/download';
import { useAction } from '@/lib/use-action';

type Account = {
    id: string;
    name: string;
    email: string;
    role: string;
    is_active: boolean;
    has_passkey: boolean;
    is_me: boolean;
};

const state = (user: Account): string => {
    if (!user.is_active) {
        return 'Gesperrt';
    }

    return user.has_passkey ? 'Aktiv' : 'Passkey fehlt noch';
};

export default function AccountsPage({ users }: { users: Account[] }) {
    const { error, running, run } = useAction();

    return (
        <AppLayout
            title="Benutzer"
            lead="Konten Ihrer Schule. Neue Konten entstehen vorerst per Befehl auf dem Server."
        >
            <p className="max-w-2xl">
                Mit «Auskunft» beantworten Sie ein Gesuch um Einsicht in die
                eigenen Daten. Jede Auskunft wird protokolliert. Vor der
                Herausgabe prüft sie die zuständige Stelle Ihrer Schule.
            </p>
            {error ? <PasskeyError message={error} /> : null}
            <Table scrollLabel="Benutzer">
                <TableHeader>
                    <TableRow>
                        <TableHead>Name</TableHead>
                        <TableHead>E-Mail</TableHead>
                        <TableHead>Rolle</TableHead>
                        <TableHead>Stand</TableHead>
                        <TableHead>Aktion</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {users.map((user) => (
                        <TableRow key={user.id}>
                            <TableCell>{user.name}</TableCell>
                            <TableCell>{user.email}</TableCell>
                            <TableCell>{user.role}</TableCell>
                            <TableCell>{state(user)}</TableCell>
                            <TableCell>
                                {user.is_me ? (
                                    'Ihr Konto'
                                ) : (
                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            aria-label={`${user.name} ${user.is_active ? 'sperren' : 'freigeben'}`}
                                            onClick={() =>
                                                router.post(
                                                    `/admin/benutzer/${user.id}/${user.is_active ? 'sperren' : 'freigeben'}`,
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            {user.is_active
                                                ? 'Sperren'
                                                : 'Freigeben'}
                                        </Button>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            disabled={running}
                                            aria-label={`Auskunft über ${user.name} herunterladen`}
                                            onClick={() =>
                                                run(() =>
                                                    downloadJson(
                                                        `/admin/benutzer/${user.id}/daten`,
                                                        'eduksx-shop-auskunft.json',
                                                    ),
                                                )
                                            }
                                        >
                                            Auskunft
                                        </Button>
                                    </div>
                                )}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </AppLayout>
    );
}
