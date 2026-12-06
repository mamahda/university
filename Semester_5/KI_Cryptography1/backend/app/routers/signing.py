"""Tanda tangan digital proposal (Assignment 3, kontrak 3.11).

Private key peserta tidak pernah sampai ke server: browser menandatangani pesan PoP dan
signedAttrs, server hanya memverifikasi, menerbitkan sertifikat, dan menyematkan CMS.
Endpoint #8 (`GET /items/{id}/signature`) ada di `items.py`.
"""

import base64
import binascii
import hashlib
import secrets
import sqlite3
from datetime import datetime, timezone
from urllib.parse import unquote

from fastapi import APIRouter, Depends, Header, HTTPException, Request, Response
from pydantic import BaseModel, ConfigDict, Field
from starlette import status
from starlette.concurrency import run_in_threadpool

from app.core.config import Settings, get_settings
from app.core.security import CurrentUser, get_current_user, require_csrf, require_roles
from app.db.audit import log_action
from app.db.items import get_active_item, read_file, read_item, read_original_filename, save_file
from app.db.signing import (
    active_certificate,
    certificate_json,
    get_ca_cert_der,
    insert_certificate,
    load_ca_signing_key,
    record_signature,
    revoke_active_certificate,
    signature_record,
    signature_status,
)
from app.db.views import item_meta
from app.dependencies import get_db, read_upload, require_consent
from app.routers.items import _get_editable_team
from app.routers.sharing_keys import NoStoreRoute
from app.signing.cms import build_content_info, build_signed_attrs
from app.signing.constants import CHALLENGE_BYTES, POP_PREFIX, SESSION_TTL_SECONDS, USER_ORGANIZATION, USER_VALIDITY
from app.signing.errors import PdfSignatureError, SigningError
from app.signing.pdf import byte_range_digest, embed_cms, prepare_signature_placeholder
from app.signing.rsa_pkcs1 import RsaPublicKey, encode_spki, parse_spki, require_user_key, verify_message
from app.signing.sessions import store
from app.signing.verify import verify_pdf
from app.signing.x509 import build_name, issue_certificate, parse_certificate

router = APIRouter(tags=["signing"], route_class=NoStoreRoute)

CA_FILENAME = "schematics-nic-root-ca.crt"


class RegisterKeyRequest(BaseModel):
    model_config = ConfigDict(extra="forbid")

    challenge_id: str = Field(min_length=1, max_length=200)
    public_key_spki_b64: str = Field(min_length=1, max_length=1024)
    pop_signature_b64: str = Field(min_length=1, max_length=1024)


class SignCompleteRequest(BaseModel):
    model_config = ConfigDict(extra="forbid")

    session_id: str = Field(min_length=1, max_length=200)
    signature_b64: str = Field(min_length=1, max_length=1024)


def _error(status_code: int, code: str, message: str) -> HTTPException:
    return HTTPException(status_code, {"code": code, "message": message})


def _b64(data: bytes) -> str:
    return base64.b64encode(data).decode()


def _b64decode(value: str) -> bytes | None:
    try:
        return base64.b64decode(value, validate=True)
    except (binascii.Error, ValueError):
        return None


def _require_can_register(db: sqlite3.Connection, user_id: str) -> None:
    user = db.execute(
        "SELECT verification_status FROM users WHERE id = ?", (user_id,)
    ).fetchone()
    if user["verification_status"] != "terverifikasi":
        raise _error(
            409,
            "verification_required",
            "Kunci tanda tangan tersedia setelah data Anda diverifikasi panitia",
        )
    if active_certificate(db, user_id) is not None:
        raise _error(409, "key_exists", "Anda sudah punya kunci tanda tangan aktif")


def _user_public_key(encoded: str) -> tuple[bytes, RsaPublicKey]:
    """SPKI harus kanonik (base64 dan DER bolak-balik identik) dan RSA-2048, e = 65537."""
    der = _b64decode(encoded)
    try:
        if der is None or _b64(der) != encoded:
            raise ValueError("base64 tidak kanonik")
        key = parse_spki(der)
        if encode_spki(key) != der:
            raise ValueError("DER tidak kanonik")
        require_user_key(key)
    except (ValueError, SigningError):
        raise _error(400, "invalid_public_key", "Public key tidak valid") from None
    return der, key


@router.get("/signing/ca.crt")
def download_ca_certificate(db: sqlite3.Connection = Depends(get_db)) -> Response:
    return Response(
        get_ca_cert_der(db),
        media_type="application/pkix-cert",
        headers={"Content-Disposition": f'attachment; filename="{CA_FILENAME}"'},
    )


@router.get("/signing/keys/me")
def get_my_key(
    current_user: CurrentUser = Depends(require_roles("peserta")),
    db: sqlite3.Connection = Depends(get_db),
) -> dict:
    row = active_certificate(db, current_user.id)
    return {"certificate": certificate_json(row) if row is not None else None}


