@extends('layouts.app')

@section('title', 'Регистрация — QueueUp')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card">
            <div class="card-body">
                <h1 class="h4 mb-3">Регистрация</h1>

                <form method="POST" action="{{ route('register') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Имя</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Пароль</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Подтверждение пароля</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Я регистрируюсь как</label>
                        <select name="role" class="form-select" required>
                            <option value="student" {{ old('role') === 'student' ? 'selected' : '' }}>Студент</option>
                            <option value="teacher" {{ old('role') === 'teacher' ? 'selected' : '' }}>Преподаватель</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Зарегистрироваться</button>
                </form>

                <hr>

                <a href="{{ route('auth.github') }}" class="btn btn-dark w-100">Регистрация через GitHub</a>

                <p class="text-center mt-3 mb-0">
                    Уже есть аккаунт? <a href="{{ route('login') }}">Войти</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
