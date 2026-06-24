QueueUp

Электронная очередь для сдачи лаб. Преподаватель открывает сессию, студенты встают в очередь онлайн, все видят список в реальном времени без перезагрузки страницы.

Сайт: https://pablo52.ai-info.ru

Стек


Laravel 11 — SSR, авторизация, CRUD, публикация в Redis
FastAPI — REST API, WebSocket, подписка на Redis
MySQL — база данных
Redis — Pub/Sub между Laravel и FastAPI
Nginx — два домена, HTTPS, проксирование WebSocket
Docker Compose — 5 сервисов


Запуск

bashgit clone https://github.com/23Pavel23/queueup.git
cd queueup

cp laravel/.env.example laravel/.env
cp fastapi/.env.example fastapi/.env

sh nginx/certs/generate-certs.sh

docker-compose up -d --build
docker-compose exec laravel composer install
docker-compose exec laravel php artisan key:generate
docker-compose exec laravel php artisan migrate --seed

Открыть: https://pablo52.ai-info.ru

Как это работает


Преподаватель создаёт сессию приёма
Студенты встают в очередь онлайн
Преподаватель нажимает "Вызвать следующего"
Laravel записывает в MySQL и публикует событие в Redis
FastAPI ловит событие и рассылает по WebSocket
Список очереди обновляется у всех без перезагрузки


Таблицы БД


users — пользователи (student / teacher)
queue_sessions — сессии приёма
queue_entries — записи в очереди (position, status)


API (FastAPI)


GET /sessions — список сессий
GET /sessions/{id} — одна сессия
GET /sessions/{id}/queue — текущая очередь
POST /sessions/{id}/refresh — форс-обновление у всех клиентов
WS /ws/sessions/{id} — live-обновления
