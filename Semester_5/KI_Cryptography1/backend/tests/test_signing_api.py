"""Test API tanda tangan digital (Anggota 3, kontrak 3.9–3.11).

Test "without_crypto" menguji logika A3 (akses, urutan error, sesi, aturan DB) dengan
sertifikat palsu di DB. Test "real_crypto" menjalankan alur penuh dengan modul A1 dan A2.
"""

import base64
from contextlib import closing
from datetime import datetime, timezone
from types import SimpleNamespace

from signing_helpers import make_pdf, make_user_key, register_signing_key
from test_api_contract import client, headers, login, register_complete  # noqa: F401 (fixture)

PDF_UPLOAD = {"Content-Type": "application/octet-stream", "X-Filename": "proposal.pdf"}


def b64(data: bytes) -> str:
    return base64.b64encode(data).decode()


def error_code(response) -> str:
    return response.json()["error"]["code"]


def db_connection():
    from app.core.config import get_settings
    from app.db.database import connect_db

    return closing(connect_db(get_settings().database_path_abs))


def verify_participant(client, user_id: str) -> None:
    login(client, "admin@example.com")
    response = client.patch(
        f"/api/admin/participants/{user_id}",
        json={"verification_status": "terverifikasi"},
        headers=headers(client),
    )
    assert response.status_code == 200, response.text


def insert_fake_certificate(user_id: str, serial_hex: str = "abc123") -> str:
    """Sertifikat palsu langsung ke DB, untuk menguji aturan A3 tanpa x509.py milik A1."""
    from app.db.signing import insert_certificate

    now = datetime(2026, 12, 1, tzinfo=timezone.utc)
    cert = SimpleNamespace(
        serial_hex=serial_hex,
        spki_der=b"spki",
        der=b"cert",
        subject={"CN": "Peserta Dummy"},
        not_before=now,
        not_after=now,
    )
    with db_connection() as db:
        certificate_id = insert_certificate(db, user_id=user_id, cert=cert)
        db.commit()
    return certificate_id


def create_team_with_member(client) -> dict:
    leader = register_complete(client, "leader@example.com")
    response = client.post("/api/teams", json={"name": "Tim Tanda"}, headers=headers(client))
    assert response.status_code == 201, response.text
    team = response.json()["team"]
    register_complete(client, "member@example.com")
    response = client.post("/api/teams/join", json={"code": team["code"]}, headers=headers(client))
    assert response.status_code == 200, response.text
    login(client, "leader@example.com")
    return {"team": team, "leader": leader}


def upload_proposal(client, data: bytes) -> str:
    response = client.post(
        "/api/teams/me/proposal", content=data, headers={**headers(client), **PDF_UPLOAD}
    )
    assert response.status_code == 201, response.text
    return response.json()["item_id"]


def test_session_store_is_single_use_and_expires(monkeypatch):
    from app.signing import sessions

    store = sessions.SigningSessionStore()
    session_id = store.put("pop", "user-a", {"challenge": b"x"})
    assert store.take("pop", session_id, "user-b") is None  # user lain: ditolak, sesi tetap ada
    assert store.take("sign", session_id, "user-a") is None  # jenis lain: ditolak
    assert store.take("pop", session_id, "user-a") == {"challenge": b"x"}
    assert store.take("pop", session_id, "user-a") is None  # sekali pakai

    session_id = store.put("sign", "user-a", {})
    later = sessions.time.monotonic() + sessions.SESSION_TTL_SECONDS + 1
    monkeypatch.setattr(sessions.time, "monotonic", lambda: later)
    assert store.take("sign", session_id, "user-a") is None


