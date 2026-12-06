"""Helper test bersama Assignment 3 (fase 0). Dipakai test A1, A2, dan A3."""
import base64
import hashlib
import io
from datetime import datetime
from types import SimpleNamespace

from Crypto.PublicKey import RSA
from pypdf import PdfWriter
from pypdf.generic import DecodedStreamObject, DictionaryObject, NameObject


def make_pdf(pages: int = 1, text: str | None = None) -> bytes:
    """PDF A4 kosong di memori; `text` (ASCII) ditulis di halaman pertama."""
    writer = PdfWriter()
    for _ in range(pages):
        writer.add_blank_page(595, 842)
    if text is not None:
        page = writer.pages[0]
        font = DictionaryObject({
            NameObject("/Type"): NameObject("/Font"),
            NameObject("/Subtype"): NameObject("/Type1"),
            NameObject("/BaseFont"): NameObject("/Helvetica"),
        })
        page[NameObject("/Resources")] = DictionaryObject({
            NameObject("/Font"): DictionaryObject({NameObject("/F1"): writer._add_object(font)}),
        })
        escaped = text.replace("\\", "\\\\").replace("(", "\\(").replace(")", "\\)")
        stream = DecodedStreamObject()
        stream.set_data(f"BT /F1 12 Tf 72 770 Td ({escaped}) Tj ET".encode("ascii"))
        page[NameObject("/Contents")] = writer._add_object(stream)
    buf = io.BytesIO()
    writer.write(buf)
    return buf.getvalue()


def make_user_key() -> tuple[int, int, bytes]:
    """Key RSA-2048 khusus test: (n, d, spki_der)."""
    key = RSA.generate(2048)
    return key.n, key.d, key.publickey().export_key(format="DER")


def make_test_pki(now: datetime) -> SimpleNamespace:
    """CA RSA-3072 + sertifikat user RSA-2048 (CN "Ketua Tim", serialNumber "user-1") khusus test."""
    from app.signing import x509
    from app.signing.constants import USER_ORGANIZATION, USER_VALIDITY

    ca_der, ca_private_der = x509.generate_ca(now)
    ca = x509.parse_certificate(ca_der)
    ca_n, ca_d = x509.load_private_numbers(ca_private_der)
    n, d, spki = make_user_key()
    user_der = x509.issue_certificate(
        subject_name_der=x509.build_name(
            common_name="Ketua Tim", organization=USER_ORGANIZATION, user_id="user-1"
        ),
        subject_spki_der=spki,
        is_ca=False,
        issuer_name_der=ca.subject_der,
        issuer_spki_der=ca.spki_der,
        issuer_n=ca_n,
        issuer_d=ca_d,
        now=now,
        validity=USER_VALIDITY,
    )
    return SimpleNamespace(ca_der=ca_der, user_der=user_der, n=n, d=d)


def _csrf(client) -> dict:
    return {"X-CSRF-Token": client.cookies.get("csrf_access_token", "")}


def register_signing_key(client, user_id: str, n: int, d: int, spki: bytes, *, tamper=False):
    """Challenge → PoP → POST /signing/keys, seperti browser. Kembalikan (respons, body)."""
    from app.signing.constants import POP_PREFIX
    from app.signing.rsa_pkcs1 import sign_message

    challenge = client.post("/api/signing/keys/challenge", headers=_csrf(client)).json()
    message = "|".join(
        [POP_PREFIX, user_id, challenge["challenge_b64"], hashlib.sha256(spki).hexdigest()]
    ).encode()
    signature = sign_message(message + (b"!" if tamper else b""), n, d)
    body = {
        "challenge_id": challenge["challenge_id"],
        "public_key_spki_b64": base64.b64encode(spki).decode(),
        "pop_signature_b64": base64.b64encode(signature).decode(),
    }
    return client.post("/api/signing/keys", json=body, headers=_csrf(client)), body


def sign_team_proposal(client, leader_id: str) -> dict:
    """Ketua (sudah login dan terverifikasi) mendaftarkan key lalu menandatangani proposal aktif."""
    from app.signing.rsa_pkcs1 import sign_message

    n, d, spki = make_user_key()
    response, _ = register_signing_key(client, leader_id, n, d, spki)
    assert response.status_code == 201, response.text
    response = client.post("/api/teams/me/proposal/sign/prepare", json={}, headers=_csrf(client))
    assert response.status_code == 200, response.text
    prepared = response.json()
    signature = sign_message(base64.b64decode(prepared["signed_attrs_b64"]), n, d)
    body = {"session_id": prepared["session_id"], "signature_b64": base64.b64encode(signature).decode()}
    response = client.post("/api/teams/me/proposal/sign/complete", json=body, headers=_csrf(client))
    assert response.status_code == 200, response.text
    return response.json()
