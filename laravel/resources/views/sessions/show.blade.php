@extends('layouts.app')

@section('title', $session->title . ' — QueueUp')

@section('content')
<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <h1 class="h3 mb-1">{{ $session->title }}</h1>
        <p class="text-muted mb-0">
            @if($session->location) 📍 {{ $session->location }} @endif
            @if($session->starts_at) &middot; 🕒 {{ $session->starts_at->format('d.m.Y H:i') }} @endif
            &middot; Ведёт: {{ $session->owner->name }}
        </p>
    </div>
    <span class="badge fs-6 {{ $session->isOpen() ? 'bg-success' : 'bg-secondary' }}">
        {{ $session->isOpen() ? 'открыта' : 'закрыта' }}
    </span>
</div>

@if($session->description)
    <p class="mb-3">{{ $session->description }}</p>
@endif

<div class="d-flex gap-2 mb-4 flex-wrap">
    @auth
        @if(auth()->id() === $session->owner_id)
            <form method="POST" action="{{ route('sessions.call-next', $session) }}">
                @csrf
                <button type="submit" class="btn btn-primary" {{ $session->isOpen() ? '' : 'disabled' }}>
                    Вызвать следующего
                </button>
            </form>
            <form method="POST" action="{{ route('sessions.close', $session) }}"
                  onsubmit="return confirm('Закрыть сессию? Новые записи в очередь будут недоступны.');">
                @csrf
                <button type="submit" class="btn btn-outline-danger" {{ $session->isOpen() ? '' : 'disabled' }}>
                    Закрыть сессию
                </button>
            </form>
            <form method="POST" action="{{ route('sessions.destroy', $session) }}"
                  onsubmit="return confirm('Удалить сессию полностью?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-secondary">Удалить</button>
            </form>
        @else
            @if($myEntry)
                <form method="POST" action="{{ route('sessions.leave', $session) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger">Выйти из очереди</button>
                </form>
                <span class="align-self-center text-muted">
                    Ваша позиция: <strong>{{ $myEntry->position }}</strong>
                    @if($myEntry->status === 'called')
                        — <span class="text-success fw-bold">вас вызвали!</span>
                    @endif
                </span>
            @else
                <form method="POST" action="{{ route('sessions.join', $session) }}">
                    @csrf
                    <button type="submit" class="btn btn-success" {{ $session->isOpen() ? '' : 'disabled' }}>
                        Встать в очередь
                    </button>
                </form>
            @endif
        @endif
    @else
        <a href="{{ route('login') }}" class="btn btn-success">Войдите, чтобы встать в очередь</a>
    @endauth
</div>

<div id="queue-widget-root"
     data-session-id="{{ $session->id }}"
     data-is-owner="{{ auth()->check() && auth()->id() === $session->owner_id ? '1' : '0' }}"
     data-current-user-id="{{ auth()->id() }}"
     data-ws-url="{{ str_replace(['https://', 'http://'], ['wss://', 'ws://'], rtrim(config('app.fastapi_ws_url', 'wss://api.pablo52.ai-info.ru'), '/')) }}/ws/sessions/{{ $session->id }}"
     data-api-url="{{ rtrim(config('app.fastapi_api_url', 'https://api.pablo52.ai-info.ru'), '/') }}/sessions/{{ $session->id }}">
    <p class="text-muted">Загрузка очереди…</p>
</div>

@auth
    @if(auth()->id() === $session->owner_id)
        @php
            $calledEntry = $session->activeEntries()->where('status', 'called')->first();
        @endphp
        @if($calledEntry)
            <div class="alert alert-success mt-3 d-flex justify-content-between align-items-center">
                <span>Сейчас вызван(а): <strong>{{ $calledEntry->user->name }}</strong></span>
                <div class="d-flex gap-2">
                    <form method="POST" action="{{ route('sessions.entries.done', [$session, $calledEntry]) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-success">Принято ✓</button>
                    </form>
                    <form method="POST" action="{{ route('sessions.entries.skip', [$session, $calledEntry]) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger">Пропустить</button>
                    </form>
                </div>
            </div>
        @endif
    @endif
