<?php

namespace App\Data;

use App\Models\User;
use Carbon\CarbonImmutable;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Data\DataChanges;
use EduKSX\Core\Data\Descriptions;
use EduKSX\Core\Security\AuditPurpose;
use EduKSX\Core\Security\SecurityLog;
use EduKSX\Core\Security\SecurityLogReader;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Auskunft «alle Daten einer Person» (DB-Standard B8). Ausgegeben wird nur, was in den Feldlisten steht: keine
 * Geheimnisse, keine technischen Schlüssel, keine Kennungen anderer Personen.
 *
 * Die Administration beantwortet damit Gesuche per Brief. Sie erhält nicht, wann und womit sich jemand anmeldet oder was
 * die Person selbst getan hat (KONZEPT-ANMELDUNG PK4); `withheld` nennt diese Felder ohne Werte.
 */
final class PersonalExport
{
    /** Satz in jeder Auskunft, ob etwas fehlt oder nicht (AS3). */
    public const NOTICE = 'Diese Auskunft enthält keine Angaben über andere Personen. Die Bekanntgabe solcher Angaben kann eingeschränkt sein. Über eine weitergehende Auskunft entscheidet die zuständige Stelle auf Gesuch.';

    /** Vermerk in jeder Auskunft, die die Administration erstellt (AS4). */
    public const REVIEW = 'Vor der Herausgabe Prüfung durch die zuständige Stelle.';

    /** Tabellen ohne Angaben zu einer bestimmten Person, mit Begründung. */
    public const NOT_PERSONAL = [
        'organizations' => 'Angaben zur Schule; wer sie geändert hat, steht in data_changes',
        'organization_units' => 'Angaben zur Schule; wer sie geändert hat, steht in data_changes',
        'budgets' => 'Angaben zum Kredit; wer zuständig ist, steht in budget_approvers, wer geändert hat, in data_changes',
        'suppliers' => 'Angaben zu Firmen; wer sie geändert hat, steht in data_changes',
        'product_categories' => 'Ordnung des Katalogs; wer sie geändert hat, steht in data_changes',
        'vat_rates' => 'MWST-Sätze; wer sie geändert hat, steht in data_changes',
        'products' => 'Angaben zu Artikeln; wer sie geändert hat, steht in data_changes',
        'purchase_order_items' => 'Angaben zu Mengen und Preisen; die eigenen Positionen stehen in order_items',
        'supplier_invoices' => 'Angaben zur Rechnung; wer sie erfasst hat, steht in data_changes',
        'security_hold_entries' => 'nur Verweise auf Einträge des Protokolls; ob ein Halt bekannt wird, entscheidet die zuständige Stelle',
        'security_target_ends' => 'Ende von Zuweisungen; das Modul führt keine',
        'security_closed_organizations' => 'nur Organisation und Geschäftsnummer gelöschter Organisationen',
        'command_requests' => 'offene Anträge für Befehle auf dem Server, höchstens 7 Tage; der Nachweis steht in security_events',
    ];

    /** Felder je Tabelle. */
    public const COLUMNS = [
        'users' => ['id', 'platform_id', 'name', 'email', 'role', 'last_login_on', 'disabled_at', 'created_at', 'updated_at'],
        'budget_approvers' => ['budget_id', 'level', 'valid_from', 'valid_until', 'created_at'],
        'orders' => ['number', 'status', 'budget_id', 'delivery_unit_id', 'class_unit_id', 'pupil_count', 'reason', 'submitted_at', 'round', 'awaiting_since', 'cancel_reason', 'closed_at', 'created_at'],
        'order_items' => ['order_id', 'name', 'quantity', 'per_pupil', 'spare_quantity', 'unit_price_cents', 'is_free_request', 'cancelled_quantity'],
        'order_decisions' => ['order_id', 'level', 'decision', 'reason', 'amount_cents', 'round', 'created_at'],
        'purchase_orders' => ['number', 'supplier_id', 'ordered_on', 'created_at'],
        'goods_receipts' => ['purchase_order_item_id', 'quantity', 'received_on', 'created_at'],
        'idempotency_keys' => ['operation', 'order_id', 'created_at'],
        'account_setups' => ['purpose', 'expires_at', 'created_at'],
        'auth_passkeys' => ['label', 'transports', 'backup_eligible', 'created_on', 'last_used_on'],
        'sessions' => ['ip_address', 'user_agent', 'last_activity'],
        'data_changes' => ['occurred_at', 'subject_type', 'action', 'changes'],
        'security_events' => ['occurred_at', 'action', 'result'],
        'security_holds' => ['kind', 'review_on', 'created_at', 'released_at'],
        'security_hold_requests' => ['step', 'state', 'created_at', 'decided_at'],
        'settings' => ['key', 'updated_at'],
    ];

