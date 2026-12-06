"""Test verify_pdf (A2, kontrak 3.8): satu test untuk setiap status."""
import io
import re
from datetime import datetime, timezone
from hashlib import sha256

import pytest
from pypdf import PdfReader, PdfWriter

from app.signing.cms import build_content_info, build_signed_attrs
from app.signing.pdf import byte_range_digest, embed_cms, prepare_signature_placeholder
from app.signing.rsa_pkcs1 import sign_digest
from app.signing.verify import verify_pdf
from signing_helpers import make_pdf, make_test_pki

NOW = datetime.now(timezone.utc).replace(microsecond=0)


@pytest.fixture(scope="module")
def pki():
    return make_test_pki(NOW)


def sign_pdf(signer, *, signature: bytes | None = None) -> bytes:
    """Tanda tangani PDF contoh seperti alur prepare/complete: signedAttrs ditandatangani key user."""
    prepared = prepare_signature_placeholder(
        make_pdf(text="Proposal Tim"), signer_name="Ketua Tim", signing_time=NOW
    )
    attrs = build_signed_attrs(byte_range_digest(prepared.data, prepared.byte_range), NOW)
    cms = build_content_info(
        signed_attrs_set=attrs,
        signature=signature or sign_digest(sha256(attrs).digest(), signer.n, signer.d),
        signer_cert_der=signer.user_der,
        ca_cert_der=signer.ca_der,
    )
    return embed_cms(prepared, cms)


def check(pdf_bytes: bytes, pki):
    return verify_pdf(pdf_bytes, ca_cert_der=pki.ca_der, now=NOW)


def test_valid_signature(pki):
    signed = sign_pdf(pki)
    result = check(signed, pki)
    assert result.status == "valid"
    assert result.message == "Tanda tangan valid dan dokumen utuh."
    assert (result.signer_name, result.signer_user_id) == ("Ketua Tim", "user-1")
    assert result.certificate_serial_hex
    assert result.signing_time == NOW
    assert result.covers_whole_document is True
    start, a, b, c = result.byte_range
    assert start == 0 and b + c == len(signed)


def test_unsigned_pdf(pki):
    result = check(make_pdf(), pki)
    assert result.status == "unsigned"
    assert result.message == "Dokumen belum ditandatangani."
    assert result.signer_name is None


def test_one_changed_byte_is_digest_mismatch(pki):
    signed = sign_pdf(pki)
    tampered = signed.replace(b"(Proposal Tim)", b"(Proposal Tom)", 1)
    assert tampered != signed
    result = check(tampered, pki)
    assert result.status == "digest_mismatch"
    assert result.signer_name == "Ketua Tim"  # sertifikat sudah terbaca sebelum cek digest


def test_replaced_signature_is_invalid_signature(pki):
    other_signature = sign_digest(sha256(b"data lain").digest(), pki.n, pki.d)
    result = check(sign_pdf(pki, signature=other_signature), pki)
    assert result.status == "invalid_signature"


def test_certificate_from_another_ca_is_untrusted(pki):
    other = make_test_pki(NOW)
    result = check(sign_pdf(other), pki)
    assert result.status == "untrusted_certificate"
    assert result.message == "Sertifikat penanda tangan tidak diterbitkan CA Schematics NIC."


def test_incremental_update_after_signing_is_modified_after_signing(pki):
    signed = sign_pdf(pki)
    writer = PdfWriter(PdfReader(io.BytesIO(signed)), incremental=True)
    writer.add_metadata({"/Title": "Diubah setelah ditandatangani"})
    buffer = io.BytesIO()
    writer.write(buffer)
    result = check(buffer.getvalue(), pki)
    assert result.status == "modified_after_signing"
    assert result.covers_whole_document is False


def test_byte_range_that_misses_the_contents_slot_is_malformed(pki):
    signed = sign_pdf(pki)
    match = re.search(rb"/ByteRange\s*\[ 0 (\d+) (\d+) (\d+)\s*\]", signed)
    a, b, c = (int(value) for value in match.groups())
    # Celah digeser 2 byte; panjang teks dipertahankan agar offset lain tidak bergeser.
    shifted = f"/ByteRange [ 0 {a + 2} {b} {c}".encode().ljust(len(match.group(0)) - 2) + b" ]"
    tampered = signed[:match.start()] + shifted + signed[match.end():]
    assert len(tampered) == len(signed)
    assert check(tampered, pki).status == "malformed"
