"""Tabel tanda tangan digital (A3, kontrak 3.9): CA panitia, sertifikat peserta, dan
catatan proposal yang sudah ditandatangani. Helper di sini tidak pernah commit."""

import base64
import sqlite3
from datetime import datetime, timezone
from uuid import uuid4

from app.core.crypto import get_crypto_service
from app.signing.constants import CA_WRAP_CONTEXT
from app.signing.verify import VerificationResult
from app.signing.x509 import Certificate, generate_ca, load_private_numbers


def iso_utc(value: datetime) -> str:
    return value.astimezone(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def ensure_ca(db: sqlite3.Connection) -> None:
    """Buat CA panitia sekali saja. Private key-nya disimpan terbungkus KEK dari ROOT_KEY."""
    if db.execute("SELECT 1 FROM signing_ca WHERE id = 1").fetchone() is not None:
        return
    cert_der, private_key_der = generate_ca(datetime.now(timezone.utc))
    nonce, wrapped, tag, key_version = get_crypto_service().wrap_secret(
        private_key_der, context=CA_WRAP_CONTEXT
    )
    db.execute(
        "INSERT INTO signing_ca (id, cert_der, wrap_nonce, wrapped_private_key, wrap_tag, key_version) "
        "VALUES (1, ?, ?, ?, ?, ?)",
        (cert_der, nonce, wrapped, tag, key_version),
    )


def _ca_row(db: sqlite3.Connection) -> sqlite3.Row:
    row = db.execute("SELECT * FROM signing_ca WHERE id = 1").fetchone()
    if row is None:
        raise RuntimeError("CA tanda tangan belum dibuat (ensure_ca belum jalan)")
    return row


def get_ca_cert_der(db: sqlite3.Connection) -> bytes:
    return _ca_row(db)["cert_der"]


def load_ca_signing_key(db: sqlite3.Connection) -> tuple[int, int, bytes]:
    """(n, d, cert_der) CA. Private key hanya didekripsi di memori saat dibutuhkan."""
    row = _ca_row(db)
    private_key_der = get_crypto_service().unwrap_secret(
        row["wrap_nonce"],
        row["wrapped_private_key"],
        row["wrap_tag"],
        context=CA_WRAP_CONTEXT,
        key_version=row["key_version"],
    )
    n, d = load_private_numbers(private_key_der)
    return n, d, row["cert_der"]


def active_certificate(db: sqlite3.Connection, user_id: str) -> sqlite3.Row | None:
    return db.execute(
        "SELECT * FROM signing_certificates WHERE user_id = ? AND revoked_at IS NULL",
        (user_id,),
    ).fetchone()


def certificate_by_serial(db: sqlite3.Connection, serial_hex: str) -> sqlite3.Row | None:
    return db.execute(
        "SELECT * FROM signing_certificates WHERE serial_hex = ?", (serial_hex,)
    ).fetchone()


def insert_certificate(db: sqlite3.Connection, *, user_id: str, cert: Certificate) -> str:
    certificate_id = str(uuid4())
    db.execute(
        "INSERT INTO signing_certificates "
        "(id, user_id, serial_hex, spki_der, cert_der, subject_cn, not_before, not_after) "
        "VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
        (
            certificate_id,
            user_id,
            cert.serial_hex,
            cert.spki_der,
            cert.der,
            cert.subject["CN"],
            iso_utc(cert.not_before),
            iso_utc(cert.not_after),
        ),
    )
    return certificate_id


def revoke_active_certificate(db: sqlite3.Connection, user_id: str) -> bool:
    cursor = db.execute(
        "UPDATE signing_certificates SET revoked_at = strftime('%Y-%m-%dT%H:%M:%fZ', 'now') "
        "WHERE user_id = ? AND revoked_at IS NULL",
        (user_id,),
    )
    return cursor.rowcount > 0


def record_signature(
    db: sqlite3.Connection,
    *,
    item_id: str,
    signer_user_id: str,
    certificate_id: str,
    pdf_sha256: bytes,
) -> None:
    db.execute(
        "INSERT INTO document_signatures (id, item_id, signer_user_id, certificate_id, pdf_sha256) "
        "VALUES (?, ?, ?, ?, ?)",
        (str(uuid4()), item_id, signer_user_id, certificate_id, pdf_sha256),
    )


def signature_record(db: sqlite3.Connection, item_id: str) -> sqlite3.Row | None:
    return db.execute(
        "SELECT * FROM document_signatures WHERE item_id = ?", (item_id,)
    ).fetchone()


def certificate_json(row: sqlite3.Row) -> dict:
    """Bentuk JSON `SigningCertificate` (kontrak 3.11)."""
    return {
        "id": row["id"],
        "serial_hex": row["serial_hex"],
        "subject_cn": row["subject_cn"],
        "not_before": row["not_before"],
        "not_after": row["not_after"],
        "created_at": row["created_at"],
        "public_key_spki_b64": base64.b64encode(row["spki_der"]).decode(),
        "certificate_der_b64": base64.b64encode(row["cert_der"]).decode(),
    }


def signature_status(
    db: sqlite3.Connection,
    result: VerificationResult,
    *,
    item: sqlite3.Row | None = None,
) -> dict:
    """Bentuk JSON `SignatureStatus` (kontrak 3.11). `item` None untuk PDF yang diunggah ke
    /signing/verify: tidak ada catatan server dan ketua tim tidak diketahui."""
    certificate = (
        certificate_by_serial(db, result.certificate_serial_hex)
        if result.certificate_serial_hex
        else None
    )
    record = signature_record(db, item["id"]) if item is not None else None

    is_leader = None
    if item is not None and item["owner_team_id"] is not None and result.signer_user_id:
        team = db.execute(
            "SELECT leader_id FROM teams WHERE id = ?", (item["owner_team_id"],)
        ).fetchone()
        is_leader = team is not None and team["leader_id"] == result.signer_user_id

    registered = certificate is not None
    revoked = registered and certificate["revoked_at"] is not None
    if result.status != "valid":
        verdict = "invalid"
    elif not registered or revoked or is_leader is False:
        verdict = "warning"
    else:
        verdict = "valid"

    return {
        "status": result.status,
        "verdict": verdict,
        "message": result.message,
        "signer": (
            {
                "name": result.signer_name,
                "user_id": result.signer_user_id,
                "certificate_serial_hex": result.certificate_serial_hex,
            }
            if result.signer_name is not None
            else None
        ),
        "signing_time": iso_utc(result.signing_time) if result.signing_time else None,
        "covers_whole_document": result.covers_whole_document,
        "certificate_registered": registered,
        "certificate_revoked": revoked,
        "signer_is_team_leader": is_leader,
        "server_record": (
            {"signed_at": record["signed_at"], "signer_user_id": record["signer_user_id"]}
            if record is not None
            else None
        ),
    }