    /**
     * Felder eines Kontos, deren Änderung die Auskunft nennt. Die Historie enthält auch, wer geändert hat; das gehört
     * nicht hinein. Passwort und Codes ändert die Person selbst, beim Einrichten ohne Anmeldung: nur für sie.
     */
    private const CHANGES = ['name', 'email', 'role', 'platform_id', 'disabled_at'];

    private const OWN_CHANGES = ['password', 'recovery_codes', 'last_login_on'];

    /** Felder, die nur die Person selbst erhält; `true` = die ganze Tabelle. */
    private const SELF_ONLY = [
        'users' => ['last_login_on', 'updated_at'],
        'orders' => ['reason', 'cancel_reason'],
        'order_decisions' => ['reason'],
        'idempotency_keys' => true,
        'auth_passkeys' => true,
        'sessions' => true,
        'security_holds' => true,
        'security_hold_requests' => true,
        'settings' => true,
    ];

    private const TIMES = ['disabled_at', 'created_at', 'updated_at', 'expires_at', 'submitted_at', 'awaiting_since', 'closed_at', 'occurred_at', 'released_at', 'decided_at'];

    /** Was nur die Person selbst tut; auch ohne Angabe, wer gehandelt hat, nichts für die Administration. */
    private const OWN_ACTIONS = '/^(login\.|passkey\.|password\.|mfa\.(?!reset$))/';

    private const CODE_COUNT = 'Anzahl Wiederherstellungscodes';

    /** Framework-Tabelle ohne Beschreibung im Datenkatalog. */
    private const SESSION_TERMS = ['ip_address' => 'IP-Adresse', 'user_agent' => 'Browser und Gerät', 'last_activity' => 'Letzte Aktivität'];

    /**
     * @param  AuditPurpose  $purpose  Zweck und Geschäftsnummer, siehe {@see selfAccess()}; beides steht auch im Eintrag zur Auskunft
     * @return array<string, mixed>
     */
    public static function forSelf(User $user, AuditPurpose $purpose): array
    {
        return self::build($user, self::COLUMNS, $purpose);
    }

    /** Zweck der Auskunft, die jemand selbst unter «Mein Konto» abruft: ohne Gesuch, darum gilt der Tag als Nummer. */
    public static function selfAccess(): AuditPurpose
    {
        return new AuditPurpose(AuditPurpose::SUBJECT_ACCESS, 'SELBSTAUSKUNFT-'.now()->format('Y-m-d'));
    }

