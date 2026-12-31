@php
    $visibleEvents = $visibleEvents ?? collect();
    $pastEvents = $pastEvents ?? collect();
    $canManageEvents = auth()->check() && (bool) auth()->user()->is_admin;
    $editingEvent = null;
    if ($canManageEvents && request()->filled('edit_event')) {
        $editingEvent = $visibleEvents->firstWhere('id', (int) request('edit_event'))
            ?? $pastEvents->firstWhere('id', (int) request('edit_event'))
            ?? \App\Models\SchoolEvent::query()->find((int) request('edit_event'));
    }

    $mesesEs = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
        5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
        9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    ];
    $fechaLarga = function ($date) use ($mesesEs) {
        if (! $date) {
            return '';
        }
        return $date->day.' de '.$mesesEs[(int) $date->month].' de '.$date->year;
    };
@endphp

<section class="school-events-section" aria-label="Eventos CEI">
    <h2 class="school-events-title">Eventos CEI</h2>

    @if(session('success'))
        <div class="school-events-alert school-events-alert--ok">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="school-events-alert school-events-alert--err">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($visibleEvents->isEmpty())
        <p class="school-events-empty">No hay eventos próximos por ahora.</p>
    @else
        <div class="school-events-scroll" role="list">
            @foreach($visibleEvents as $event)
                <article class="school-event-card{{ $event->is_featured ? ' is-featured' : '' }}" role="listitem">
                    @if($event->is_featured)
                        <span class="school-event-badge">Destacado</span>
                    @endif
                    <div class="school-event-body">
                        <h3 class="school-event-title">{{ $event->title }}</h3>
                        <p class="school-event-when">FECHA: {{ $fechaLarga($event->event_date) }}</p>
                        <p class="school-event-text">{{ $event->body }}</p>
                    </div>
                    @if($canManageEvents)
                        <div class="school-event-admin-actions">
                            <a href="{{ route('welcome', ['edit_event' => $event->id]) }}#school-event-form" class="school-event-btn school-event-btn--edit">Editar</a>
                            <form method="POST" action="{{ route('school-events.feature', $event) }}">
                                @csrf
                                <button type="submit" class="school-event-btn school-event-btn--feature">
                                    {{ $event->is_featured ? 'Quitar destacado' : 'Poner primero' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('school-events.destroy', $event) }}" onsubmit="return confirm('¿Borrar este evento?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="school-event-btn school-event-btn--delete">Borrar</button>
                            </form>
                        </div>
                    @endif
                    @if($event->image_path)
                        <div class="school-event-image-wrap">
                            <img src="{{ asset('storage/'.$event->image_path) }}" alt="{{ $event->title }}" class="school-event-image">
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    @endif

    @if($canManageEvents)
        <div class="school-event-form-wrap" id="school-event-form">
            <h3 class="school-event-form-title">
                @if($editingEvent)
                    Editando: {{ $editingEvent->title }}
                @else
                    Publicar un evento
                @endif
            </h3>
            @if($editingEvent)
                <p class="school-event-edit-hint">Cambia los datos y pulsa <strong>Guardar cambios</strong>.</p>
            @endif
            <form method="POST"
                  action="{{ $editingEvent ? route('school-events.update', $editingEvent) : route('school-events.store') }}"
                  enctype="multipart/form-data"
                  class="school-event-form">
                @csrf
                @if($editingEvent)
                    @method('PUT')
                @endif

                <label for="event_title">Título</label>
                <input type="text" name="title" id="event_title" required maxlength="160"
                       value="{{ old('title', $editingEvent->title ?? '') }}">

                <label for="event_body">Descripción</label>
                <textarea name="body" id="event_body" rows="4" required maxlength="4000">{{ old('body', $editingEvent->body ?? '') }}</textarea>

                <label for="event_date">Fecha del evento</label>
                <input type="date" name="event_date" id="event_date" required
                       value="{{ old('event_date', optional($editingEvent?->event_date)->format('Y-m-d')) }}">
                <small>El anuncio se oculta ese mismo día a las 23:59.</small>

                <label for="event_image">Foto (opcional)</label>
                <input type="file" name="image" id="event_image" accept="image/jpeg,image/png,image/gif,image/webp">
                @if($editingEvent && $editingEvent->image_path)
                    <div class="school-event-current-image">
                        <img src="{{ asset('storage/'.$editingEvent->image_path) }}" alt="">
                        <label class="school-event-check">
                            <input type="checkbox" name="remove_image" value="1">
                            Quitar foto actual
                        </label>
                    </div>
                @endif

                <label class="school-event-check">
                    <input type="checkbox" name="is_featured" value="1"
                           @checked(old('is_featured', $editingEvent->is_featured ?? false))>
                    Poner en primera fila
                </label>

                <div class="school-event-form-actions">
                    <button type="submit" class="school-event-btn school-event-btn--save">
                        {{ $editingEvent ? 'Guardar cambios' : 'Publicar evento' }}
                    </button>
                    @if($editingEvent)
                        <a href="{{ route('welcome') }}" class="school-event-btn school-event-btn--edit">Cancelar</a>
                    @endif
                </div>
            </form>
        </div>

        @if($pastEvents->isNotEmpty())
            <details class="school-events-past">
                <summary>Eventos pasados ({{ $pastEvents->count() }})</summary>
                <div class="school-events-scroll">
                    @foreach($pastEvents as $event)
                        <article class="school-event-card is-past">
                            <div class="school-event-body">
                                <h3 class="school-event-title">{{ $event->title }}</h3>
                                <p class="school-event-when">FECHA {{ $fechaLarga($event->event_date) }}</p>
                                <p class="school-event-text">{{ $event->body }}</p>
                            </div>
                            <div class="school-event-admin-actions">
                                <a href="{{ route('welcome', ['edit_event' => $event->id]) }}#school-event-form" class="school-event-btn school-event-btn--edit">Editar</a>
                                <form method="POST" action="{{ route('school-events.destroy', $event) }}" onsubmit="return confirm('¿Borrar este evento?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="school-event-btn school-event-btn--delete">Borrar</button>
                                </form>
                            </div>
                            @if($event->image_path)
                                <div class="school-event-image-wrap">
                                    <img src="{{ asset('storage/'.$event->image_path) }}" alt="{{ $event->title }}" class="school-event-image">
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            </details>
        @endif
    @endif
</section>

@if($canManageEvents && $editingEvent)
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('school-event-form');
    if (form) form.scrollIntoView({ behavior: 'smooth', block: 'start' });
});
</script>
@endif

