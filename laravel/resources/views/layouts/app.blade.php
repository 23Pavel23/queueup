<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'QueueUp')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('sessions.index') }}">QueueUp</a>
            <div class="d-flex align-items-center gap-3">
                @auth
                    @if(auth()->user()->isTeacher())
                        <a href="{{ route('sessions.create') }}" class="btn btn-sm btn-success">+ Новая сессия</a>
                    @endif
                    <span class="text-light small">{{ auth()->user()->name }} ({{ auth()->user()->role === 'teacher' ? 'преподаватель' : 'студент' }})</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-light">Выйти</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-outline-light">Войти</a>
                    <a href="{{ route('register') }}" class="btn btn-sm btn-light">Регистрация</a>
                @endauth
            </div>
        </div>
    </nav>

    <main class="container pb-5">
        @if(session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if(isset($errors) && $errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