def test_signing_key_rules_without_crypto(client):
    user = register_complete(client, "peserta@example.com")
    response = client.get("/api/signing/keys/me")
    assert response.status_code == 200
    assert response.json() == {"certificate": None}
    assert response.headers["cache-control"] == "no-store"

    response = client.post("/api/signing/keys/challenge", headers=headers(client))
    assert response.status_code == 409
    assert error_code(response) == "verification_required"
    response = client.delete("/api/signing/keys/me", headers=headers(client))
    assert response.status_code == 404
    assert error_code(response) == "not_found"

    verify_participant(client, user["id"])
    assert client.get("/api/signing/keys/me").status_code == 403  # superadmin bukan peserta
    login(client, "peserta@example.com")
    response = client.post("/api/signing/keys/challenge", headers=headers(client))
    assert response.status_code == 200, response.text
    challenge = response.json()
    assert len(base64.b64decode(challenge["challenge_b64"])) == 32
    assert challenge["expires_in"] == 300

    body = {"challenge_id": "salah", "public_key_spki_b64": "AAAA", "pop_signature_b64": "AAAA"}
    response = client.post("/api/signing/keys", json=body, headers=headers(client))
    assert error_code(response) == "challenge_invalid"
    body = {**body, "challenge_id": challenge["challenge_id"], "public_key_spki_b64": "bukan base64!"}
    response = client.post("/api/signing/keys", json=body, headers=headers(client))
    assert error_code(response) == "invalid_public_key"
    response = client.post("/api/signing/keys", json=body, headers=headers(client))
    assert error_code(response) == "challenge_invalid"  # challenge sudah terpakai

    insert_fake_certificate(user["id"])
    certificate = client.get("/api/signing/keys/me").json()["certificate"]
    assert certificate["serial_hex"] == "abc123"
    assert certificate["subject_cn"] == "Peserta Dummy"
    assert certificate["public_key_spki_b64"] == b64(b"spki")
    response = client.post("/api/signing/keys/challenge", headers=headers(client))
    assert error_code(response) == "key_exists"

    assert client.delete("/api/signing/keys/me", headers=headers(client)).status_code == 204
    assert client.get("/api/signing/keys/me").json() == {"certificate": None}
    login(client, "admin@example.com")
    actions = [log["action"] for log in client.get("/api/admin/audit-logs").json()["items"]]
    assert "signing_key_revoked" in actions

    from app.db.items import shred_field

    with db_connection() as db:
        shred_field(db, owner_user_id=user["id"], field="full_name")
        db.commit()
    login(client, "peserta@example.com")
    body = {"challenge_id": "apa-saja", "public_key_spki_b64": "AAAA", "pop_signature_b64": "AAAA"}
    response = client.post("/api/signing/keys", json=body, headers=headers(client))
    assert response.status_code == 409
    assert error_code(response) == "profile_incomplete"


def test_proposal_sign_and_signature_rules_without_crypto(client):
    setup = create_team_with_member(client)
    leader_id = setup["leader"]["id"]

    response = client.post("/api/teams/me/proposal/sign/prepare", json={}, headers=headers(client))
    assert error_code(response) == "key_required"
    certificate_id = insert_fake_certificate(leader_id)
    response = client.post("/api/teams/me/proposal/sign/prepare", json={}, headers=headers(client))
    assert error_code(response) == "proposal_missing"

    proposal_id = upload_proposal(client, b"%PDF-1.4\ndummy")
    from app.db.signing import record_signature

    with db_connection() as db:
        record_signature(
            db, item_id=proposal_id, signer_user_id=leader_id,
            certificate_id=certificate_id, pdf_sha256=b"\x00" * 32,
        )
        db.commit()
    response = client.post("/api/teams/me/proposal/sign/prepare", json={}, headers=headers(client))
    assert error_code(response) == "already_signed"
    team = client.get("/api/teams/me").json()["team"]
    assert team["submission"]["proposal_signed"] is True
    assert "proposal_unsigned" not in team["finalize_missing"]

    proposal_id = upload_proposal(client, b"%PDF-1.4\nrevisi")  # item baru: tanda tangan lama gugur (K9)
    team = client.get("/api/teams/me").json()["team"]
    assert team["submission"]["proposal_signed"] is False
    assert "proposal_unsigned" in team["finalize_missing"]
    response = client.post("/api/teams/me/finalize", json={"confirm": True}, headers=headers(client))
    assert error_code(response) == "finalize_requirements"
    assert "proposal_unsigned" in response.json()["error"]["details"]["missing"]

    with db_connection() as db:  # sertifikat dicabut: proposal tidak lagi dianggap bertanda tangan
        record_signature(
            db, item_id=proposal_id, signer_user_id=leader_id, certificate_id=certificate_id, pdf_sha256=b"\x00" * 32,
        )
        db.commit()
    assert client.get("/api/teams/me").json()["team"]["submission"]["proposal_signed"] is True
    assert client.delete("/api/signing/keys/me", headers=headers(client)).status_code == 204
    assert client.get("/api/teams/me").json()["team"]["submission"]["proposal_signed"] is False

    body = {"session_id": "tidak-ada", "signature_b64": "AAAA"}
    response = client.post("/api/teams/me/proposal/sign/complete", json=body, headers=headers(client))
    assert response.status_code == 400
    assert error_code(response) == "session_invalid"

    full_name_id = next(
        item["item_id"] for item in client.get("/api/me/items").json()["items"]
        if item["field"] == "full_name"
    )
    response = client.get(f"/api/items/{full_name_id}/signature")
    assert response.status_code == 409
    assert error_code(response) == "not_pdf"
    assert response.headers["cache-control"] == "no-store"

    login(client, "member@example.com")
    response = client.post("/api/teams/me/proposal/sign/prepare", json={}, headers=headers(client))
    assert response.status_code == 403
    assert error_code(response) == "not_leader"

    register_complete(client, "outsider@example.com")
    assert client.get(f"/api/items/{proposal_id}/signature").status_code == 404

    response = client.post(
        "/api/signing/verify", content=b"teks",
        headers={**headers(client), "X-Filename": "catatan.txt"},
    )
    assert response.status_code == 415
    response = client.post(
        "/api/signing/verify", content=b"", headers={**headers(client), **PDF_UPLOAD}
    )
    assert response.status_code == 400


