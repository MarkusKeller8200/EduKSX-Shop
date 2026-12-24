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
import InfoLayout from '@/layouts/info-layout';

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
    return (
        <InfoLayout
            title="Benutzer"
            lead="Konten Ihrer Schule. Neue Konten entstehen vorerst per Befehl auf dem Server."
        >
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
                                )}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </InfoLayout>
    );
}
