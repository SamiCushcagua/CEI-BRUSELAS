<?php

namespace App\Http\Controllers;

use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SavingsController extends Controller
{
    public function index(): View
    {
        if (! Auth::check()) {
            abort(403);
        }

        $goals = SavingsGoal::query()
            ->where('is_active', true)
            ->withSum('contributions as total_saved', 'amount')
            ->orderBy('title')
            ->get()
            ->map(function (SavingsGoal $goal) {
                $total = (float) ($goal->total_saved ?? 0);
                $target = (float) $goal->target_amount;
                $goal->computed_total = $total;
                $goal->computed_remaining = max(0, $target - $total);
                $goal->computed_percent = $target > 0
                    ? min(100, round(($total / $target) * 100, 1))
                    : 0;

                return $goal;
            });

        return view('savings.index', [
            'goals' => $goals,
            'isAdmin' => (bool) Auth::user()->is_admin,
        ]);
    }

    public function show(SavingsGoal $goal): View
    {
        if (! Auth::check()) {
            abort(403);
        }

        if (! $goal->is_active && ! Auth::user()->is_admin) {
            abort(404);
        }

        $contributions = $goal->contributions()
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        $totalSaved = (float) $contributions->sum('amount');
        $target = (float) $goal->target_amount;
        $remaining = max(0, $target - $totalSaved);
        $percent = $target > 0
            ? min(100, round(($totalSaved / $target) * 100, 1))
            : 0;

        return view('savings.show', [
            'goal' => $goal,
            'contributions' => $contributions,
            'byYear' => $contributions->groupBy('year'),
            'totalSaved' => $totalSaved,
            'remaining' => $remaining,
            'percent' => $percent,
            'isAdmin' => (bool) Auth::user()->is_admin,
        ]);
    }

    public function storeGoal(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'title' => 'required|string|max:120',
            'description' => 'nullable|string|max:2000',
            'target_amount' => 'required|numeric|min:0|max:999999999.99',
        ]);

        $goal = SavingsGoal::query()->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'target_amount' => $data['target_amount'],
            'is_active' => true,
        ]);

        return redirect()->route('savings.show', $goal)->with('success', 'Objetivo de ahorro creado.');
    }

    public function updateGoal(Request $request, SavingsGoal $goal): RedirectResponse
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'title' => 'required|string|max:120',
            'description' => 'nullable|string|max:2000',
            'target_amount' => 'required|numeric|min:0|max:999999999.99',
            'is_active' => 'nullable|boolean',
        ]);

        $goal->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'target_amount' => $data['target_amount'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('savings.show', $goal)->with('success', 'Objetivo actualizado.');
    }

    public function storeContribution(Request $request, SavingsGoal $goal): RedirectResponse
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'year' => 'required|integer|min:2000|max:2100',
            'month' => 'required|integer|min:1|max:12',
            'amount' => 'required|numeric|min:0|max:999999999.99',
            'note' => 'nullable|string|max:500',
        ]);

        SavingsContribution::updateOrCreate(
            [
                'savings_goal_id' => $goal->id,
                'year' => (int) $data['year'],
                'month' => (int) $data['month'],
            ],
            [
                'amount' => $data['amount'],
                'note' => $data['note'] ?? null,
                'created_by' => Auth::id(),
            ]
        );

        return redirect()->route('savings.show', $goal)->with('success', 'Monto del mes guardado.');
    }

    public function destroyContribution(SavingsGoal $goal, SavingsContribution $contribution): RedirectResponse
    {
        $this->authorizeAdmin();

        if ((int) $contribution->savings_goal_id !== (int) $goal->id) {
            abort(404);
        }

        $contribution->delete();

        return redirect()->route('savings.show', $goal)->with('success', 'Aporte eliminado.');
    }

    private function authorizeAdmin(): void
    {
        if (! Auth::check() || ! Auth::user()->is_admin) {
            abort(403, 'Solo administradores pueden modificar los ahorros.');
        }
    }
}