@router.post("/signing/keys/challenge")
def create_challenge(
    current_user: CurrentUser = Depends(require_roles("peserta")),
    db: sqlite3.Connection = Depends(get_db),
    _consent: None = Depends(require_consent),
    _csrf: None = Depends(require_csrf),
) -> dict:
    _require_can_register(db, current_user.id)
    challenge = secrets.token_bytes(CHALLENGE_BYTES)
    challenge_id = store.put("pop", current_user.id, {"challenge": challenge})
    return {
        "challenge_id": challenge_id,
        "challenge_b64": _b64(challenge),
        "expires_in": SESSION_TTL_SECONDS,
    }


@router.post("/signing/keys", status_code=status.HTTP_201_CREATED)
def register_key(
    body: RegisterKeyRequest,
    current_user: CurrentUser = Depends(require_roles("peserta")),
    db: sqlite3.Connection = Depends(get_db),
    _consent: None = Depends(require_consent),
    _csrf: None = Depends(require_csrf),
) -> dict:
    _require_can_register(db, current_user.id)
    full_name = read_item(db, owner_user_id=current_user.id, field="full_name")
    if not full_name:
        raise _error(409, "profile_incomplete", "Lengkapi nama lengkap di profil dulu")

    session = store.take("pop", body.challenge_id, current_user.id)
    if session is None:
        raise _error(400, "challenge_invalid", "Challenge tidak valid atau kedaluwarsa, ulangi")
    spki_der, public_key = _user_public_key(body.public_key_spki_b64)

    # Proof of possession: browser membuktikan memegang private key pasangan SPKI ini.
    message = "|".join(
        [POP_PREFIX, current_user.id, _b64(session["challenge"]), hashlib.sha256(spki_der).hexdigest()]
    ).encode("utf-8")
    signature = _b64decode(body.pop_signature_b64)
    if signature is None or not verify_message(signature, message, public_key):
        raise _error(400, "pop_invalid", "Bukti kepemilikan kunci tidak valid")

    ca_n, ca_d, ca_cert_der = load_ca_signing_key(db)
    ca = parse_certificate(ca_cert_der)
    cert_der = issue_certificate(
        subject_name_der=build_name(
            common_name=full_name, organization=USER_ORGANIZATION, user_id=current_user.id
        ),
        subject_spki_der=spki_der,
        is_ca=False,
        issuer_name_der=ca.subject_der,
        issuer_spki_der=ca.spki_der,
        issuer_n=ca_n,
        issuer_d=ca_d,
        now=datetime.now(timezone.utc),
        validity=USER_VALIDITY,
    )
    try:
        insert_certificate(db, user_id=current_user.id, cert=parse_certificate(cert_der))
    except sqlite3.IntegrityError:  # dua pendaftaran bersamaan: indeks unik menolak yang kedua
        raise _error(409, "key_exists", "Anda sudah punya kunci tanda tangan aktif") from None
    log_action(db, actor_id=current_user.id, action="signing_key_registered")
    return certificate_json(active_certificate(db, current_user.id))


@router.delete("/signing/keys/me", status_code=status.HTTP_204_NO_CONTENT)
def revoke_key(
    current_user: CurrentUser = Depends(require_roles("peserta")),
    db: sqlite3.Connection = Depends(get_db),
    _csrf: None = Depends(require_csrf),
) -> Response:
    if not revoke_active_certificate(db, current_user.id):
        raise _error(404, "not_found", "Tidak ada kunci tanda tangan aktif")
    log_action(db, actor_id=current_user.id, action="signing_key_revoked")
    return Response(status_code=status.HTTP_204_NO_CONTENT)


def _pdf_error(exc: PdfSignatureError) -> HTTPException:
    if exc.code == "already_signed":
        return _error(409, "already_signed", "Proposal sudah berisi tanda tangan")
    if exc.code == "pdf_encrypted":
        return _error(400, "pdf_encrypted", "PDF terkunci password tidak bisa ditandatangani")
    return _error(400, "pdf_invalid", "PDF proposal tidak bisa diproses untuk ditandatangani")


