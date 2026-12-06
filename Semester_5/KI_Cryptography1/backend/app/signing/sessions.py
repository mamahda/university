"""Session prepare/complete dan challenge PoP di memori proses (A3). Kontrak 3.10.

Sesi hilang kalau server restart dan hanya berlaku untuk satu proses (K12): disengaja,
supaya PDF yang disiapkan tidak pernah ditulis ke disk.
"""
import secrets
import threading
import time
from typing import Literal

from app.signing.constants import SESSION_TTL_SECONDS


class SigningSessionStore:
    def __init__(self) -> None:
        self._sessions: dict[str, tuple[str, str, float, dict]] = {}
        self._lock = threading.Lock()

    def put(self, kind: Literal["pop", "sign"], user_id: str, payload: dict) -> str:
        session_id = secrets.token_urlsafe(24)
        now = time.monotonic()
        with self._lock:
            expired = [key for key, entry in self._sessions.items() if entry[2] <= now]
            for key in expired:
                del self._sessions[key]
            self._sessions[session_id] = (kind, user_id, now + SESSION_TTL_SECONDS, payload)
        return session_id

    def take(self, kind: str, session_id: str, user_id: str) -> dict | None:
        """Sekali pakai. Sesi milik user lain tidak ikut terhapus saat dicoba diambil."""
        with self._lock:
            entry = self._sessions.get(session_id)
            if entry is None or entry[0] != kind or entry[1] != user_id:
                return None
            del self._sessions[session_id]
        if entry[2] <= time.monotonic():
            return None
        return entry[3]


store = SigningSessionStore()
