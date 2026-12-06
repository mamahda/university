"""Penerbitan dan verifikasi sertifikat X.509 v3 untuk CA panitia."""

from dataclasses import dataclass
from datetime import datetime, timedelta, timezone
from hashlib import sha1
from secrets import token_bytes

from Crypto.PublicKey import RSA

from . import der as asn1
from .constants import (
    CA_COMMON_NAME,
    CA_COUNTRY,
    CA_ORGANIZATION,
    CA_VALIDITY,
    CLOCK_SKEW,
    KEY_USAGE_CA,
    KEY_USAGE_USER,
    OID_CN,
    OID_COUNTRY,
    OID_EXT_AUTHORITY_KEY_ID,
    OID_EXT_BASIC_CONSTRAINTS,
    OID_EXT_KEY_USAGE,
    OID_EXT_SUBJECT_KEY_ID,
    OID_ORGANIZATION,
    OID_SERIAL_NUMBER,
    OID_SHA256_WITH_RSA,
    RSA_CA_BITS,
    RSA_PUBLIC_EXPONENT,
)
from .errors import CertificateError, DerError
from .rsa_pkcs1 import RsaPublicKey, encode_spki, parse_spki, sign_message, verify_message

_SIGNATURE_ALGORITHM = asn1.sequence(asn1.oid(OID_SHA256_WITH_RSA), asn1.null())
_NAME_FIELDS = {
    OID_COUNTRY: "C",
    OID_ORGANIZATION: "O",
    OID_CN: "CN",
    OID_SERIAL_NUMBER: "serialNumber",
}


@dataclass(frozen=True)
class Certificate:
    der: bytes
    tbs_der: bytes
    serial: int
    issuer_der: bytes          # DER Name issuer (dipakai CMS IssuerAndSerialNumber)
    subject_der: bytes
    subject: dict[str, str]    # {"C":..., "O":..., "CN":..., "serialNumber":...}
    not_before: datetime
    not_after: datetime
    spki_der: bytes
    public_key: RsaPublicKey
    is_ca: bool
    key_usage: bytes           # isi data BIT STRING keyUsage (mis. b"\xc0")
    signature: bytes

    @property
    def serial_hex(self) -> str:
        return format(self.serial, "x")


def build_name(*, common_name: str, organization: str, user_id: str | None = None) -> bytes:
    attributes = [
        (OID_COUNTRY, asn1.printable_string(CA_COUNTRY)),
        (OID_ORGANIZATION, asn1.utf8_string(organization)),
        (OID_CN, asn1.utf8_string(common_name)),
    ]
    if user_id is not None:
        attributes.append((OID_SERIAL_NUMBER, asn1.printable_string(user_id)))
    return asn1.sequence(*(
        asn1.set_of(asn1.sequence(asn1.oid(oid), value)) for oid, value in attributes
    ))


def _key_identifier(spki_der: bytes) -> bytes:
    parse_spki(spki_der)
    _, public_key = asn1.parse(spki_der).children()
    _, key_bits = asn1.read_bit_string(public_key)
    return sha1(key_bits).digest()


def _extension(oid: str, value: bytes, *, critical: bool = False) -> bytes:
    fields = [asn1.oid(oid)]
    if critical:
        fields.append(asn1.boolean(True))
    fields.append(asn1.octet_string(value))
    return asn1.sequence(*fields)


def issue_certificate(
    *,
    subject_name_der: bytes,
    subject_spki_der: bytes,
    is_ca: bool,
    issuer_name_der: bytes,
    issuer_spki_der: bytes,
    issuer_n: int,
    issuer_d: int,
    now: datetime,
    validity: timedelta,
) -> bytes:
    if now.utcoffset() is None or validity <= timedelta(0):
        raise ValueError("Tanggal penerbitan dan durasi sertifikat harus valid")
    now = now.astimezone(timezone.utc)
    serial = int.from_bytes(token_bytes(16), "big") & ((1 << 127) - 1)
    while serial == 0:
        serial = int.from_bytes(token_bytes(16), "big") & ((1 << 127) - 1)

    subject_key_id = _key_identifier(subject_spki_der)
    issuer_key_id = _key_identifier(issuer_spki_der)
    constraints = asn1.sequence(asn1.boolean(True)) if is_ca else asn1.sequence()
    extensions = asn1.sequence(
        _extension(OID_EXT_BASIC_CONSTRAINTS, constraints, critical=True),
        _extension(OID_EXT_KEY_USAGE, KEY_USAGE_CA if is_ca else KEY_USAGE_USER, critical=True),
        _extension(OID_EXT_SUBJECT_KEY_ID, asn1.octet_string(subject_key_id)),
        _extension(OID_EXT_AUTHORITY_KEY_ID, asn1.sequence(asn1.implicit_primitive(0, issuer_key_id))),
    )
    tbs = asn1.sequence(
        asn1.explicit(0, asn1.integer(2)),
        asn1.integer(serial),
        _SIGNATURE_ALGORITHM,
        issuer_name_der,
        asn1.sequence(asn1.utc_time(now - CLOCK_SKEW), asn1.utc_time(now + validity)),
        subject_name_der,
        subject_spki_der,
        asn1.explicit(3, extensions),
    )
    signature = sign_message(tbs, issuer_n, issuer_d)
    return asn1.sequence(tbs, _SIGNATURE_ALGORITHM, asn1.bit_string(signature))


