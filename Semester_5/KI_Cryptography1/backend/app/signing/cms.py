"""CMS SignedData detached untuk slot tanda tangan PDF."""
from dataclasses import dataclass
from datetime import datetime

from . import der as asn1, x509
from .constants import (
    OID_ATTR_CONTENT_TYPE,
    OID_ATTR_MESSAGE_DIGEST,
    OID_ATTR_SIGNING_TIME,
    OID_DATA,
    OID_RSA_ENCRYPTION,
    OID_SHA256,
    OID_SHA256_WITH_RSA,
    OID_SIGNED_DATA,
    SHA256_LEN,
)
from .errors import PdfSignatureError

_SEQUENCE = 0x30
_SET = 0x31
_CONTEXT_0 = 0xA0


def build_signed_attrs(content_digest: bytes, signing_time: datetime) -> bytes:
    if len(content_digest) != SHA256_LEN:
        raise ValueError("Digest SHA-256 harus 32 byte")
    return asn1.set_of(
        asn1.sequence(asn1.oid(OID_ATTR_CONTENT_TYPE), asn1.set_of(asn1.oid(OID_DATA))),
        asn1.sequence(asn1.oid(OID_ATTR_SIGNING_TIME), asn1.set_of(asn1.utc_time(signing_time))),
        asn1.sequence(asn1.oid(OID_ATTR_MESSAGE_DIGEST), asn1.set_of(asn1.octet_string(content_digest))),
    )


def build_content_info(*, signed_attrs_set: bytes, signature: bytes,
                       signer_cert_der: bytes, ca_cert_der: bytes) -> bytes:
    if signed_attrs_set[:1] != bytes([_SET]):
        raise PdfSignatureError("malformed")
    certificate = x509.parse_certificate(signer_cert_der)
    version = asn1.integer(1)
    digest_algorithm = asn1.sequence(asn1.oid(OID_SHA256))
    signer_info = asn1.sequence(
        version,
        asn1.sequence(certificate.issuer_der, asn1.integer(certificate.serial)),
        digest_algorithm,
        # Di CMS tag SET diganti [0] IMPLICIT. Panjang dan isi yang ditandatangani tetap sama.
        bytes([_CONTEXT_0]) + signed_attrs_set[1:],
        asn1.sequence(asn1.oid(OID_RSA_ENCRYPTION), asn1.null()),
        asn1.octet_string(signature),
    )
    signed_data = asn1.sequence(
        version,
        asn1.set_of(digest_algorithm),
        asn1.sequence(asn1.oid(OID_DATA)),
        asn1.implicit_constructed(0, signer_cert_der + ca_cert_der),
        asn1.set_of(signer_info),
    )
    return asn1.sequence(asn1.oid(OID_SIGNED_DATA), asn1.explicit(0, signed_data))


@dataclass(frozen=True)
class ParsedCms:
    signed_attrs_set: bytes       # sudah dikembalikan ke tag 0x31 (siap di-hash)
    content_type_oid: str
    message_digest: bytes
    signing_time: datetime | None
    digest_algorithm_oid: str
    signature_algorithm_oid: str
    signature: bytes
    signer_issuer_der: bytes
    signer_serial: int
    certificates: list[bytes]


def _require(condition: bool) -> None:
    if not condition:
        raise PdfSignatureError("malformed")


def _children(node: asn1.Node, tag: int, count: int) -> list[asn1.Node]:
    children = asn1.expect(node, tag).children()
    _require(len(children) == count)
    return children


def _parse_attributes(node: asn1.Node) -> tuple[str, bytes, datetime | None]:
    attributes = asn1.expect(node, _CONTEXT_0).children()
    encoded = [attribute.raw for attribute in attributes]
    _require(encoded == sorted(encoded))

    known_oids = (OID_ATTR_CONTENT_TYPE, OID_ATTR_MESSAGE_DIGEST, OID_ATTR_SIGNING_TIME)
    values: dict[str, asn1.Node] = {}
    for attribute in attributes:
        attr_type, attr_values = _children(attribute, _SEQUENCE, 2)
        oid = asn1.read_oid(attr_type)
        children = asn1.expect(attr_values, _SET).children()
        _require(bool(children))
        if oid in known_oids:
            _require(oid not in values and len(children) == 1)
            values[oid] = children[0]

    _require(OID_ATTR_CONTENT_TYPE in values and OID_ATTR_MESSAGE_DIGEST in values)
    content_type = asn1.read_oid(values[OID_ATTR_CONTENT_TYPE])
    message_digest = asn1.read_octet_string(values[OID_ATTR_MESSAGE_DIGEST])
    _require(content_type == OID_DATA and len(message_digest) == SHA256_LEN)
    time_node = values.get(OID_ATTR_SIGNING_TIME)
    signing_time = asn1.read_time(time_node) if time_node is not None else None
    return content_type, message_digest, signing_time


def parse_content_info(der: bytes) -> ParsedCms:
    content_type, wrapped_data = _children(asn1.parse(der), _SEQUENCE, 2)
    _require(asn1.read_oid(content_type) == OID_SIGNED_DATA)
    signed_data, = _children(wrapped_data, _CONTEXT_0, 1)
    version, digest_algorithms, encapsulated, certificates, signers = _children(signed_data, _SEQUENCE, 5)
    _require(asn1.read_integer(version) == 1)
    digest_algorithm, = _children(digest_algorithms, _SET, 1)
    digest_oid, = _children(digest_algorithm, _SEQUENCE, 1)
    _require(asn1.read_oid(digest_oid) == OID_SHA256)
    encapsulated_type, = _children(encapsulated, _SEQUENCE, 1)
    _require(asn1.read_oid(encapsulated_type) == OID_DATA)
    certificate_nodes = asn1.expect(certificates, _CONTEXT_0).children()

    signer, = _children(signers, _SET, 1)
    signer_version, signer_id, signer_digest, attrs, rsa_algorithm, signature = _children(signer, _SEQUENCE, 6)
    _require(asn1.read_integer(signer_version) == 1)
    issuer, serial = _children(signer_id, _SEQUENCE, 2)
    signer_digest_oid, = _children(signer_digest, _SEQUENCE, 1)
    digest_algorithm_oid = asn1.read_oid(signer_digest_oid)
    _require(digest_algorithm_oid == OID_SHA256)

    rsa_fields = asn1.expect(rsa_algorithm, _SEQUENCE).children()
    _require(len(rsa_fields) in (1, 2))
    signature_algorithm_oid = asn1.read_oid(rsa_fields[0])
    _require(signature_algorithm_oid in (OID_RSA_ENCRYPTION, OID_SHA256_WITH_RSA))
    if len(rsa_fields) == 2:
        _require(rsa_fields[1].raw == b"\x05\x00")

    content_type_oid, message_digest, signing_time = _parse_attributes(attrs)
    return ParsedCms(
        signed_attrs_set=bytes([_SET]) + attrs.raw[1:],
        content_type_oid=content_type_oid,
        message_digest=message_digest,
        signing_time=signing_time,
        digest_algorithm_oid=digest_algorithm_oid,
        signature_algorithm_oid=signature_algorithm_oid,
        signature=asn1.read_octet_string(signature),
        signer_issuer_der=asn1.expect(issuer, _SEQUENCE).raw,
        signer_serial=asn1.read_integer(serial),
        certificates=[asn1.expect(cert, _SEQUENCE).raw for cert in certificate_nodes],
    )
