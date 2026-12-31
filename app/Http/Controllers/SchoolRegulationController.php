<?php

namespace App\Http\Controllers;

use App\Models\SchoolRegulation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SchoolRegulationController extends Controller
{
    public function index(): View
    {
        $regulations = SchoolRegulation::query()
            ->orderBy('id')
            ->get();

        return view('regulations.index', [
            'regulations' => $regulations,
            'canManage' => Auth::check() && (bool) Auth::user()->is_admin,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'regulation' => 'required|string|max:5000',
        ]);

        SchoolRegulation::query()->create([
            'created_by' => Auth::id(),
            'title' => trim($data['title']),
            'regulation' => trim($data['regulation']),
        ]);

        return redirect()->route('regulations.index')->with('success', 'Reglamento agregado.');
    }

    public function update(Request $request, SchoolRegulation $regulation): RedirectResponse
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'regulation' => 'required|string|max:5000',
        ]);

        $regulation->update([
            'title' => trim($data['title']),
            'regulation' => trim($data['regulation']),
        ]);

        return redirect()->route('regulations.index')->with('success', 'Reglamento actualizado.');
    }

    public function destroy(SchoolRegulation $regulation): RedirectResponse
    {
        $this->authorizeAdmin();

        $regulation->delete();

        return redirect()->route('regulations.index')->with('success', 'Reglamento eliminado.');
    }

    private function authorizeAdmin(): void
    {
        if (! Auth::check() || ! Auth::user()->is_admin) {
            abort(403, 'Solo administradores pueden gestionar los reglamentos.');
        }
    }
}