def test_key_registration_with_real_crypto(client):
    from app.signing.x509 import parse_certificate

    user = register_complete(client, "pop@example.com")
    response = client.get("/api/signing/ca.crt")
    assert response.status_code == 200
    assert response.headers["content-type"] == "application/pkix-cert"
    assert "schematics-nic-root-ca.crt" in response.headers["content-disposition"]
    assert parse_certificate(response.content).is_ca

    verify_participant(client, user["id"])
    login(client, "pop@example.com")
    n, d, spki = make_user_key()
    response, _ = register_signing_key(client, user["id"], n, d, spki, tamper=True)
    assert error_code(response) == "pop_invalid"
    response, body = register_signing_key(client, user["id"], n, d, spki)
    assert response.status_code == 201, response.text
    certificate = parse_certificate(base64.b64decode(response.json()["certificate_der_b64"]))
    assert certificate.subject["CN"] == "Peserta Dummy"
    assert certificate.subject["serialNumber"] == user["id"]
    response = client.post("/api/signing/keys", json=body, headers=headers(client))
    assert error_code(response) == "key_exists"

    assert client.delete("/api/signing/keys/me", headers=headers(client)).status_code == 204
    response, body = register_signing_key(client, user["id"], n, d, spki)
    assert response.status_code == 201, response.text
    response = client.post("/api/signing/keys", json=body, headers=headers(client))
    assert error_code(response) == "key_exists"

    _, _, other_spki = make_user_key()
    assert client.delete("/api/signing/keys/me", headers=headers(client)).status_code == 204
    response, _ = register_signing_key(client, user["id"], n, d, other_spki)
    assert error_code(response) == "pop_invalid"  # PoP dibuat dengan key lain

    login(client, "admin@example.com")
    assert client.post("/api/signing/keys/challenge", headers=headers(client)).status_code == 403


