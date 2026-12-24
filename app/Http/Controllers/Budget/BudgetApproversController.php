<?php

namespace App\Http\Controllers\Budget;

use App\Enums\ApprovalLevel;
use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\BudgetApprover;
use App\Models\User;
use App\Support\LocalDate;
use Carbon\CarbonImmutable;
use Closure;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Data\Actor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Zuständigkeiten eines Budgets. Niemand ordnet sich selbst zu, und wer zuständig ist, ändert die Zuständigkeiten nicht
 * (Funktionstrennung, KONZEPT-SHOP Kapitel 4). Die Zeile des Budgets ist gesperrt, solange geprüft und geschrieben wird.
 */
class BudgetApproversController extends Controller
{
    public function store(Request $request, string $id): RedirectResponse
    {
        // PostgreSQL findet eine Kennung auch gross geschrieben; der Vergleich mit der eigenen Person braucht eine Form
        if (is_string($userId = $request->input('user_id'))) {
            $request->merge(['user_id' => Str::lower($userId)]);
        }
        $data = $request->validate([
            'user_id' => ['bail', 'required', 'uuid', function (string $attribute, mixed $value, Closure $fail): void {
                if ($value === $this->me()->id) {
                    $fail('Sie können sich nicht selbst zuordnen.');
                } elseif (! User::query()->whereKey($value)->whereNull('disabled_at')->exists()) {
                    $fail('Diese Person hat kein aktives Konto.');
                }
            }],
            'level' => ['required', Rule::enum(ApprovalLevel::class)],
            'valid_from' => ['bail', 'required', 'date_format:Y-m-d', function (string $attribute, mixed $value, Closure $fail): void {
                if ($value < LocalDate::today()) {
                    $fail('Eine Zuständigkeit beginnt frühestens heute.');
                }
            }],
            'valid_until' => ['bail', 'required', 'date_format:Y-m-d', function (string $attribute, mixed $value, Closure $fail) use ($request): void {
                if ($value < $request->string('valid_from')->toString()) {
                    $fail('Das Ende liegt vor dem Beginn.');
                }
            }],
        ], [], ['user_id' => 'Person', 'level' => 'Stufe', 'valid_from' => 'Zuständig ab', 'valid_until' => 'Zuständig bis']);

        DB::transaction(function () use ($id, $data): void {
            $budget = $this->budget($id);
            $overlap = $budget->approvers()->where('user_id', $data['user_id'])->where('level', $data['level'])
                ->where('valid_until', '>=', $data['valid_from'])->where('valid_from', '<=', $data['valid_until'])->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['user_id' => 'Diese Person ist in dieser Zeit schon für diese Stufe zuständig.']);
            }
            $approver = $budget->approvers()->create($data);
            $this->log('budget.approver_assigned', $approver);
        });

        return redirect()->route('budgets.show', $id)->with('status', 'Person zugeordnet.');
    }

    /** Sofort beenden: Gestern war der letzte Tag. Was heute oder später beginnt, galt noch nie einen ganzen Tag und fällt weg. */
    public function end(string $id, string $approver): RedirectResponse
    {
        DB::transaction(function () use ($id, $approver): void {
            $row = $this->budget($id)->approvers()->whereKey($approver)->firstOrFail();
            $today = LocalDate::today();
            abort_if($row->valid_until < $today, 404);
            if ($row->valid_from >= $today) {
                $row->delete();
            } else {
                $row->update(['valid_until' => CarbonImmutable::parse($today)->subDay()->toDateString()]);
            }
            $this->log('budget.approver_ended', $row);
        });

        return redirect()->route('budgets.show', $id)->with('status', 'Zuständigkeit beendet.');
    }

    private function budget(string $id): Budget
    {
        $budget = Budget::query()->lockForUpdate()->findOrFail($id);
        abort_if($budget->involves($this->me()), 403);

        return $budget;
    }

    private function log(string $action, BudgetApprover $approver): void
    {
        LocalLogin::log($action, $approver->organization_id, new Actor('user', $this->me()->id), ['user_id' => $approver->user_id, 'budget_id' => $approver->budget_id, 'level' => $approver->level->value]);
    }
}
