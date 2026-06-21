@extends('layouts.app')

@section('title', 'Новая сессия — QueueUp')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <h1 class="h4 mb-3">Новая сессия приёма</h1>

        <form method="POST" action="{{ route('sessions.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label">Название</label>
                <input type="text" name="title" class="form-control" value="{{ old('title') }}"
                       placeholder="Сдача лабы №16, ауд. 312" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label">Место</label>
                <input type="text" name="location" class="form-control" value="{{ old('location') }}"
                       placeholder="ауд. 312">
            </div>
            <div class="mb-3">
                <label class="form-label">Начало приёма</label>
                <input type="datetime-local" name="starts_at" class="form-control" value="{{ old('starts_at') }}">
            </div>
            <div class="mb-3">
                <label class="form-label">Описание</label>
                <textarea name="description" class="form-control" rows="3"
                          placeholder="Что сдаём, что взять с собой">{{ old('description') }}</textarea>
            </div>
            <button type="submit" class="btn btn-primary">Создать и открыть очередь</button>
        </form>
    </div>
</div>
@endsection
