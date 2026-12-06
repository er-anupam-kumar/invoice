<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());

        $expenses = Expense::query()
            ->where('business_id', $business->id)
            ->with('category')
            ->latest('expense_date')
            ->latest('id')
            ->paginate(20);
        $categories = ExpenseCategory::query()
            ->where(function ($query) use ($business) {
                $query->where('business_id', $business->id)
                    ->orWhere(function ($query) use ($business) {
                        $query->whereNull('business_id')->where('vendor_id', $business->vendor_id);
                    });
            })
            ->orderBy('name')
            ->get();
        $totalExpenses = Expense::query()->where('business_id', $business->id)->sum('amount');

        return view('business.expenses.index', compact('expenses', 'categories', 'totalExpenses'));
    }

    public function store(Request $request, AuditLogger $auditor): RedirectResponse
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:expense_categories,id'],
            'category_name' => ['nullable', 'string', 'max:100'],
            'expense_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'method' => ['required', Rule::in(['cash', 'bank_transfer', 'upi', 'cheque', 'card', 'other'])],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $category = null;
        if (! empty($validated['category_id'])) {
            $category = ExpenseCategory::query()
                ->where(function ($query) use ($business) {
                    $query->where('business_id', $business->id)
                        ->orWhere(function ($query) use ($business) {
                            $query->whereNull('business_id')->where('vendor_id', $business->vendor_id);
                        });
                })
                ->find($validated['category_id']);

            if (! $category) {
                throw ValidationException::withMessages([
                    'category_id' => 'Choose an expense category available to this business.',
                ]);
            }
        }

        $expense = DB::transaction(function () use ($validated, $business, $category): Expense {
            if (! $category && ! empty($validated['category_name'])) {
                $category = ExpenseCategory::firstOrCreate(
                    ['business_id' => $business->id, 'name' => trim($validated['category_name'])],
                    ['vendor_id' => $business->vendor_id],
                );
            }

            return Expense::create([
                'vendor_id' => $business->vendor_id,
                'business_id' => $business->id,
                'category_id' => $category?->id,
                'expense_date' => $validated['expense_date'],
                'amount' => $validated['amount'],
                'method' => $validated['method'],
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        $auditor->record($request, 'expense.created', Expense::class, $expense->id, null, $expense->only([
            'category_id', 'expense_date', 'amount', 'method', 'reference',
        ]));

        return redirect()->route('business.expenses.index')->with('success', 'Expense recorded.');
    }

    public function destroy(Request $request, Expense $expense, AuditLogger $auditor): RedirectResponse
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());
        abort_unless($expense->business_id === $business->id, 404);
        $before = $expense->only(['category_id', 'expense_date', 'amount', 'method', 'reference']);

        $expense->delete();
        $auditor->record($request, 'expense.deleted', Expense::class, $expense->id, $before, null);

        return back()->with('success', 'Expense deleted.');
    }

    private function authorizeManagement(User $user): void
    {
        abort_unless(
            $user->vendor_id && ($user->hasRole('Vendor Owner') || $user->can('Manage expenses')),
            403,
        );
    }
}