    /** @return array<string, mixed> */
    public static function forAdministration(User $user): array
    {
        $columns = [];
        $withheld = [];
        foreach (self::COLUMNS as $table => $fields) {
            $hidden = self::SELF_ONLY[$table] ?? [];
            $hidden = $hidden === true ? $fields : $hidden;
            $columns[$table] = array_values(array_diff($fields, $hidden));
            if ($hidden !== []) {
                $withheld[$table] = ['label' => self::tableLabel($table), 'fields' => self::labels($table, $hidden)];
            }
        }
        $withheld['orders']['fields']['drafts'] = 'Warenkorb, der noch nicht eingereicht ist';
        $withheld['order_items'] = ['label' => self::tableLabel('order_items'), 'fields' => ['name' => 'Text eines freien Wunschs']];
        $withheld['users']['fields']['recovery_code_count'] = self::CODE_COUNT;
        foreach (['data_changes', 'security_events'] as $table) {
            $withheld[$table] = ['label' => self::tableLabel($table), 'fields' => ['own_actions' => 'Anmeldungen und eigene Handlungen der Person']];
        }

        return ['review' => self::REVIEW] + self::build($user, array_filter($columns), null) + [
            'withheld' => $withheld,
            'withheld_reason' => 'Diese Angaben erhält die Person selbst unter «Mein Konto». Kann sie sich nicht anmelden, entscheidet die zuständige Stelle.',
        ];
    }

