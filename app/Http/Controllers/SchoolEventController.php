<?php

namespace App\Http\Controllers;

use App\Models\SchoolEvent;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SchoolEventController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeEventManager();

        $data = $this->validated($request);
        $data['image_path'] = $this->storeImage($request);
        $data['created_by'] = Auth::id();
        $data['is_featured'] = $request->boolean('is_featured');

        DB::transaction(function () use ($data) {
            if ($data['is_featured']) {
                SchoolEvent::query()->update(['is_featured' => false]);
            }
            SchoolEvent::query()->create($data);
        });

        return redirect()->route('welcome')->with('success', 'Evento publicado.');
    }

    public function update(Request $request, SchoolEvent $event): RedirectResponse
    {
        $this->authorizeEventManager();

        $data = $this->validated($request);
        $data['is_featured'] = $request->boolean('is_featured');

        if ($request->boolean('remove_image') && $event->image_path) {
            Storage::disk('public')->delete($event->image_path);
            $data['image_path'] = null;
        }

        if ($request->hasFile('image')) {
            if ($event->image_path) {
                Storage::disk('public')->delete($event->image_path);
            }
            $data['image_path'] = $this->storeImage($request);
        }

        DB::transaction(function () use ($event, $data) {
            if ($data['is_featured']) {
                SchoolEvent::query()->where('id', '!=', $event->id)->update(['is_featured' => false]);
            }
            $event->update($data);
        });

        return redirect()->route('welcome')->with('success', 'Evento actualizado.');
    }

    public function destroy(SchoolEvent $event): RedirectResponse
    {
        $this->authorizeEventManager();

        if ($event->image_path) {
            Storage::disk('public')->delete($event->image_path);
        }
        $event->delete();

        return redirect()->route('welcome')->with('success', 'Evento eliminado.');
    }

    public function feature(SchoolEvent $event): RedirectResponse
    {
        $this->authorizeEventManager();

        DB::transaction(function () use ($event) {
            if ($event->is_featured) {
                $event->update(['is_featured' => false]);
            } else {
                SchoolEvent::query()->update(['is_featured' => false]);
                $event->update(['is_featured' => true]);
            }
        });

        $message = $event->fresh()->is_featured
            ? 'Evento puesto en primera fila.'
            : 'Evento ya no está destacado.';

        return redirect()->route('welcome')->with('success', $message);
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'title' => 'required|string|max:160',
            'body' => 'required|string|max:4000',
            'event_date' => 'required|date',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
            'is_featured' => 'nullable|boolean',
        ]);

        // Caduca el mismo día del evento a las 23:59 (hora de Bruselas).
        $eventDate = Carbon::parse($validated['event_date'], 'Europe/Brussels')->startOfDay();
        $expiresAt = $eventDate->copy()->setTime(23, 59, 59)->utc();

        return [
            'title' => $validated['title'],
            'body' => $validated['body'],
            'event_date' => $eventDate->toDateString(),
            'expires_at' => $expiresAt,
        ];
    }

    private function storeImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        return $request->file('image')->store('events', 'public');
    }

    /**
     * Hoy solo admin. Más adelante se puede cambiar a un permiso "crear eventos".
     */
    private function authorizeEventManager(): void
    {
        if (! Auth::check() || ! Auth::user()->is_admin) {
            abort(403, 'Solo administradores pueden gestionar los eventos.');
        }
    }
}
