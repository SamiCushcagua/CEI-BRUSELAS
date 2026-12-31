@extends('layouts.app')

@section('content')
@php
    $meses = [1=>'enero',2=>'febrero',3=>'marzo',4=>'abril',5=>'mayo',6=>'junio',7=>'julio',8=>'agosto',9=>'septiembre',10=>'octubre',11=>'noviembre',12=>'diciembre'];
    $dias = [1=>'LUNES',2=>'MARTES',3=>'MIÉRCOLES',4=>'JUEVES',5=>'VIERNES',6=>'SÁBADO',7=>'DOMINGO'];
    $fechaLarga = function ($date) use ($meses, $dias) {
        if (! $date) {
            return 'Sin fecha';
        }
        return $dias[(int) $date->dayOfWeekIso].' '.$date->day.' de '.$meses[(int) $date->month];
    };
    $fechaCorta = function ($date) {
        return $date ? $date->format('d/m') : '';
    };
@endphp

<div class="container term-info-page">
    <div class="page-main-btn-wrapper">
        <a href="{{ route('welcome') }}" class="btn btn-primary">🏠 Página principal</a>
    </div>

    <h1 class="term-info-title">Organización del trimestre</h1>
    <p class="term-info-desc">Información general de la escuela bíblica: inicio, exámenes y actividades.</p>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $blocks = [
            [
                'slot' => 'start',
                'milestone' => $milestones['start'] ?? null,
                'section' => 'after_start',
                'activities' => $activitiesAfterStart,
                'addLabel' => 'Agregar actividad entre el inicio y el 1er examen',
            ],
            [
                'slot' => 'exam1',
                'milestone' => $milestones['exam1'] ?? null,
                'section' => 'after_exam1',
                'activities' => $activitiesAfterExam1,
                'addLabel' => 'Agregar actividad entre el 1er examen y el 2do examen',
            ],
            [
                'slot' => 'exam2',
                'milestone' => $milestones['exam2'] ?? null,
                'section' => null,
                'activities' => collect(),
                'addLabel' => null,
            ],
        ];
    @endphp

    @foreach($blocks as $block)
        @php $milestone = $block['milestone']; @endphp
        @if($milestone)
            <section class="term-info-block">
                @if($canManage && (int) request('edit_milestone') === (int) $milestone->id)
                    <form method="POST" action="{{ route('term-info.milestones.update', $milestone) }}" class="term-info-form">
                        @csrf
                        @method('PUT')
                        <label>Título del punto fijo</label>
                        <input type="text" name="title" required maxlength="120" value="{{ old('title', $milestone->title) }}">
                        <label>Fecha</label>
                        <input type="date" name="event_date" required value="{{ old('event_date', optional($milestone->event_date)->format('Y-m-d')) }}">
                        <div class="term-info-actions">
                            <button type="submit" class="btn btn-primary">Guardar</button>
                            <a href="{{ route('term-info.index') }}" class="term-info-cancel">Cancelar</a>
                        </div>
                    </form>
                @else
                    <div class="term-info-milestone">
                        <span class="term-info-milestone-title">{{ $milestone->title }}</span>
                        <span class="term-info-dots" aria-hidden="true"></span>
                        <span class="term-info-milestone-date">{{ $fechaLarga($milestone->event_date) }}</span>
                    </div>
                    @if($canManage)
                        <div class="term-info-actions">
                            <a href="{{ route('term-info.index', ['edit_milestone' => $milestone->id]) }}" class="btn btn-primary">Modificar</a>
                        </div>
                    @endif
                @endif

                @if($block['section'])
                    <ul class="term-info-activities">
                        @forelse($block['activities'] as $activity)
                            <li class="term-info-activity">
                                @if($canManage && (int) request('edit_activity') === (int) $activity->id)
                                    <form method="POST" action="{{ route('term-info.activities.update', $activity) }}" class="term-info-form">
                                        @csrf
                                        @method('PUT')
                                        <label>Fecha</label>
                                        <input type="date" name="event_date" required value="{{ old('event_date', $activity->event_date->format('Y-m-d')) }}">
                                        <label>Actividad</label>
                                        <input type="text" name="title" required maxlength="255" value="{{ old('title', $activity->title) }}">
                                        <div class="term-info-actions">
                                            <button type="submit" class="btn btn-primary">Guardar</button>
                                            <a href="{{ route('term-info.index') }}" class="term-info-cancel">Cancelar</a>
                                        </div>
                                    </form>
                                @else
                                    <span class="term-info-activity-date">{{ $fechaCorta($activity->event_date) }}</span>
                                    <span class="term-info-activity-title">{{ $activity->title }}</span>
                                    @if($canManage)
                                        <div class="term-info-actions">
                                            <a href="{{ route('term-info.index', ['edit_activity' => $activity->id]) }}" class="btn btn-primary">Modificar</a>
                                            <form method="POST" action="{{ route('term-info.activities.destroy', $activity) }}"
                                                  onsubmit="return confirm('¿Eliminar esta actividad?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-danger">Eliminar</button>
                                            </form>
                                        </div>
                                    @endif
                                @endif
                            </li>
                        @empty
                            <li class="term-info-empty">No hay actividades en este tramo.</li>
                        @endforelse
                    </ul>

                    @if($canManage)
                        <form method="POST" action="{{ route('term-info.activities.store') }}" class="term-info-form term-info-form--add">
                            @csrf
                            <input type="hidden" name="section" value="{{ $block['section'] }}">
                            <strong>{{ $block['addLabel'] }}</strong>
                            <label>Fecha</label>
                            <input type="date" name="event_date" required value="{{ old('section') === $block['section'] ? old('event_date') : '' }}">
                            <label>Actividad</label>
                            <input type="text" name="title" required maxlength="255" value="{{ old('section') === $block['section'] ? old('title') : '' }}"
                                   placeholder="Ej. Noche de clamor 19:00-22:00">
                            <button type="submit" class="btn btn-primary">Agregar</button>
                        </form>
                    @endif
                @endif
            </section>
        @endif
    @endforeach
</div>
@endsection
