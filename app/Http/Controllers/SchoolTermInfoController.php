<?php

namespace App\Http\Controllers;

use App\Models\SchoolTermActivity;
use App\Models\SchoolTermMilestone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SchoolTermInfoController extends Controller
{
    public function index(): View
    {
        $this->ensureMilestones();

        $milestones = SchoolTermMilestone::query()
            ->orderByRaw("FIELD(slot, 'start', 'exam1', 'exam2')")
            ->get()
            ->keyBy('slot');

        $activities = SchoolTermActivity::query()
            ->orderBy('event_date')
            ->orderBy('id')
            ->get()
            ->groupBy('section');

        return view('term-info.index', [
            'milestones' => $milestones,
            'activitiesAfterStart' => $activities->get('after_start', collect()),
            'activitiesAfterExam1' => $activities->get('after_exam1', collect()),
            'canManage' => Auth::check() && (bool) Auth::user()->is_admin,
        ]);
    }

    public function updateMilestone(Request $request, SchoolTermMilestone $milestone): RedirectResponse
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'title' => 'required|string|max:120',
            'event_date' => 'required|date',
        ]);

        $milestone->update([
            'title' => trim($data['title']),
            'event_date' => $data['event_date'],
        ]);

        return redirect()->route('term-info.index')->with('success', 'Punto actualizado.');
    }

    public function storeActivity(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'section' => 'required|in:after_start,after_exam1',
            'title' => 'required|string|max:255',
            'event_date' => 'required|date',
        ]);

        SchoolTermActivity::query()->create([
            'section' => $data['section'],
            'title' => trim($data['title']),
            'event_date' => $data['event_date'],
        ]);

        return redirect()->route('term-info.index')->with('success', 'Actividad agregada.');
    }

    public function updateActivity(Request $request, SchoolTermActivity $activity): RedirectResponse
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'event_date' => 'required|date',
        ]);

        $activity->update([
            'title' => trim($data['title']),
            'event_date' => $data['event_date'],
        ]);

        return redirect()->route('term-info.index')->with('success', 'Actividad actualizada.');
    }

    public function destroyActivity(SchoolTermActivity $activity): RedirectResponse
    {
        $this->authorizeAdmin();

        $activity->delete();

        return redirect()->route('term-info.index')->with('success', 'Actividad eliminada.');
    }

    private function ensureMilestones(): void
    {
        $defaults = [
            'start' => 'INICIO',
            'exam1' => '1er EXAMEN',
            'exam2' => '2do EXAMEN',
        ];

        foreach ($defaults as $slot => $title) {
            SchoolTermMilestone::query()->firstOrCreate(
                ['slot' => $slot],
                ['title' => $title]
            );
        }
    }

    private function authorizeAdmin(): void
    {
        if (! Auth::check() || ! Auth::user()->is_admin) {
            abort(403, 'Solo administradores pueden gestionar la información general.');
        }
    }
}