def test_proposal_signing_flow_with_real_crypto(client, monkeypatch):
    from app.routers import signing as signing_router
    from app.signing.rsa_pkcs1 import sign_message

    setup = create_team_with_member(client)
    team_id, leader_id = setup["team"]["id"], setup["leader"]["id"]
    verify_participant(client, leader_id)
    login(client, "leader@example.com")
    n, d, spki = make_user_key()
    response, _ = register_signing_key(client, leader_id, n, d, spki)
    assert response.status_code == 201, response.text
    original = make_pdf(text="Proposal Tim Tanda")
    upload_proposal(client, original)

    def prepare() -> dict:
        response = client.post("/api/teams/me/proposal/sign/prepare", json={}, headers=headers(client))
        assert response.status_code == 200, response.text
        return response.json()

    def complete(session_id: str, signature: bytes):
        body = {"session_id": session_id, "signature_b64": b64(signature)}
        return client.post("/api/teams/me/proposal/sign/complete", json=body, headers=headers(client))

    prepared = prepare()
    assert base64.b64decode(prepared["prepared_pdf_b64"]).startswith(original)
    assert error_code(complete(prepared["session_id"], b"\x01" * 256)) == "signature_invalid"
    assert error_code(complete(prepared["session_id"], b"\x01" * 256)) == "session_invalid"

    prepared = prepare()
    upload_proposal(client, original)  # proposal diganti di antara prepare dan complete
    signature = sign_message(base64.b64decode(prepared["signed_attrs_b64"]), n, d)
    assert error_code(complete(prepared["session_id"], signature)) == "proposal_changed"

    prepared = prepare()
    signature = sign_message(base64.b64decode(prepared["signed_attrs_b64"]), n, d)
    with monkeypatch.context() as patch:
        patch.setattr(signing_router, "verify_pdf", lambda *args, **kwargs: SimpleNamespace(status="malformed"))
        response = complete(prepared["session_id"], signature)
    assert response.status_code == 422
    assert error_code(response) == "signed_pdf_invalid"

    prepared = prepare()
    signature = sign_message(base64.b64decode(prepared["signed_attrs_b64"]), n, d)
    response = complete(prepared["session_id"], signature)
    assert response.status_code == 200, response.text
    result = response.json()
    signed_id = result["item"]["item_id"]
    assert result["signature"]["status"] == "valid"
    assert result["signature"]["verdict"] == "valid"
    assert result["signature"]["signer_is_team_leader"] is True
    assert result["signature"]["server_record"]["signer_user_id"] == leader_id
    response = client.post("/api/teams/me/proposal/sign/prepare", json={}, headers=headers(client))
    assert error_code(response) == "already_signed"

    signed_pdf = client.get(f"/api/items/{signed_id}").content
    response = client.post(
        "/api/signing/verify", content=signed_pdf, headers={**headers(client), **PDF_UPLOAD}
    )
    assert response.json()["verdict"] == "valid"
    assert response.json()["server_record"] is None
    tampered = bytearray(signed_pdf)
    tampered[20] ^= 0x01
    response = client.post(
        "/api/signing/verify", content=bytes(tampered), headers={**headers(client), **PDF_UPLOAD}
    )
    assert response.json()["verdict"] == "invalid"

    # Juri yang ditugaskan ke tim final boleh memeriksa; juri lain dapat 404.
    client.post(
        "/api/teams/me/video", content=b"\x00\x00\x00\x18ftypmp42dummy",
        headers={**headers(client), "X-Filename": "video.mp4"},
    )
    client.put("/api/teams/me/repo", json={"repo_url": "https://github.com/tim/tanda"}, headers=headers(client))
    response = client.post("/api/teams/me/finalize", json={"confirm": True}, headers=headers(client))
    assert response.status_code == 200, response.text
    login(client, "admin@example.com")
    judges = {}
    for email in ("judge@example.com", "other-judge@example.com"):
        response = client.post(
            "/api/admin/juri", json={"email": email, "password": "Password123!"}, headers=headers(client)
        )
        judges[email] = response.json()["user_id"]
    client.put(
        f"/api/admin/juri/{judges['judge@example.com']}/assignments",
        json={"team_ids": [team_id]}, headers=headers(client),
    )
    login(client, "judge@example.com")
    assert client.get(f"/api/items/{signed_id}/signature").json()["verdict"] == "valid"
    login(client, "other-judge@example.com")
    assert client.get(f"/api/items/{signed_id}/signature").status_code == 404
    login(client, "admin@example.com")
    actions = [log["action"] for log in client.get("/api/admin/audit-logs").json()["items"]]
    assert "sign_proposal" in actions and "verify_signature:proposal" in actions

    login(client, "leader@example.com")
    assert client.delete("/api/signing/keys/me", headers=headers(client)).status_code == 204
    status = client.get(f"/api/items/{signed_id}/signature").json()
    assert status["verdict"] == "warning"
    assert status["certificate_revoked"] is True
