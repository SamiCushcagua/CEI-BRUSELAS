@extends('layouts.app')

@section('content')
<div class="container regulations-page">
    <div class="page-main-btn-wrapper">
        <a href="{{ route('welcome') }}" class="btn btn-primary">🏠 Página principal</a>
    </div>

    <h1 class="regulations-title">Reglamento interno</h1>
    <p class="regulations-desc">Reglas de la escuela bíblica. Todos los usuarios pueden consultarlas.</p>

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

    @if($regulations->isEmpty())
        <p class="regulations-empty">Todavía no hay reglamentos publicados.</p>
    @else
        <ol class="regulations-list">
            @foreach($regulations as $item)
                @php
                    $isEditing = $canManage && (int) request('edit') === (int) $item->id;
                @endphp
                <li class="regulations-item{{ $isEditing ? ' is-editing' : '' }}">
                    @if($isEditing)
                        <form method="POST" action="{{ route('regulations.update', $item) }}" class="regulations-form regulations-form--edit">
                            @csrf
                            @method('PUT')
                            <label for="edit-title-{{ $item->id }}">Título</label>
                            <input id="edit-title-{{ $item->id }}" type="text" name="title" required maxlength="255"
                                   value="{{ old('title', $item->title) }}">
                            <label for="edit-regulation-{{ $item->id }}">Reglamento</label>
                            <textarea id="edit-regulation-{{ $item->id }}" name="regulation" rows="4" required maxlength="5000">{{ old('regulation', $item->regulation) }}</textarea>
                            <div class="regulations-actions">
                                <button type="submit" class="btn btn-primary">Guardar</button>
                                <a href="{{ route('regulations.index') }}" class="regulations-btn-cancel">Cancelar</a>
                            </div>
                        </form>
                    @else
                        <h2 class="regulations-item-title">{{ $item->title }}</h2>
                        <p class="regulations-text">{{ $item->regulation }}</p>
                        @if($canManage)
                            <div class="regulations-actions">
                                <a href="{{ route('regulations.index', ['edit' => $item->id]) }}" class="btn btn-primary">Modificar</a>
                                <form method="POST" action="{{ route('regulations.destroy', $item) }}"
                                      onsubmit="return confirm('¿Eliminar este reglamento?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger">Eliminar</button>
                                </form>
                            </div>
                        @endif
                    @endif
                </li>
            @endforeach
        </ol>
    @endif

    @if($canManage)
        <form method="POST" action="{{ route('regulations.store') }}" class="regulations-form">
            @csrf
            <label for="title">Título</label>
            <input id="title" type="text" name="title" required maxlength="255"
                   value="{{ request()->filled('edit') ? '' : old('title') }}" placeholder="Título del reglamento">
            <label for="regulation">Reglamento</label>
            <textarea id="regulation" name="regulation" rows="4" required maxlength="5000"
                      placeholder="Escribe la regla...">{{ request()->filled('edit') ? '' : old('regulation') }}</textarea>
            <button type="submit" class="btn btn-primary">Agregar</button>
        </form>
    @endif
</div>
@endsection