<style>
.school-events-section { margin: 1.75rem 0 0.5rem; }
.school-events-title {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    margin: 0 0 0.95rem;
    padding: 0 0 0.55rem;
    border-bottom: 2px solid #e8edf3;
    color: #1e3a5f;
    font-size: 1.4rem;
    font-weight: 800;
    letter-spacing: 0.03em;
    line-height: 1.2;
}
.school-events-title::before {
    content: "";
    width: 0.38rem;
    height: 1.25rem;
    border-radius: 999px;
    background: linear-gradient(180deg, #c9a227 0%, #1e3a5f 100%);
    flex-shrink: 0;
}
.school-events-title::after {
    content: "";
    flex: 1;
    height: 2px;
    margin-left: 0.35rem;
    background: linear-gradient(90deg, #c9a227 0%, rgba(201, 162, 39, 0) 100%);
}
.school-events-empty { color: #6b7280; margin: 0.5rem 0 1rem; }
.school-events-alert {
    padding: 0.7rem 0.9rem;
    border-radius: 8px;
    margin-bottom: 0.75rem;
}
.school-events-alert--ok { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
.school-events-alert--err { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
.school-events-alert ul { margin: 0; padding-left: 1.1rem; }
.school-events-scroll {
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
    max-height: none;
    overflow: visible;
    padding: 0.15rem 0.25rem 0.5rem 0;
}
.school-event-card {
    position: relative;
    flex: 0 0 auto;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.06);
}
.school-event-card.is-featured {
    border-color: #c9a227;
    box-shadow: 0 0 0 2px rgba(201, 162, 39, 0.25);
}
.school-event-card.is-past { opacity: 0.82; }
.school-event-badge {
    position: absolute;
    top: 0.6rem;
    right: 0.6rem;
    background: #c9a227;
    color: #1f2937;
    font-size: 0.72rem;
    font-weight: 1000;
    padding: 0.2rem 0.5rem;
    border-radius: 999px;
}
.school-event-image-wrap {
    display: flex;
    justify-content: center;
    align-items: flex-start;
    width: 100%;
    margin: 0;
    padding: 0;
    background: #f8fafc;
    box-sizing: border-box;
    overflow: visible;
}
.school-event-image {
    display: block;
    width: auto;
    height: auto;
    max-width: 100%;
    max-height: 75vh;
    margin: 0;
    padding: 0;
    object-fit: contain;
    object-position: center;
}
.school-event-body { padding: 0.85rem 1rem 0.7rem; }
.school-event-when {
    display: inline-block;
    margin: 0 0 0.55rem;
    padding: 0.35rem 0.7rem;
    border-radius: 8px;
    background: #fef3c7;
    border: 1px solid #f59e0b;
    color: #92400e;
    font-size: 0.95rem;
    font-weight: 800;
}
.school-event-edit-hint {
    margin: 0 0 0.75rem;
    color: #4b5563;
    font-size: 0.9rem;
}
.school-event-title {
    display: block;
    margin: 0 0 0.5rem;
    font-size: 1.28rem;
    font-weight: 800;
    color: #1e3a5f !important;
    line-height: 1.25;
    letter-spacing: 0.01em;
    overflow-wrap: anywhere;
}
.school-event-card.is-featured .school-event-title {
    padding-right: 5.4rem;
}
.school-event-title::after {
    content: "";
    display: block;
    width: 3.4rem;
    height: 3px;
    margin-top: 0.38rem;
    border-radius: 999px;
    background: linear-gradient(90deg, #c9a227 0%, #1e3a5f 100%);
}
.school-event-text {
    margin: 0;
    color: #374151;
    line-height: 1.45;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.school-event-admin-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    padding: 0 1rem 0.85rem;
}
.school-event-admin-actions form { display: inline; }
.school-event-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.4rem 0.75rem;
    border-radius: 8px;
    border: 1px solid transparent;
    font-size: 0.85rem;
    font-weight: 600;
    text-decoration: none !important;
    cursor: pointer;
    line-height: 1.2;
}
.school-event-btn--edit {
    background: #e5e7eb;
    color: #1f2937 !important;
    border-color: #d1d5db;
}
.school-event-btn--feature {
    background: #2563eb;
    color: #fff !important;
}
.school-event-btn--delete {
    background: #fee2e2;
    color: #991b1b !important;
    border-color: #fca5a5;
}
.school-event-btn--save {
    background: #15803d;
    color: #fff !important;
}
.school-event-form-wrap {
    margin-top: 1.15rem;
    padding: 1rem;
    background: #f8fafc;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
}
.school-event-form-title { margin: 0 0 0.75rem; color: #1e3a5f; font-size: 1.05rem; }
.school-event-form label { display: block; font-weight: 600; margin: 0.55rem 0 0.25rem; color: #1f2937; }
.school-event-form input[type="text"],
.school-event-form input[type="date"],
.school-event-form input[type="datetime-local"],
.school-event-form textarea,
.school-event-form input[type="file"] {
    width: 100%;
    box-sizing: border-box;
    padding: 0.45rem 0.55rem;
    border: 1px solid #d1d5db;
    border-radius: 8px;
}
.school-event-form small { display: block; color: #6b7280; font-size: 0.78rem; margin-top: 0.25rem; }
.school-event-check { display: flex !important; align-items: center; gap: 0.4rem; font-weight: 500 !important; }
.school-event-current-image { margin-top: 0.5rem; }
.school-event-current-image img { max-width: 180px; border-radius: 8px; display: block; margin-bottom: 0.35rem; }
.school-event-form-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.9rem; }
.school-events-past { margin-top: 1rem; }
.school-events-past summary { cursor: pointer; font-weight: 600; color: #1e3a5f; margin-bottom: 0.6rem; }
@media (max-width: 640px) {
    .school-events-scroll { max-height: none; }
    .school-event-image { max-width: 100%; max-height: 70vh; height: auto; }
}
</style>
