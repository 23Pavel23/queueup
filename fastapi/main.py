import asyncio
import json
from contextlib import asynccontextmanager
from typing import Optional

from fastapi import FastAPI, Depends, HTTPException, WebSocket, WebSocketDisconnect, Query
from fastapi.middleware.cors import CORSMiddleware
from sqlalchemy.orm import Session, joinedload
from sqlalchemy import desc

from database import get_db, engine, Base
from models import QueueSession, QueueEntry, User
from schemas import QueueSessionOut, QueueSessionListOut, QueueStateOut, QueueStateEntry
from ws_manager import manager
from redis_listener import run_with_reconnect


_listener_task: Optional[asyncio.Task] = None


@asynccontextmanager
async def lifespan(app: FastAPI):
    global _listener_task
    _listener_task = asyncio.create_task(run_with_reconnect())
    yield
    if _listener_task:
        _listener_task.cancel()


app = FastAPI(title="QueueUp API", lifespan=lifespan)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)


@app.get("/health")
def health():
    return {"status": "ok"}


@app.get("/sessions", response_model=QueueSessionListOut)
def list_sessions(
    page: int = Query(1, ge=1),
    page_size: int = Query(10, ge=1, le=50),
    status: Optional[str] = Query(None, pattern="^(open|closed)$"),
    db: Session = Depends(get_db),
):
    q = db.query(QueueSession).options(joinedload(QueueSession.owner))

    if status:
        q = q.filter(QueueSession.status == status)

    total = q.count()
    items = (
        q.order_by(desc(QueueSession.created_at))
        .offset((page - 1) * page_size)
        .limit(page_size)
        .all()
    )

    return QueueSessionListOut(items=items, total=total, page=page, page_size=page_size)


@app.get("/sessions/{session_id}", response_model=QueueSessionOut)
def get_session(session_id: int, db: Session = Depends(get_db)):
    session = (
        db.query(QueueSession)
        .options(joinedload(QueueSession.owner))
        .filter(QueueSession.id == session_id)
        .first()
    )
    if not session:
        raise HTTPException(status_code=404, detail="Session not found")
    return session


@app.get("/sessions/{session_id}/queue", response_model=QueueStateOut)
def get_session_queue(session_id: int, db: Session = Depends(get_db)):
    session = db.query(QueueSession).filter(QueueSession.id == session_id).first()
    if not session:
        raise HTTPException(status_code=404, detail="Session not found")

    entries = (
        db.query(QueueEntry)
        .options(joinedload(QueueEntry.user))
        .filter(
            QueueEntry.queue_session_id == session_id,
            QueueEntry.status.in_(["waiting", "called"]),
        )
        .order_by(QueueEntry.position)
        .all()
    )

    queue = [
        QueueStateEntry(
            entry_id=e.id,
            user_id=e.user_id,
            user_name=e.user.name if e.user else "—",
            position=e.position,
            status=e.status,
        )
        for e in entries
    ]

    return QueueStateOut(session_id=session.id, session_status=session.status, queue=queue)


@app.post("/sessions/{session_id}/refresh", response_model=QueueStateOut)
async def refresh_session_queue(session_id: int, db: Session = Depends(get_db)):
    """
    Мутирующий эндпоинт: не пишет в MySQL (FastAPI остаётся read-only к БД),
    но принудительно пересчитывает текущее состояние очереди и рассылает его
    всем WebSocket-клиентам этой сессии прямо сейчас.
    """
    session = db.query(QueueSession).filter(QueueSession.id == session_id).first()
    if not session:
        raise HTTPException(status_code=404, detail="Session not found")

    entries = (
        db.query(QueueEntry)
        .options(joinedload(QueueEntry.user))
        .filter(
            QueueEntry.queue_session_id == session_id,
            QueueEntry.status.in_(["waiting", "called"]),
        )
        .order_by(QueueEntry.position)
        .all()
    )

    queue = [
        QueueStateEntry(
            entry_id=e.id,
            user_id=e.user_id,
            user_name=e.user.name if e.user else "—",
            position=e.position,
            status=e.status,
        )
        for e in entries
    ]

    state = QueueStateOut(session_id=session.id, session_status=session.status, queue=queue)

    await manager.broadcast(
        session_id,
        json.dumps(
            {
                "event": "refreshed",
                "session_id": session.id,
                "session_status": session.status,
                "queue": [q.model_dump() for q in queue],
            },
            ensure_ascii=False,
        ),
    )

    return state


@app.websocket("/ws/sessions/{session_id}")
async def session_ws(websocket: WebSocket, session_id: int):
    """
    Клиент подключается к этой сессии и получает live-обновления очереди.
    """
    await manager.connect(session_id, websocket)
    try:
        while True:
            await websocket.receive_text()
    except WebSocketDisconnect:
        await manager.disconnect(session_id, websocket)
    except Exception:
        await manager.disconnect(session_id, websocket)