    /**
     * @param  array<string, list<string>>  $columns
     * @param  AuditPurpose|null  $purpose  Auskunft an die Person selbst; null: an die Administration
     * @return array<string, mixed>
     */
    private static function build(User $user, array $columns, ?AuditPurpose $purpose): array
    {
        $isSelf = $purpose !== null;
        ['entries' => $events, 'complete' => $complete] = self::securityEvents($user, $purpose);
        $data = [];
        foreach ($columns as $table => $fields) {
            $rows = $table === 'security_events' ? $events : self::rows($table, $user, $isSelf);
            $labels = self::labels($table, $fields);
            $rows = array_map(fn (array $row): array => self::present($row, $fields), $rows);
            if ($table === 'users') {
                $labels += ['has_password' => 'Passwort vorhanden'];
                $rows[0] += ['has_password' => $user->password !== null];
                if ($isSelf) {
                    $labels += ['recovery_code_count' => self::CODE_COUNT];
                    $rows[0] += ['recovery_code_count' => count($user->recovery_codes ?? [])];
                }
            }
            if (in_array($table, ['order_decisions', 'data_changes', 'security_events'], true)) {
                $labels['person_role'] = 'Rolle der Person: selbst gehandelt (actor) oder betroffen (target)';
            }
            $data[$table] = ['label' => self::tableLabel($table), 'fields' => $labels, 'rows' => $rows];
        }

        return [
            'module' => 'shop',
            'exported_at' => self::instant(now()),
            'notice' => self::NOTICE,
            'complete' => $complete,
            'data' => $data,
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function rows(string $table, User $user, bool $isSelf): array
    {
        $id = $user->id;
        $query = match ($table) {
            'users' => DB::table('users')->where('id', $id),
            'account_setups' => DB::table('account_setups')->where('user_id', $id),
            // der Name sagt der Person mehr als die Kennung
            'budget_approvers' => DB::table($table.' as a')->join('budgets as b', 'b.id', '=', 'a.budget_id')->where('a.user_id', $id)
                ->orderBy('a.valid_from')->orderBy('a.id')->select(['b.name as budget_id', 'a.level', 'a.valid_from', 'a.valid_until', 'a.created_at']),
            'orders' => self::orders($id, $isSelf)->leftJoin('budgets as b', 'b.id', '=', 'o.budget_id')
                ->leftJoin('organization_units as d', 'd.id', '=', 'o.delivery_unit_id')->leftJoin('organization_units as c', 'c.id', '=', 'o.class_unit_id')
                ->select(['o.number', 'o.status', 'b.name as budget_id', 'd.name as delivery_unit_id', 'c.name as class_unit_id', 'o.pupil_count', 'o.reason', 'o.submitted_at', 'o.round', 'o.awaiting_since', 'o.cancel_reason', 'o.closed_at', 'o.created_at']),
            'order_items' => self::orders($id, $isSelf)->join('order_items as i', 'i.order_id', '=', 'o.id')->orderBy('i.id')
                ->select(['o.number as order_id', 'i.quantity', 'i.per_pupil', 'i.spare_quantity', 'i.unit_price_cents', 'i.is_free_request', 'i.cancelled_quantity'])
                ->selectRaw($isSelf ? 'i.name' : "case when i.is_free_request then 'Freier Wunsch' else i.name end as name"),
            'order_decisions' => DB::table('order_decisions as e')->join('orders as o', 'o.id', '=', 'e.order_id')
                ->where(fn (Builder $q): Builder => $q->where('o.requested_by_id', $id)->orWhere('e.decided_by_id', $id))->orderBy('e.created_at')->orderBy('e.id')
                ->select(['o.number as order_id', 'e.level', 'e.decision', 'e.reason', 'e.amount_cents', 'e.round', 'e.created_at'])->selectRaw("case when e.decided_by_id = ? then 'actor' else 'target' end as person_role", [$id]),
            'purchase_orders' => DB::table('purchase_orders as p')->join('suppliers as s', 's.id', '=', 'p.supplier_id')->where('p.ordered_by_id', $id)
                ->orderBy('p.created_at')->orderBy('p.id')->select(['p.number', 's.name as supplier_id', 'p.ordered_on', 'p.created_at']),
            // welche Bestellung, nicht welcher Artikel: Beim freien Wunsch wäre er der Text einer anderen Person
            'goods_receipts' => DB::table('goods_receipts as r')->join('purchase_order_items as l', 'l.id', '=', 'r.purchase_order_item_id')->join('order_items as i', 'i.id', '=', 'l.order_item_id')->join('orders as o', 'o.id', '=', 'i.order_id')
                ->where('r.received_by_id', $id)->orderBy('r.created_at')->orderBy('r.id')->select(['o.number as purchase_order_item_id', 'r.quantity', 'r.received_on', 'r.created_at']),
            'idempotency_keys' => DB::table('idempotency_keys as k')->join('orders as o', 'o.id', '=', 'k.order_id')->where('k.user_id', $id)
                ->orderBy('k.created_at')->orderBy('k.id')->select(['k.operation', 'o.number as order_id', 'k.created_at']),
            'auth_passkeys' => DB::table(Passkeys::TABLE)->where('account_id', $id)->orderBy('created_on'),
            'sessions' => DB::table((string) config('session.table', 'sessions'))->where('user_id', $id)->orderByDesc('last_activity'),
            'data_changes' => self::changes($id, $isSelf),
            'security_holds' => DB::table($table)->where('responsible_id', $id)->orderBy('created_at'),
            'security_hold_requests' => DB::table($table)->where(fn (Builder $q): Builder => $q->where('requested_by_id', $id)->orWhere('decided_by_id', $id))->orderBy('created_at'),
            'settings' => DB::table('settings')->where('updated_by_id', $id)->orderBy('key'),
            default => throw new \LogicException("Auskunft: Abfrage für «{$table}» fehlt."),
        };
        $rows = array_values(array_map(fn (object $row): array => (array) $row, $query->get()->all()));
        if ($table !== 'data_changes') {
            return $rows;
        }

        $visible = array_flip($isSelf ? [...self::CHANGES, ...self::OWN_CHANGES] : self::CHANGES);
        $out = [];
        foreach ($rows as $row) {
            // Bei Änderungen an anderen Objekten nur, dass die Person gehandelt hat, nicht was dort stand
            $isSubject = $row['subject_type'] === 'users' && $row['subject_id'] === $id;
            $changes = $isSubject ? array_intersect_key((array) json_decode((string) $row['changes'], true), $visible) : null;
            if ($changes !== [] || $row['action'] !== 'updated') {
                $out[] = [...$row, 'person_role' => $isSubject ? 'target' : 'actor', 'changes' => $changes];
            }
        }

        return $out;
    }

    /** Eigene Bestellungen; der Entwurf nur für die Person selbst, weil ihn sonst niemand sieht. */
    private static function orders(string $id, bool $isSelf): Builder
    {
        return DB::table('orders as o')->where('o.requested_by_id', $id)->when(! $isSelf, fn (Builder $q): Builder => $q->where('o.status', '<>', 'draft'))->orderBy('o.created_at')->orderBy('o.id');
    }

    private static function changes(string $id, bool $isSelf): Builder
    {
        $query = DB::table(DataChanges::table())->orderBy('id');

        return $isSelf
            ? $query->where(fn (Builder $q): Builder => $q->where('actor_id', $id)->orWhere(fn (Builder $s): Builder => $s->where('subject_type', 'users')->where('subject_id', $id)))
            : $query->where('subject_type', 'users')->where('subject_id', $id)->where(fn (Builder $q): Builder => $q->whereNull('actor_id')->orWhere('actor_id', '<>', $id));
    }

    /**
     * Core liefert, was das Konto selbst getan hat, auch die Anmeldungen ohne Organisation. Betrifft ein Eintrag das
     * Konto, steht es in den Angaben (`user_id`); wer gehandelt hat, bleibt weg.
     *
     * @return array{entries: list<array<string, mixed>>, complete: bool}
     */
    private static function securityEvents(User $user, ?AuditPurpose $purpose): array
    {
        $about = DB::table(SecurityLog::table())->whereNull('erased_at')->where('details->user_id', $user->id)
            ->where(fn (Builder $q): Builder => $q->whereNull('organization_id')->orWhere('organization_id', $user->organization_id))
            ->where(fn (Builder $q): Builder => $q->whereNull('actor_id')->orWhere('actor_id', '<>', $user->id))
            ->orderByDesc('id')->limit(SecurityLogReader::MAX_ROWS + 1)->get(['occurred_at', 'action', 'result']);
        $complete = $about->count() <= SecurityLogReader::MAX_ROWS;
        $entries = $about->take(SecurityLogReader::MAX_ROWS)
            ->filter(fn (object $row): bool => $purpose !== null || preg_match(self::OWN_ACTIONS, (string) $row->action) !== 1)
            ->map(fn (object $row): array => [...(array) $row, 'person_role' => 'target'])->all();
        if ($purpose !== null) {
            foreach ([SecurityLogReader::subject($user->organization_id, $purpose, $user->id), SecurityLogReader::platformSubject($user->id)] as $part) {
                $complete = $complete && $part['complete'];
                foreach ($part['entries'] as $entry) {
                    $entries[] = [...$entry, 'person_role' => $entry['role']];
                }
            }
        }
        $entries = array_map(fn (array $entry): array => [...$entry, 'occurred_at' => self::instant($entry['occurred_at'])], $entries);
        usort($entries, fn (array $a, array $b): int => $a['occurred_at'] <=> $b['occurred_at']);

        return ['entries' => $entries, 'complete' => $complete];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private static function present(array $row, array $fields): array
    {
        $out = [];
        foreach (isset($row['person_role']) ? [...$fields, 'person_role'] : $fields as $field) {
            $value = $row[$field] ?? null;
            $out[$field] = match (true) {
                $value === null => null,
                $field === 'last_activity' => self::instant(CarbonImmutable::createFromTimestampUTC((int) $value)),
                in_array($field, self::TIMES, true) => self::instant($value),
                default => $value,
            };
        }

        return $out;
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, string>
     */
    private static function labels(string $table, array $fields): array
    {
        return array_combine($fields, array_map(fn (string $field): string => $table === 'sessions'
            ? self::SESSION_TERMS[$field]
            : (Descriptions::column($table, $field)['term'] ?? throw new \LogicException("Auskunft: Begriff für «{$table}.{$field}» fehlt.")), $fields));
    }

    private static function tableLabel(string $table): string
    {
        return $table === 'sessions' ? 'Sitzung' : (Descriptions::table($table)[0] ?? throw new \LogicException("Auskunft: Begriff für «{$table}» fehlt."));
    }

    private static function instant(mixed $value): string
    {
        return CarbonImmutable::parse($value, 'UTC')->utc()->format('Y-m-d\TH:i:s\Z');
    }
}
