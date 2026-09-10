"""Small dependency-free runtime metrics for the NOURU AI API."""
from __future__ import annotations

import re
import threading
import time
from collections import defaultdict, deque
from typing import Any

_STARTED_AT = time.time()
_LOCK = threading.Lock()
_REQUESTS = defaultdict(lambda: {"total": 0, "success": 0, "errors": 0, "duration_ms": 0.0})
_VALUES: dict[str, float] = {}
_FAILURES: deque[dict[str, Any]] = deque(maxlen=20)
_LAST_REQUEST_AT = 0.0
_PATH_ID_RE = re.compile(r"/\d+(?=/|$)")


def _metric_path(path: str) -> str:
    return _PATH_ID_RE.sub("/{id}", path or "/")


def record_request(path: str, status_code: int, duration_ms: float, error: str | None = None) -> None:
    global _LAST_REQUEST_AT
    key = _metric_path(path)
    with _LOCK:
        row = _REQUESTS[key]
        row["total"] += 1
        row["duration_ms"] += max(0.0, float(duration_ms))
        if 200 <= status_code < 400:
            row["success"] += 1
        else:
            row["errors"] += 1
            _FAILURES.append({
                "path": key,
                "status": int(status_code),
                "error": (error or "")[:300],
                "at": time.time(),
            })
        _LAST_REQUEST_AT = time.time()


def record_value(name: str, value: float) -> None:
    with _LOCK:
        _VALUES[name] = float(value)


def snapshot() -> dict[str, Any]:
    with _LOCK:
        routes = {}
        for path, row in _REQUESTS.items():
            total = row["total"]
            routes[path] = {
                "total": int(total),
                "success": int(row["success"]),
                "errors": int(row["errors"]),
                "avg_duration_ms": round(row["duration_ms"] / total, 2) if total else 0.0,
            }
        return {
            "uptime_seconds": round(max(0.0, time.time() - _STARTED_AT), 1),
            "last_request_at": _LAST_REQUEST_AT or None,
            "routes": routes,
            "values": dict(_VALUES),
            "recent_failures": list(_FAILURES),
        }
