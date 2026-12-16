"""Phase 26 provider-neutral AI service boundary.

This process deliberately returns safe not-configured responses until authenticated
service credentials, approved capabilities and a model adapter are configured.
"""
from __future__ import annotations
from typing import Any
from fastapi import FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

app = FastAPI(title="MEDICORE Governed AI Service", version="0.26.0")

class RequestContext(BaseModel):
    tenant_id: str = Field(min_length=1)
    user_id: str = Field(min_length=1)
    capability: str = Field(min_length=1)
    purpose: str = Field(min_length=1)
    request_id: str = Field(min_length=1)

class InferenceRequest(BaseModel):
    context: RequestContext
    input: str = Field(min_length=1, max_length=20000)
    scope_reference: str | None = None

def require_internal_key(value: str | None) -> None:
    if not value:
        raise HTTPException(status_code=401, detail={"code": "AI_SERVICE_AUTH_REQUIRED"})

@app.get("/health")
async def health() -> dict[str, Any]:
    return {"status": "ok", "service": "governed-ai"}

@app.get("/ready")
async def ready() -> dict[str, Any]:
    return {"status": "not_ready", "reason": "approved model adapter and service credentials are not configured"}

@app.get("/version")
async def version() -> dict[str, str]:
    return {"version": "0.26.0", "api": "internal/v1"}

@app.post("/internal/v1/inference/generate")
async def generate(payload: InferenceRequest, x_service_key: str | None = Header(default=None)) -> dict[str, Any]:
    require_internal_key(x_service_key)
    raise HTTPException(status_code=503, detail={"code": "AI_MODEL_NOT_CONFIGURED", "request_id": payload.context.request_id})

@app.post("/internal/v1/retrieval/search")
async def retrieval(payload: InferenceRequest, x_service_key: str | None = Header(default=None)) -> dict[str, Any]:
    require_internal_key(x_service_key)
    raise HTTPException(status_code=503, detail={"code": "AI_RETRIEVAL_NOT_CONFIGURED", "request_id": payload.context.request_id})
