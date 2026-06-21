from typing import Dict, Set
from fastapi import WebSocket
import asyncio


class ConnectionManager:
    """
    Держит активные WebSocket-подключения, сгруппированные по session_id.
    При получении события из Redis рассылает payload всем клиентам этой сессии.
    """

    def __init__(self):
        self.active: Dict[int, Set[WebSocket]] = {}
        self.lock = asyncio.Lock()

    async def connect(self, session_id: int, websocket: WebSocket):
        await websocket.accept()
        async with self.lock:
            self.active.setdefault(session_id, set()).add(websocket)

    async def disconnect(self, session_id: int, websocket: WebSocket):
        async with self.lock:
            conns = self.active.get(session_id)
            if conns and websocket in conns:
                conns.remove(websocket)
            if conns is not None and len(conns) == 0:
                self.active.pop(session_id, None)

    async def broadcast(self, session_id: int, message: str):
        async with self.lock:
            conns = list(self.active.get(session_id, set()))

        dead = []
        for ws in conns:
            try:
                await ws.send_text(message)
            except Exception:
                dead.append(ws)

        if dead:
            async with self.lock:
                for ws in dead:
                    self.active.get(session_id, set()).discard(ws)


manager = ConnectionManager()