@endauth


@verbatim
<script crossorigin src="https://unpkg.com/react@18/umd/react.production.min.js"></script>
<script crossorigin src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js"></script>
<script>
(function () {
    const root = document.getElementById('queue-widget-root');
    const sessionId = root.dataset.sessionId;
    const isOwner = root.dataset.isOwner === '1';
    const currentUserId = root.dataset.currentUserId ? parseInt(root.dataset.currentUserId, 10) : null;
    const wsUrl = root.dataset.wsUrl;
    const apiUrl = root.dataset.apiUrl;

    const e = React.createElement;

    function QueueWidget() {
        const [queue, setQueue] = React.useState(null);
        const [connected, setConnected] = React.useState(false);
        const [lastEvent, setLastEvent] = React.useState(null);
        const isFirstConnect = React.useRef(true);

        React.useEffect(function () {
            fetch(apiUrl + '/queue')
                .then(function (res) { return res.ok ? res.json() : null; })
                .then(function (data) { if (data && data.queue) setQueue(data.queue); })
                .catch(function () {});

            let ws;
            let reconnectTimer;

            function connect() {
                ws = new WebSocket(wsUrl);

                ws.onopen = function () {
                    setConnected(true);
                    if (!isFirstConnect.current) {
                        fetch(apiUrl + '/refresh', { method: 'POST' }).catch(function () {});
                    }
                    isFirstConnect.current = false;
                };

                ws.onmessage = function (msg) {
                    try {
                        const data = JSON.parse(msg.data);
                        if (data.queue) {
                            setQueue(data.queue);
                        }
                        if (data.event) {
                            setLastEvent(data.event);
                        }
                    } catch (err) {
                        console.error('Bad WS payload', err);
                    }
                };

                ws.onclose = function () {
                    setConnected(false);
                    reconnectTimer = setTimeout(connect, 2000);
                };

                ws.onerror = function () {
                    ws.close();
                };
            }

            connect();

            return function () {
                clearTimeout(reconnectTimer);
                if (ws) ws.close();
            };
        }, []);

        if (queue === null) {
            return e('p', { className: 'text-muted' }, connected ? 'Ожидание данных…' : 'Подключение к live-обновлениям…');
        }

        if (queue.length === 0) {
            return e('div', null,
                e('span', { className: 'badge ' + (connected ? 'bg-success' : 'bg-secondary') + ' mb-2' },
                    connected ? 'live' : 'переподключение…'),
                e('p', { className: 'text-muted mt-2' }, 'Очередь пуста.')
            );
        }

        return e('div', null,
            e('span', { className: 'badge ' + (connected ? 'bg-success' : 'bg-secondary') + ' mb-3' },
                connected ? 'live' : 'переподключение…'),
            e('ul', { className: 'list-group' },
                queue.map(function (entry) {
                    const isMe = currentUserId && entry.user_id === currentUserId;
                    const isCalled = entry.status === 'called';
                    return e('li', {
                        key: entry.entry_id,
                        className: 'list-group-item d-flex justify-content-between align-items-center ' +
                            (isCalled ? 'list-group-item-success' : '') +
                            (isMe ? ' border-primary border-2' : '')
                    },
                        e('span', null,
                            e('strong', null, '#' + entry.position + ' '),
                            entry.user_name,
                            isMe ? e('span', { className: 'badge bg-primary ms-2' }, 'вы') : null
                        ),
                        e('span', { className: 'badge ' + (isCalled ? 'bg-success' : 'bg-light text-dark') },
                            isCalled ? 'вызван(а)' : 'ожидает')
                    );
                })
            )
        );
    }

    ReactDOM.createRoot(root).render(e(QueueWidget));
})();
</script>
@endverbatim
@endsection
