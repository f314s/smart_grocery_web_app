"""FastAPI app entrypoint.

Wires the three routers into a single app. Runs under uvicorn at
0.0.0.0:8001 (configured in the Dockerfile).
"""
from __future__ import annotations

import logging

from fastapi import FastAPI

from app.routers import health, quick, scale

logging.basicConfig(level=logging.INFO)

app = FastAPI(
    title="Smart Grocery List Maker — API",
    version="0.1.0",
    description="Recipe scaling and quick-list pricing for the Smart Grocery app.",
)

app.include_router(health.router)
app.include_router(scale.router)
app.include_router(quick.router)