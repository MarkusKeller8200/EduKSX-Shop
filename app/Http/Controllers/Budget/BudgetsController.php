<?php

namespace App\Http\Controllers\Budget;

use App\Enums\ApprovalLevel;
use App\Enums\UnitType;
use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\BudgetApprover;
use App\Models\OrganizationUnit;
use App\Models\User;
use App\Orders\BudgetState;
use App\Support\Decimal;
use App\Support\LocalDate;
use Closure;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Data\Actor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Budgets (KONZEPT-SHOP Kapitel 4): Finanzen lesen und pflegen alle, Zuständige lesen die eigenen. */
class BudgetsController extends Controller
{
    private const int MAX_CENTS = 10_000_000_000;

    public function index(): Response
    {
        $me = $this->me();
        $seesAll = $me->can('budgets.read');
        abort_unless($seesAll || $me->can('budget_orders.read'), 403);

        $budgets = Budget::query()->with('unit:id,name,unit_type')
            ->when(! $seesAll, fn (Builder $q): Builder => $q->whereHas('approvers', fn (Builder $a): Builder => $a->current()->where('user_id', $me->id)))
            ->orderByDesc('valid_from')->orderBy('name')->get();
        // wie viele verschiedene Personen heute freigeben, nur für die Finanzen
        $people = $seesAll ? BudgetApprover::query()->current()->toBase()->selectRaw('budget_id, count(distinct user_id) as total')->groupBy('budget_id')->pluck('total', 'budget_id') : null;
        $today = LocalDate::today();
        $states = BudgetState::all($budgets);

        return Inertia::render('budgets/liste', [
            'budgets' => $budgets->map(fn (Budget $budget): array => [
                'id' => $budget->id,
                'name' => $budget->name,
                'unit' => "{$budget->unit->unit_type->label()} {$budget->unit->name}",
                'account_code' => $budget->account_code,
                'valid_from' => $budget->valid_from,
                'valid_until' => $budget->valid_until,
                ...$states[$budget->id]->props(),
                'approver_count' => $people === null ? null : (int) ($people[$budget->id] ?? 0),
                'is_over' => $budget->valid_until < $today,
            ])->all(),
            'minApprovers' => Budget::MIN_APPROVERS,
        ]);
    }

    public function create(): Response
    {
        return $this->page(null);
    }

    public function show(string $id): Response
    {
        return $this->page(Budget::query()->with(['approvers.user:id,organization_id,name,disabled_at'])->findOrFail($id));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->data($request);
        $budget = DB::transaction(function () use ($data): Budget {
            $budget = Budget::query()->create($data);
            $this->log('budget.created', $budget);

            return $budget;
        });

        return redirect()->route('budgets.show', $budget->id)->with('status', 'Budget angelegt. Ordnen Sie jetzt mindestens zwei Personen zu.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id): void {
            $budget = Budget::query()->lockForUpdate()->findOrFail($id);
            abort_if($budget->involves($this->me()), 403);
            $budget->assertLockVersion($request->input('lock_version'));
            $budget->update($this->data($request));
            $this->log('budget.changed', $budget);
        });

        return redirect()->route('budgets.show', $id)->with('status', 'Budget gespeichert.');
    }

    private function page(?Budget $budget): Response
    {
        $me = $this->me();
        $today = LocalDate::today();
        $year = substr($today, 0, 4);
        $isInvolved = $budget !== null && $budget->involves($me);

        return Inertia::render('budgets/budget', [
            'budget' => $budget === null ? null : [
                ...$budget->only(['id', 'name', 'unit_id', 'account_code', 'valid_from', 'valid_until', 'lock_version']),
                'amount' => Decimal::fromHundredths($budget->amount_cents),
            ],
            'period' => ["{$year}-01-01", "{$year}-12-31"],
            'today' => $today,
            'isInvolved' => $isInvolved,
            'approvers' => $budget === null ? [] : $budget->approvers->sortBy([['valid_from', 'asc'], ['id', 'asc']])->map(fn (BudgetApprover $approver): array => [
                'id' => $approver->id,
                'name' => $approver->user->name,
                'level' => $approver->level->label(),
                'valid_from' => $approver->valid_from,
                'valid_until' => $approver->valid_until,
                'state' => match (true) {
                    $approver->valid_until < $today => 'over',
                    ! $approver->user->isActive() => 'locked',
                    $approver->valid_from > $today => 'planned',
                    default => 'current',
                },
            ])->values()->all(),
            'activeCount' => $budget === null ? 0 : $budget->approvers()->current()->distinct()->count('user_id'),
            'minApprovers' => Budget::MIN_APPROVERS,
            'units' => OrganizationUnit::query()->whereIn('unit_type', array_filter(UnitType::cases(), fn (UnitType $type): bool => $type->hasBudget()))->orderBy('unit_type')->orderBy('name')->get()
                ->map(fn (OrganizationUnit $unit): array => ['value' => $unit->id, 'label' => "{$unit->unit_type->label()} {$unit->name}"])->all(),
            'people' => $budget === null || $isInvolved ? [] : $this->people($me),
            'levels' => $this->choices(ApprovalLevel::cases()),
        ]);
    }

    /**
     * Namen der aktiven Konten zum Zuordnen, ohne die eigene Person; die E-Mail nur, wenn zwei gleich heissen.
     *
     * @return list<array{value: string, label: string}>
     */
    private function people(User $me): array
    {
        $users = User::query()->whereNull('disabled_at')->whereKeyNot($me->id)->orderBy('name')->orderBy('id')->get(['id', 'name', 'email']);
        $names = $users->countBy('name');

        return array_values($users->map(fn (User $user): array => ['value' => $user->id, 'label' => $names[$user->name] > 1 ? "{$user->name} ({$user->email})" : $user->name])->all());
    }

    /** @return array<string, mixed> */
    private function data(Request $request): array
    {
        $data = $request->validate([
            'unit_id' => ['bail', 'required', 'uuid', function (string $attribute, mixed $value, Closure $fail): void {
                if (OrganizationUnit::query()->whereKey($value)->first()?->unit_type->hasBudget() !== true) {
                    $fail('Bitte ein Schulhaus oder eine Fachschaft wählen.');
                }
            }],
            'name' => ['required', 'string', 'max:120'],
            'account_code' => ['nullable', 'string', 'max:40'],
            'valid_from' => ['required', 'date_format:Y-m-d'],
            'valid_until' => ['bail', 'required', 'date_format:Y-m-d', function (string $attribute, mixed $value, Closure $fail) use ($request): void {
                if ($value < $request->string('valid_from')->toString()) {
                    $fail('Das Ende liegt vor dem Beginn.');
                }
            }],
            'amount' => ['bail', 'required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                $cents = Decimal::toHundredths((string) $value);
                if ($cents === null || $cents > self::MAX_CENTS) {
                    $fail('Bitte einen Betrag in Franken eingeben, zum Beispiel 25000.');
                }
            }],
        ], [], ['unit_id' => 'Schulhaus oder Fachschaft', 'name' => 'Name', 'account_code' => 'Konto in der Buchhaltung', 'valid_from' => 'Gültig ab', 'valid_until' => 'Gültig bis', 'amount' => 'Kredit']);
        $data['amount_cents'] = Decimal::toHundredths($data['amount']);
        unset($data['amount']);

        return $data;
    }

    private function log(string $action, Budget $budget): void
    {
        LocalLogin::log($action, $budget->organization_id, new Actor('user', $this->me()->id), ['budget_id' => $budget->id]);
    }
}
