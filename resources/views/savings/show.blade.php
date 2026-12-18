@extends('layouts.app')

@section('content')
<div class="container welcome-page savings-page">
    <div class="page-main-btn-wrapper">
        <a href="{{ route('welcome') }}" class="btn btn-primary">🏠 Página principal</a>
        <a href="{{ route('savings.index') }}" class="btn btn-secondary">← Todos los ahorros</a>
    </div>

    <div class="main-container">
        <h1 class="title">{{ $goal->title }}</h1>
        @if($goal->description)
            <p class="card-text" style="margin-bottom: 1rem; color: #4b5563;">{{ $goal->description }}</p>
        @endif

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">
                <ul style="margin: 0; padding-left: 1.1rem;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $target = (float) $goal->target_amount;
            $remainingPercent = $target > 0 ? max(0, round(100 - $percent, 1)) : 0;
        @endphp

        <section class="savings-progress-card">
            <div class="savings-stats">
                @if($isAdmin)
                    <div>
                        <span class="savings-stat-label">Ahorrado</span>
                        <strong class="savings-stat-value">€ {{ number_format($totalSaved, 2, ',', '.') }}</strong>
                    </div>
                    <div>
                        <span class="savings-stat-label">Objetivo</span>
                        <strong class="savings-stat-value">€ {{ number_format($target, 2, ',', '.') }}</strong>
                    </div>
                    <div>
                        <span class="savings-stat-label">Falta</span>
                        <strong class="savings-stat-value">€ {{ number_format($remaining, 2, ',', '.') }}</strong>
                    </div>
                @else
                    <div>
                        <span class="savings-stat-label">Completado</span>
                        <strong class="savings-stat-value">{{ $percent }}%</strong>
                    </div>
                    <div>
                        <span class="savings-stat-label">Por alcanzar</span>
                        <strong class="savings-stat-value">{{ $remainingPercent }}%</strong>
                    </div>
                @endif
            </div>

            <div class="savings-bar-wrap savings-bar-wrap--lg" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                <div class="savings-bar-fill" style="width: {{ $percent }}%;"></div>
            </div>
            <p class="savings-percent">{{ $percent }}% completado</p>
        </section>

        <section class="savings-history">
            <h2 class="savings-section-title">Cómo vamos mes a mes</h2>
            @if($contributions->isEmpty())
                <p class="card-text" style="color: #6b7280;">Aún no hay aportes registrados.</p>
            @else
                @foreach($byYear as $year => $rows)
                    <h3 class="savings-year-title">{{ $year }}</h3>
                    <div class="savings-table-wrap">
                        <table class="savings-table">
                            <thead>
                                <tr>
                                    <th>Mes</th>
                                    <th>{{ $isAdmin ? 'Monto' : 'Aporte (% del objetivo)' }}</th>
                                    @if($isAdmin)
                                        <th></th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows->sortByDesc('month') as $row)
                                    @php
                                        $monthPercent = $target > 0
                                            ? min(100, round(((float) $row->amount / $target) * 100, 1))
                                            : 0;
                                    @endphp
                                    <tr>
                                        <td>{{ $row->monthLabel() }}</td>
                                        <td>
                                            @if($isAdmin)
                                                € {{ number_format((float) $row->amount, 2, ',', '.') }}
                                            @else
                                                {{ $monthPercent }}%
                                            @endif
                                        </td>
                                        @if($isAdmin)
                                            <td class="savings-actions">
                                                <form method="POST" action="{{ route('savings.contributions.destroy', [$goal, $row]) }}" onsubmit="return confirm('¿Eliminar este aporte?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-secondary" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">Eliminar</button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                    @if($isAdmin && $row->note)
                                        <tr>
                                            <td colspan="3" class="savings-note">{{ $row->note }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            @endif
        </section>

        @if($isAdmin)
            <section class="savings-admin">
                <h2 class="savings-section-title">Administración</h2>

                <div class="form-container" style="margin-bottom: 1.5rem;">
                    <div class="form-header">
                        <h3 class="form-title" style="font-size: 1.05rem;">Editar objetivo</h3>
                    </div>
                    <div class="form-content">
                        <form method="POST" action="{{ route('savings.update', $goal) }}" class="form-grid">
                            @csrf
                            @method('PUT')
                            <div class="form-group">
                                <label class="form-label" for="title">Título</label>
                                <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $goal->title) }}" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="target_amount">Monto objetivo (€)</label>
                                <input type="number" name="target_amount" id="target_amount" class="form-control"
                                       value="{{ old('target_amount', $goal->target_amount) }}"
                                       min="0" step="0.01" required>
                            </div>
                            <div class="form-group" style="grid-column: 1 / -1;">
                                <label class="form-label" for="description">Descripción</label>
                                <textarea name="description" id="description" class="form-control" rows="2">{{ old('description', $goal->description) }}</textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label" style="display: flex; align-items: center; gap: 0.4rem;">
                                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $goal->is_active))>
                                    Objetivo activo (visible en la lista)
                                </label>
                            </div>
                            <div class="form-group form-actions">
                                <button type="submit" class="btn btn-success">Guardar objetivo</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="form-container">
                    <div class="form-header">
                        <h3 class="form-title" style="font-size: 1.05rem;">Agregar / actualizar monto del mes</h3>
                    </div>
                    <div class="form-content">
                        <p class="card-text" style="margin-bottom: 0.75rem; color: #6b7280; font-size: 0.9rem;">
                            Si ya existe un monto para ese mes y año, se reemplaza.
                        </p>
                        <form method="POST" action="{{ route('savings.contributions.store', $goal) }}" class="form-grid">
                            @csrf
                            <div class="form-group">
                                <label class="form-label" for="year">Año</label>
                                <input type="number" name="year" id="year" class="form-control"
                                       value="{{ old('year', now()->year) }}" min="2000" max="2100" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="month">Mes</label>
                                <select name="month" id="month" class="form-select" required>
                                    @foreach([1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'] as $num => $label)
                                        <option value="{{ $num }}" @selected((int) old('month', now()->month) === $num)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="amount">Monto (€)</label>
                                <input type="number" name="amount" id="amount" class="form-control"
                                       value="{{ old('amount') }}" min="0" step="0.01" required>
                            </div>
                            <div class="form-group" style="grid-column: 1 / -1;">
                                <label class="form-label" for="note">Nota (opcional)</label>
                                <input type="text" name="note" id="note" class="form-control" value="{{ old('note') }}" maxlength="500">
                            </div>
                            <div class="form-group form-actions">
                                <button type="submit" class="btn btn-primary">Guardar monto</button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
        @endif
    </div>
</div>

<style>
.savings-page { max-width: 900px; }
.savings-progress-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 1.25rem 1.35rem;
    margin-bottom: 1.5rem;
}
.savings-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 0.75rem;
    margin-bottom: 1rem;
}
.savings-stat-label {
    display: block;
    font-size: 0.8rem;
    color: #6b7280;
    margin-bottom: 0.2rem;
}
.savings-stat-value {
    font-size: 1.1rem;
    color: #1e3a5f;
}
.savings-bar-wrap {
    height: 0.85rem;
    background: #e5e7eb;
    border-radius: 999px;
    overflow: hidden;
}
.savings-bar-wrap--lg { height: 1.35rem; }
.savings-bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #1d4ed8, #c9a227);
    border-radius: 999px;
    transition: width 0.35s ease;
}
.savings-percent {
    margin: 0.55rem 0 0;
    font-weight: 700;
    color: #1e3a5f;
    text-align: center;
}
.savings-section-title {
    font-size: 1.15rem;
    color: #1e3a5f;
    margin: 0 0 0.75rem;
}
.savings-year-title {
    font-size: 1rem;
    color: #374151;
    margin: 1rem 0 0.4rem;
}
.savings-table-wrap { overflow-x: auto; margin-bottom: 0.5rem; }
.savings-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.95rem;
}
.savings-table th,
.savings-table td {
    padding: 0.55rem 0.65rem;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
}
.savings-table th { background: #f8fafc; color: #1e3a5f; }
.savings-note { font-size: 0.85rem; color: #6b7280; padding-top: 0 !important; }
.savings-admin {
    margin-top: 2rem;
    padding-top: 1.25rem;
    border-top: 1px solid #e5e7eb;
}
.savings-actions { width: 1%; white-space: nowrap; }
.alert-success {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #6ee7b7;
    padding: 0.75rem 1rem;
    border-radius: 8px;
    margin-bottom: 1rem;
}
.alert-danger {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fca5a5;
    padding: 0.75rem 1rem;
    border-radius: 8px;
    margin-bottom: 1rem;
}
@media (max-width: 640px) {
    .savings-stats { grid-template-columns: 1fr; }
}
</style>
@endsection
