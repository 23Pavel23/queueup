from datetime import datetime
from typing import Optional, List
from pydantic import BaseModel, ConfigDict


class UserOut(BaseModel):
    model_config = ConfigDict(from_attributes=True)

    id: int
    name: str
    role: str
    avatar_url: Optional[str] = None


class QueueEntryOut(BaseModel):
    model_config = ConfigDict(from_attributes=True)

    id: int
    user_id: int
    position: int
    status: str
    called_at: Optional[datetime] = None
    user: Optional[UserOut] = None


class QueueSessionOut(BaseModel):
    model_config = ConfigDict(from_attributes=True)

    id: int
    owner_id: int
    title: str
    location: Optional[str] = None
    description: Optional[str] = None
    starts_at: Optional[datetime] = None
    status: str
    created_at: datetime
    owner: Optional[UserOut] = None


class QueueSessionListOut(BaseModel):
    items: List[QueueSessionOut]
    total: int
    page: int
    page_size: int


class QueueStateEntry(BaseModel):
    entry_id: int
    user_id: int
    user_name: str
    position: int
    status: str


class QueueStateOut(BaseModel):
    session_id: int
    session_status: str
    queue: List[QueueStateEntry]
