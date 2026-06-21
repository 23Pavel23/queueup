@extends('layouts.app')

@section('title', 'QueueUp — активные очереди')

@section('content')
<h1 class="h3 mb-4">Открытые сессии приёма</h1>

@if($sessions->isEmpty())
    <p class="text-muted">Пока нет ни одной сессии.
        @auth
            @if(auth()->user()->isTeacher())
                <a href="{{ route('sessions.create') }}">Создайте первую</a>.
            @endif
        @endauth
    </p>
@else
    <div class="row g-3">
        @foreach($sessions as $session)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <h2 class="h5 card-title">{{ $session->title }}</h2>
                            <span class="badge {{ $session->isOpen() ? 'bg-success' : 'bg-secondary' }}">
                                {{ $session->isOpen() ? 'открыта' : 'закрыта' }}
                            </span>
                        </div>
                        <p class="card-text text-muted mb-1">
                            @if($session->location)
                                📍 {{ $session->location }}<br>
                            @endif
                            @if($session->starts_at)
                                🕒 {{ $session->starts_at->format('d.m.Y H:i') }}<br>
                            @endif
                            Ведёт: {{ $session->owner->name }}
                        </p>
                        <p class="mb-2">
                            <span class="badge bg-primary">{{ $session->waiting_count }} в очереди</span>
                        </p>
                        <a href="{{ route('sessions.show', $session) }}" class="btn btn-outline-primary btn-sm">Открыть</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $sessions->links() }}
    </div>
@endif
@endsection
