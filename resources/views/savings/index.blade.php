@extends('layouts.app')

@section('content')
<div class="container welcome-page savings-page">
    <div class="page-main-btn-wrapper">
        <a href="{{ route('welcome') }}" class="btn btn-primary">🏠 Página principal</a>
    </div>

    <div class="main-container">
        <h1 class="title">Ahorros</h1>
        <p class="card-text" style="margin-bottom: 1.25rem; color: #4b5563;">
            Objetivos de ahorro de la escuela. Entra en cada uno para ver el avance.
        </p>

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

        @if($goals->isEmpty())
            <p class="card-text" style="color: #6b7280;">Aún no hay objetivos de ahorro.</p>
        @else
            <div class="savings-goal-list">
                @foreach($goals as $goal)
                    <a href="{{ route('savings.show', $goal) }}" class="savings-goal-card">
                        <div class="savings-goal-card-top">
                            <h2 class="savings-goal-card-title">{{ $goal->title }}</h2>
                            <span class="savings-goal-card-pct">{{ $goal->computed_percent }}%</span>
                        </div>
                        @if($goal->description)
                            <p class="savings-goal-card-desc">{{ \Illuminate\Support\Str::limit($goal->description, 120) }}</p>
                        @endif
                        <div class="savings-bar-wrap">
                            <div class="savings-bar-fill" style="width: {{ $goal->computed_percent }}%;"></div>
                        </div>
                        @if($isAdmin)
                            <p class="savings-goal-card-meta">
                                € {{ number_format($goal->computed_total, 2, ',', '.') }}
                                /
                                € {{ number_format((float) $goal->target_amount, 2, ',', '.') }}
                            </p>
                        @else
                            <p class="savings-goal-card-meta">
                                Completado {{ $goal->computed_percent }}%
                                · Por alcanzar {{ max(0, round(100 - $goal->computed_percent, 1)) }}%
                            </p>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif

        @if($isAdmin)
            <section class="savings-admin" style="margin-top: 2rem;">
                <h2 class="savings-section-title">Crear nuevo objetivo</h2>
                <div class="form-container">
                    <div class="form-content">
                        <form method="POST" action="{{ route('savings.store') }}" class="form-grid">
                            @csrf
                            <div class="form-group">
                                <label class="form-label" for="title">Título</label>
                                <input type="text" name="title" id="title" class="form-control" value="{{ old('title') }}" required placeholder="Ej. Protemplo">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="target_amount">Monto objetivo (€)</label>
                                <input type="number" name="target_amount" id="target_amount" class="form-control"
                                       value="{{ old('target_amount') }}" min="0" step="0.01" required>
                            </div>
                            <div class="form-group" style="grid-column: 1 / -1;">
                                <label class="form-label" for="description">Descripción</label>
                                <textarea name="description" id="description" class="form-control" rows="2">{{ old('description') }}</textarea>
                            </div>
                            <div class="form-group form-actions">
                                <button type="submit" class="btn btn-success">Crear objetivo</button>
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
.savings-goal-list {
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
}
.savings-goal-card {
    display: block;
    text-decoration: none;
    color: inherit;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 1rem 1.15rem;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.savings-goal-card:hover {
    border-color: #93c5fd;
    box-shadow: 0 4px 12px rgba(30, 58, 95, 0.08);
}
.savings-goal-card-top {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 0.75rem;
}
.savings-goal-card-title {
    margin: 0;
    font-size: 1.15rem;
    color: #1e3a5f;
}
.savings-goal-card-pct {
    font-weight: 700;
    color: #a16207;
    white-space: nowrap;
}
.savings-goal-card-desc {
    margin: 0.35rem 0 0.65rem;
    color: #6b7280;
    font-size: 0.9rem;
}
.savings-bar-wrap {
    height: 0.85rem;
    background: #e5e7eb;
    border-radius: 999px;
    overflow: hidden;
}
.savings-bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #1d4ed8, #c9a227);
    border-radius: 999px;
}
.savings-goal-card-meta {
    margin: 0.45rem 0 0;
    font-size: 0.85rem;
    color: #4b5563;
}
.savings-section-title {
    font-size: 1.15rem;
    color: #1e3a5f;
    margin: 0 0 0.75rem;
}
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
</style>
@endsection
