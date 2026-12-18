"""Client for the panel's worker API. The worker always calls out; the panel never calls in."""

import json
import urllib.error
import urllib.request
from urllib.parse import urlsplit

from .signing import signed_headers

TIMEOUT_S = 30
USER_AGENT = "KopalniaStron-Worker/0.1"


class PanelError(Exception):
    pass


class PanelClient:
    def __init__(self, base_url: str, secret: str):
        if len(secret) < 32:
            raise ValueError("WORKER_SECRET must be at least 32 characters")
        parts = urlsplit(base_url)
        if parts.scheme != "https" and parts.hostname not in ("localhost", "127.0.0.1", "panel"):
            raise ValueError("panel URL must use https")
        self._base = base_url.rstrip("/")
        self._prefix = parts.path.rstrip("/")
        self._secret = secret

    def _post(self, path: str, payload: dict | None = None) -> tuple[int, dict | None]:
        body = b"" if payload is None else json.dumps(payload, ensure_ascii=False).encode()
        headers = signed_headers(self._secret, "POST", self._prefix + path, body)
        headers |= {"Content-Type": "application/json", "Accept": "application/json", "User-Agent": USER_AGENT}
        request = urllib.request.Request(self._base + path, data=body, headers=headers, method="POST")
        try:
            with urllib.request.urlopen(request, timeout=TIMEOUT_S) as response:
                raw = response.read()
                return response.status, (json.loads(raw) if raw else None)
        except urllib.error.HTTPError as e:
            raise PanelError(f"panel answered {e.code} for {path}") from e
        except (urllib.error.URLError, TimeoutError, json.JSONDecodeError) as e:
            raise PanelError(f"{type(e).__name__} for {path}: {e}") from e

    def lease(self) -> dict | None:
        """Next job, or None when the queue is empty."""
        status, body = self._post("/api/worker/lease")
        return body if status == 200 else None

    def report(self, task_id: str, result: dict) -> None:
        self._post(f"/api/worker/tasks/{task_id}/result", result)

    def heartbeat(self, version: str) -> None:
        self._post("/api/worker/heartbeat", {"version": version})