@router.post("/teams/me/proposal/sign/prepare")
def prepare_proposal_sign(
    current_user: CurrentUser = Depends(get_current_user),
    db: sqlite3.Connection = Depends(get_db),
    settings: Settings = Depends(get_settings),
    _csrf: None = Depends(require_csrf),
) -> dict:
    team = _get_editable_team(db, current_user)
    certificate = active_certificate(db, current_user.id)
    if certificate is None:
        raise _error(409, "key_required", "Buat kunci tanda tangan dulu")
    proposal = get_active_item(db, field="proposal", owner_team_id=team["id"])
    if proposal is None:
        raise _error(409, "proposal_missing", "Unggah proposal dulu")
    if signature_record(db, proposal["id"]) is not None:
        raise _error(409, "already_signed", "Proposal ini sudah ditandatangani")

    pdf = read_file(db, proposal["id"], settings.storage_dir_abs)
    signing_time = datetime.now(timezone.utc).replace(microsecond=0)
    try:
        prepared = prepare_signature_placeholder(
            pdf, signer_name=certificate["subject_cn"], signing_time=signing_time
        )
    except PdfSignatureError as exc:
        raise _pdf_error(exc) from None
    digest = byte_range_digest(prepared.data, prepared.byte_range)
    signed_attrs = build_signed_attrs(digest, signing_time)
    session_id = store.put(
        "sign",
        current_user.id,
        {
            "item_id": proposal["id"],
            "prepared": prepared,
            "signed_attrs_set": signed_attrs,
            "certificate_id": certificate["id"],
        },
    )
    return {
        "session_id": session_id,
        "item_id": proposal["id"],
        "expires_in": SESSION_TTL_SECONDS,
        "prepared_pdf_b64": _b64(prepared.data),
        "byte_range": list(prepared.byte_range),
        "content_digest_hex": digest.hex(),
        "signed_attrs_b64": _b64(signed_attrs),
    }


@router.post("/teams/me/proposal/sign/complete")
def complete_proposal_sign(
    body: SignCompleteRequest,
    current_user: CurrentUser = Depends(get_current_user),
    db: sqlite3.Connection = Depends(get_db),
    settings: Settings = Depends(get_settings),
    _csrf: None = Depends(require_csrf),
) -> dict:
    team = _get_editable_team(db, current_user)
    session = store.take("sign", body.session_id, current_user.id)
    if session is None:
        raise _error(400, "session_invalid", "Sesi tanda tangan tidak valid atau kedaluwarsa, ulangi")
    proposal = get_active_item(db, field="proposal", owner_team_id=team["id"])
    if proposal is None or proposal["id"] != session["item_id"]:
        raise _error(409, "proposal_changed", "Proposal berubah sejak disiapkan, ulangi")
    certificate = db.execute(
        "SELECT * FROM signing_certificates WHERE id = ? AND revoked_at IS NULL",
        (session["certificate_id"],),
    ).fetchone()
    if certificate is None:
        raise _error(409, "key_required", "Kunci tanda tangan sudah dicabut, buat kunci baru")

    signature = _b64decode(body.signature_b64)
    public_key = parse_spki(certificate["spki_der"])
    if signature is None or not verify_message(signature, session["signed_attrs_set"], public_key):
        raise _error(400, "signature_invalid", "Tanda tangan tidak cocok dengan kunci terdaftar")

    ca_cert_der = get_ca_cert_der(db)
    try:
        cms = build_content_info(
            signed_attrs_set=session["signed_attrs_set"],
            signature=signature,
            signer_cert_der=certificate["cert_der"],
            ca_cert_der=ca_cert_der,
        )
        signed_pdf = embed_cms(session["prepared"], cms)
    except PdfSignatureError:
        raise _error(422, "signed_pdf_invalid", "PDF bertanda tangan gagal dibuat") from None
    result = verify_pdf(signed_pdf, ca_cert_der=ca_cert_der, now=datetime.now(timezone.utc))
    if result.status != "valid":
        raise _error(422, "signed_pdf_invalid", "PDF bertanda tangan gagal diverifikasi")

    # Nama file dibaca sebelum save_file men-shred item proposal lama.
    filename = read_original_filename(db, proposal["id"]) or "proposal.pdf"
    save_file(
        db,
        field="proposal",
        data=signed_pdf,
        ext="pdf",
        content_type="application/pdf",
        storage_dir=settings.storage_dir_abs,
        owner_team_id=team["id"],
        original_filename=filename,
    )
    signed_item = get_active_item(db, field="proposal", owner_team_id=team["id"])
    record_signature(
        db,
        item_id=signed_item["id"],
        signer_user_id=current_user.id,
        certificate_id=certificate["id"],
        pdf_sha256=hashlib.sha256(signed_pdf).digest(),
    )
    log_action(db, actor_id=current_user.id, action="sign_proposal", item_id=signed_item["id"])
    return {
        "item": item_meta(db, signed_item),
        "signature": signature_status(db, result, item=signed_item),
    }


@router.post("/signing/verify")
async def verify_uploaded_pdf(
    request: Request,
    filename: str = Header(alias="X-Filename"),
    _user: CurrentUser = Depends(require_roles("peserta", "juri", "superadmin")),
    db: sqlite3.Connection = Depends(get_db),
    _csrf: None = Depends(require_csrf),
) -> dict:
    # PDF hanya diperiksa di memori, tidak disimpan.
    data, _, _ = await read_upload(request, unquote(filename), {"pdf": "application/pdf"}, max_mb=10)
    result = await run_in_threadpool(
        verify_pdf, data, ca_cert_der=get_ca_cert_der(db), now=datetime.now(timezone.utc)
    )
    return signature_status(db, result)
