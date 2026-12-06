"""Verifikasi tanda tangan PDF (A2)."""
from dataclasses import dataclass
from datetime import datetime
from typing import Literal

from . import cms, pdf, rsa_pkcs1, x509
from .errors import CertificateError, DerError, PdfSignatureError

Status = Literal["valid", "unsigned", "malformed", "digest_mismatch",
                 "invalid_signature", "untrusted_certificate", "modified_after_signing"]

_MESSAGES: dict[Status, str] = {
    "unsigned": "Dokumen belum ditandatangani.",
    "malformed": "Struktur tanda tangan tidak valid.",
    "digest_mismatch": "Isi dokumen berubah setelah ditandatangani.",
    "invalid_signature": "Tanda tangan tidak cocok dengan sertifikat.",
    "untrusted_certificate": "Sertifikat penanda tangan tidak diterbitkan CA Schematics NIC.",
    "modified_after_signing": "Ada perubahan yang ditambahkan setelah tanda tangan.",
    "valid": "Tanda tangan valid dan dokumen utuh.",
}


@dataclass(frozen=True)
class VerificationResult:
    status: Status
    message: str                       # bahasa Indonesia, lihat tabel 3.8
    signer_name: str | None            # CN sertifikat
    signer_user_id: str | None         # atribut serialNumber
    certificate_serial_hex: str | None
    signing_time: datetime | None
    byte_range: tuple[int, int, int, int] | None
    covers_whole_document: bool


def _find_signer(parsed: cms.ParsedCms) -> x509.Certificate | None:
    for cert_der in parsed.certificates:
        try:
            certificate = x509.parse_certificate(cert_der)
        except (DerError, CertificateError):
            continue
        if certificate.issuer_der == parsed.signer_issuer_der and certificate.serial == parsed.signer_serial:
            return certificate
    return None


def verify_pdf(pdf_bytes: bytes, *, ca_cert_der: bytes, now: datetime) -> VerificationResult:
    byte_range = None
    signing_time = None
    signer = None
    covers_whole_document = False

    def result(status: Status) -> VerificationResult:
        return VerificationResult(
            status=status,
            message=_MESSAGES[status],
            signer_name=signer.subject.get("CN") if signer is not None else None,
            signer_user_id=signer.subject.get("serialNumber") if signer is not None else None,
            certificate_serial_hex=signer.serial_hex if signer is not None else None,
            signing_time=signing_time,
            byte_range=byte_range,
            covers_whole_document=covers_whole_document,
        )

    try:
        # Ekstraksi mengikat celah ByteRange ke token /Contents milik field tanda tangan.
        signatures = pdf.extract_signatures(pdf_bytes)
    except (PdfSignatureError, DerError):
        return result("malformed")
    if not signatures:
        return result("unsigned")
    if len(signatures) != 1:
        return result("malformed")

    signature = signatures[0]
    byte_range = signature.byte_range
    start, a, b, c = byte_range
    if start != 0 or not (0 < a < b and 0 <= c and b + c <= len(pdf_bytes)):
        return result("malformed")
    covers_whole_document = b + c == len(pdf_bytes)

    try:
        parsed = cms.parse_content_info(signature.cms_der)
    except (DerError, PdfSignatureError):
        return result("malformed")
    signing_time = parsed.signing_time
    signer = _find_signer(parsed)
    if signer is None:
        return result("malformed")

    if parsed.message_digest != pdf.byte_range_digest(pdf_bytes, byte_range):
        return result("digest_mismatch")
    try:
        if not rsa_pkcs1.verify_message(parsed.signature, parsed.signed_attrs_set, signer.public_key):
            return result("invalid_signature")
    except ValueError:
        return result("invalid_signature")

    try:
        ca = x509.parse_certificate(ca_cert_der)
        x509.verify_certificate(signer, ca, at=signing_time or now)
    except (DerError, CertificateError, ValueError):
        return result("untrusted_certificate")
    if not covers_whole_document:
        return result("modified_after_signing")
    return result("valid")
