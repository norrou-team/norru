"""
NOURU AI Services - API HTTP FastAPI.

Endpoints :
  GET  /health
  POST /index/{product_id}        → traite un produit (sync, debug)
  POST /enqueue/{product_id}      → enfile un job (recommandé)
  POST /search/text               { q: "...", top_k: 20 }
  POST /search/image              { source: "url ou path", top_k: 20 }
  GET  /similar/{product_id}      → produits similaires

  POST /assistant                 -> NOURU AI multi-agents
  GET  /assistant/system          -> prompt/modes/regles officiels

Lancer :
    python -m ai_services.api_server
ou :
    uvicorn ai_services.api_server:app --host 0.0.0.0 --port 8088
"""
from __future__ import annotations

import threading
import time
from typing import Optional

import uvicorn
from fastapi import FastAPI, Header, HTTPException, Request
from pydantic import BaseModel, Field

from . import config, db, search, recommendations, monitoring
from .pipeline import safe_process
from . import assistant, agents
from .nouru_ai_prompt import public_system_context


app = FastAPI(title="NOURU AI Services", version="1.0")


@app.middleware("http")
async def collect_metrics(request: Request, call_next):
    started = time.perf_counter()
    status_code = 500
    error = None
    try:
        response = await call_next(request)
        status_code = response.status_code
        return response
    except Exception as exc:
        error = str(exc)
        raise
    finally:
        monitoring.record_request(
            request.url.path,
            status_code,
            (time.perf_counter() - started) * 1000,
            error,
        )


@app.on_event("startup")
def _warmup_model() -> None:
    """
    Précharge le modèle CLIP au démarrage pour éviter une 1ʳᵉ requête très lente
    (le chargement/téléchargement du modèle peut dépasser le timeout du proxy).
    En cas d'échec, on reste en chargement paresseux (pas de crash au boot).
    """
    def run_warmup() -> None:
        try:
            from . import embeddings
            embeddings.embed_text("warmup")
            print("[NOURU AI] Modele precharge, pret a conseiller.")
        except Exception as exc:  # pragma: no cover - best effort
            print(f"[NOURU AI] Prechargement modele differe: {exc}")

    threading.Thread(target=run_warmup, name="nouru-ai-warmup", daemon=True).start()


def _check_token(x_api_token: Optional[str]):
    if config.API_TOKEN and x_api_token != config.API_TOKEN:
        raise HTTPException(status_code=401, detail="invalid_token")


@app.get("/health")
def health():
    return {
        "ok": True,
        "model": config.MODEL_NAME,
        "dim": config.EMBEDDING_DIM,
        "monitoring": monitoring.snapshot(),
    }


@app.get("/metrics")
def metrics(x_api_token: Optional[str] = Header(default=None)):
    _check_token(x_api_token)
    return {"ok": True, "service": "nouru-ai", "metrics": monitoring.snapshot()}


@app.get("/assistant/system")
def assistant_system(x_api_token: Optional[str] = Header(default=None)):
    """Expose la version officielle du cerveau NOURU AI pour audit/debug."""
    _check_token(x_api_token)
    return public_system_context()


@app.post("/index/{product_id}")
def index_product(product_id: int, x_api_token: Optional[str] = Header(default=None)):
    _check_token(x_api_token)
    return safe_process(product_id)


@app.post("/enqueue/{product_id}")
def enqueue(product_id: int, x_api_token: Optional[str] = Header(default=None)):
    _check_token(x_api_token)
    job_id = db.enqueue_job(product_id)
    db.log_event("product_created", product_id=product_id, status="info",
                 message="ai job enqueued", details={"job_id": job_id},
                 source="api_server")
    return {"ok": True, "job_id": job_id}


class TextSearchIn(BaseModel):
    q: str = Field(..., min_length=1, max_length=512)
    top_k: int = Field(20, ge=1, le=100)


class ImageSearchIn(BaseModel):
    source: str
    top_k: int = Field(20, ge=1, le=100)


@app.post("/search/text")
def search_text(body: TextSearchIn, x_api_token: Optional[str] = Header(default=None)):
    _check_token(x_api_token)
    return {"results": search.search_text(body.q, body.top_k)}


@app.post("/search/image")
def search_image(body: ImageSearchIn, x_api_token: Optional[str] = Header(default=None)):
    _check_token(x_api_token)
    return {"results": search.search_image(body.source, body.top_k)}


@app.get("/similar/{product_id}")
def similar(product_id: int, top_k: int = 12,
            x_api_token: Optional[str] = Header(default=None)):
    _check_token(x_api_token)
    return {"results": search.similar_to_product(product_id, top_k)}


@app.get("/recommendations/{customer_id}")
def customer_recommendations(customer_id: int, limit: int = 24,
                             x_api_token: Optional[str] = Header(default=None)):
    """Classement hybride comportement + contenu + utilisateurs similaires."""
    _check_token(x_api_token)
    result = recommendations.recommend_for_customer(customer_id, limit)
    monitoring.record_value("recommendation_last_result_count", len(result.get("results", [])))
    return result


class ChatTurn(BaseModel):
    role: str = Field(..., max_length=16)
    text: str = Field(default="", max_length=2000)
    agent: Optional[str] = Field(default=None, max_length=32)


class AssistantIn(BaseModel):
    q: str = Field(..., min_length=1, max_length=512)
    top_k: int = Field(24, ge=2, le=60)
    budget_max: Optional[float] = Field(default=None, ge=0)
    budget_min: Optional[float] = Field(default=None, ge=0)
    history: Optional[list[ChatTurn]] = Field(default=None)


@app.post("/assistant")
def assistant_recommend(body: AssistantIn,
                        x_api_token: Optional[str] = Header(default=None)):
    """NOURU AI — cerveau conversationnel multi-agents (routeur d'intention)."""
    _check_token(x_api_token)
    history = [t.model_dump() for t in body.history] if body.history else None
    return agents.respond(
        body.q,
        history=history,
        top_k=body.top_k,
        budget_max=body.budget_max,
        budget_min=body.budget_min,
    )


if __name__ == "__main__":
    uvicorn.run("ai_services.api_server:app",
                host=config.API_HOST, port=config.API_PORT, reload=False)
