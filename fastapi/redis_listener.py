import asyncio
import os
import redis.asyncio as redis
from ws_manager import manager

REDIS_HOST = os.getenv("REDIS_HOST", "redis")
REDIS_PORT = int(os.getenv("REDIS_PORT", "6379"))
REDIS_CHANNEL_PREFIX = os.getenv("REDIS_QUEUE_CHANNEL_PREFIX", "queue")

# Laravel публикует в каналы вида "queue:{session_id}".
# Подписываемся на паттерн "queue:*", чтобы слушать сразу все сессии одним соединением.
PATTERN = f"{REDIS_CHANNEL_PREFIX}:*"


async def listen_and_broadcast():
    """
    Фоновая задача: подключается к Redis, слушает Pub/Sub-канал по паттерну,
    и при каждом сообщении рассылает его всем WebSocket-клиентам нужной сессии.
    """
    client = redis.Redis(host=REDIS_HOST, port=REDIS_PORT, decode_responses=True)
    pubsub = client.pubsub()
    await pubsub.psubscribe(PATTERN)

    try:
        async for message in pubsub.listen():
            if message["type"] != "pmessage":
                continue

            channel = message["channel"]  # например "queue:12"
            data = message["data"]

            try:
                session_id = int(channel.split(":")[-1])
            except (ValueError, IndexError):
                continue

            await manager.broadcast(session_id, data)
    finally:
        await pubsub.punsubscribe(PATTERN)
        await pubsub.close()
        await client.close()


async def run_with_reconnect():
    """Если соединение с Redis оборвётся - переподключаемся, а не падаем насмерть."""
    while True:
        try:
            await listen_and_broadcast()
        except Exception as exc:
            print(f"[redis_listener] connection lost: {exc!r}, reconnecting in 2s")
            await asyncio.sleep(2)