def generate_ca(now: datetime) -> tuple[bytes, bytes]:
    key = RSA.generate(RSA_CA_BITS, e=RSA_PUBLIC_EXPONENT)
    name = build_name(common_name=CA_COMMON_NAME, organization=CA_ORGANIZATION)
    spki = encode_spki(RsaPublicKey(key.n, key.e))
    certificate = issue_certificate(
        subject_name_der=name,
        subject_spki_der=spki,
        is_ca=True,
        issuer_name_der=name,
        issuer_spki_der=spki,
        issuer_n=key.n,
        issuer_d=key.d,
        now=now,
        validity=CA_VALIDITY,
    )
    return certificate, key.export_key(format="DER", pkcs=8)


def load_private_numbers(pkcs8_der: bytes) -> tuple[int, int]:
    key = RSA.import_key(pkcs8_der)
    if not key.has_private():
        raise ValueError("Data kunci CA harus berisi kunci privat RSA")
    return key.n, key.d


def _sequence_fields(node: asn1.Node, count: int) -> list[asn1.Node]:
    fields = asn1.expect(node, 0x30).children()
    if len(fields) != count:
        raise DerError("Jumlah field sertifikat tidak valid")
    return fields


def _read_name(node: asn1.Node) -> dict[str, str]:
    name = {}
    for rdn in asn1.expect(node, 0x30).children():
        for attribute in asn1.expect(rdn, 0x31).children():
            oid, value = _sequence_fields(attribute, 2)
            label = _NAME_FIELDS.get(asn1.read_oid(oid))
            if label is not None:
                if label in name:
                    raise DerError("Atribut identitas sertifikat berulang")
                name[label] = asn1.read_string(value)
    return name


def _read_extensions(node: asn1.Node) -> tuple[bool, bytes]:
    extensions = asn1.parse(asn1.expect(node, 0xA3).content)
    is_ca = False
    key_usage = b""
    seen = set()
    for extension in asn1.expect(extensions, 0x30).children():
        fields = asn1.expect(extension, 0x30).children()
        if len(fields) not in (2, 3):
            raise DerError("Struktur extension sertifikat tidak valid")
        oid = asn1.read_oid(fields[0])
        if oid in seen:
            raise DerError("Extension sertifikat berulang")
        seen.add(oid)
        critical = len(fields) == 3
        if critical and not asn1.read_boolean(fields[1]):
            raise DerError("Flag critical bernilai FALSE harus dihilangkan")
        value = asn1.read_octet_string(fields[-1])

        if oid == OID_EXT_BASIC_CONSTRAINTS:
            constraints = asn1.expect(asn1.parse(value), 0x30).children()
            if constraints:
                if len(constraints) != 1 or not asn1.read_boolean(constraints[0]):
                    raise DerError("Basic Constraints di luar profil sertifikat Schematics NIC")
                is_ca = True
        elif oid == OID_EXT_KEY_USAGE:
            _, key_usage = asn1.read_bit_string(asn1.parse(value))
        elif critical:
            raise DerError("Extension critical sertifikat tidak didukung")
    return is_ca, key_usage


def parse_certificate(der: bytes) -> Certificate:
    tbs, algorithm, signature = _sequence_fields(asn1.parse(der), 3)
    version, serial, tbs_algorithm, issuer, validity, subject, spki, extensions = _sequence_fields(tbs, 8)
    if asn1.read_integer(asn1.parse(asn1.expect(version, 0xA0).content)) != 2:
        raise DerError("Sertifikat harus menggunakan X.509 v3")
    if tbs_algorithm.raw != _SIGNATURE_ALGORITHM or algorithm.raw != _SIGNATURE_ALGORITHM:
        raise DerError("Algoritma tanda tangan sertifikat harus SHA-256 dengan RSA")
    serial_number = asn1.read_integer(serial)
    if serial_number <= 0:
        raise DerError("Nomor seri sertifikat harus positif")
    not_before, not_after = map(asn1.read_time, _sequence_fields(validity, 2))
    if not_before > not_after:
        raise DerError("Masa berlaku sertifikat tidak valid")
    unused, signature_bytes = asn1.read_bit_string(signature)
    if unused or not signature_bytes:
        raise DerError("BIT STRING tanda tangan sertifikat tidak valid")
    is_ca, key_usage = _read_extensions(extensions)
    return Certificate(
        der=der,
        tbs_der=tbs.raw,
        serial=serial_number,
        issuer_der=asn1.expect(issuer, 0x30).raw,
        subject_der=subject.raw,
        subject=_read_name(subject),
        not_before=not_before,
        not_after=not_after,
        spki_der=spki.raw,
        public_key=parse_spki(spki.raw),
        is_ca=is_ca,
        key_usage=key_usage,
        signature=signature_bytes,
    )


def verify_certificate(cert: Certificate, issuer: Certificate, at: datetime) -> None:
    if cert.issuer_der != issuer.subject_der:
        raise CertificateError("issuer_mismatch")
    if not issuer.is_ca or not issuer.key_usage or not (issuer.key_usage[0] & 0x04):
        raise CertificateError("issuer_not_ca")
    if not verify_message(cert.signature, cert.tbs_der, issuer.public_key):
        raise CertificateError("bad_signature")
    if at < cert.not_before:
        raise CertificateError("not_yet_valid")
    if at > cert.not_after:
        raise CertificateError("expired")
    if not cert.is_ca and (not cert.key_usage or not (cert.key_usage[0] & 0x80)):
        raise CertificateError("bad_key_usage")
