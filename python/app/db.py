"""Database engine + session plumbing.

Reads MySQL connection settings from environment variables. The engine
is created lazily so that tests can monkeypatch the DB layer without
hitting the network.
"""
from __future__ import annotations

import os
from typing import Iterator, Optional

from sqlalchemy import create_engine
from sqlalchemy.engine import Engine
from sqlalchemy.orm import Session, sessionmaker


def _build_default_url() -> str:
    host = os.environ.get("DB_HOST", "db")
    port = os.environ.get("DB_PORT", "3306")
    name = os.environ.get("DB_DATABASE", "smart_grocery")
    user = os.environ.get("DB_USERNAME", "smart_grocery")
    pwd = os.environ.get("DB_PASSWORD", "smart_grocery")
    return f"mysql://{user}:{pwd}@{host}:{port}/{name}?charset=utf8mb4"


_engine: Optional[Engine] = None
_SessionLocal: Optional[sessionmaker] = None


def get_engine() -> Engine:
    """Return the process-wide SQLAlchemy engine, creating it on demand."""
    global _engine
    if _engine is None:
        url = os.environ.get("DATABASE_URL") or _build_default_url()
        _engine = create_engine(
            url,
            pool_pre_ping=True,
            pool_recycle=1800,
            future=True,
        )
    return _engine


def get_session_factory() -> sessionmaker:
    """Return a sessionmaker bound to the engine."""
    global _SessionLocal
    if _SessionLocal is None:
        _SessionLocal = sessionmaker(
            bind=get_engine(),
            autocommit=False,
            autoflush=False,
            future=True,
        )
    return _SessionLocal


def reset_engine() -> None:
    """Drop the cached engine + sessionmaker. Test helper only."""
    global _engine, _SessionLocal
    if _engine is not None:
        _engine.dispose()
    _engine = None
    _SessionLocal = None


def get_db() -> Iterator[Session]:
    """FastAPI dependency: yield a Session, close it on exit."""
    SessionLocal = get_session_factory()
    db = SessionLocal()
    try:
        yield db
    finally:
        db.close()