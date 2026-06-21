from sqlalchemy import Column, BigInteger, String, Text, DateTime, Enum, ForeignKey
from sqlalchemy.orm import relationship
from database import Base


class User(Base):
    __tablename__ = "users"

    id = Column(BigInteger, primary_key=True)
    name = Column(String(255))
    email = Column(String(255))
    role = Column(Enum("student", "teacher", name="user_role"))
    avatar_url = Column(String(255), nullable=True)


class QueueSession(Base):
    __tablename__ = "queue_sessions"

    id = Column(BigInteger, primary_key=True)
    owner_id = Column(BigInteger, ForeignKey("users.id"))
    title = Column(String(255))
    location = Column(String(255), nullable=True)
    description = Column(Text, nullable=True)
    starts_at = Column(DateTime, nullable=True)
    status = Column(Enum("open", "closed", name="session_status"))
    created_at = Column(DateTime)
    updated_at = Column(DateTime)

    owner = relationship("User")
    entries = relationship("QueueEntry", back_populates="session")


class QueueEntry(Base):
    __tablename__ = "queue_entries"

    id = Column(BigInteger, primary_key=True)
    queue_session_id = Column(BigInteger, ForeignKey("queue_sessions.id"))
    user_id = Column(BigInteger, ForeignKey("users.id"))
    position = Column(BigInteger)
    status = Column(Enum("waiting", "called", "done", "skipped", "left", name="entry_status"))
    called_at = Column(DateTime, nullable=True)
    created_at = Column(DateTime)
    updated_at = Column(DateTime)

    session = relationship("QueueSession", back_populates="entries")
    user = relationship("User")
