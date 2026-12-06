"""Test CMS SignedData detached (A2, kontrak 3.6)."""
from datetime import datetime, timezone
from hashlib import sha256

import pytest

from app.signing import der
from app.signing.cms import build_content_info, build_signed_attrs, parse_content_info
from app.signing.constants import (
    OID_ATTR_CONTENT_TYPE,
    OID_ATTR_MESSAGE_DIGEST,
    OID_ATTR_SIGNING_TIME,
    OID_DATA,
    OID_RSA_ENCRYPTION,
    OID_SHA256,
    OID_SIGNED_DATA,
)
from app.signing.errors import PdfSignatureError
from app.signing.rsa_pkcs1 import sign_digest
from app.signing.x509 import parse_certificate
from signing_helpers import make_test_pki

NOW = datetime.now(timezone.utc).replace(microsecond=0)
DIGEST = sha256(b"isi pdf").digest()
MESSAGE_DIGEST_PATTERN = bytes.fromhex("06092A864886F70D01090431220420")


@pytest.fixture(scope="module")
def pki():
    return make_test_pki(NOW)


def build(pki, signed_attrs: bytes) -> bytes:
    signature = sign_digest(sha256(signed_attrs).digest(), pki.n, pki.d)
    return build_content_info(
        signed_attrs_set=signed_attrs,
        signature=signature,
        signer_cert_der=pki.user_der,
        ca_cert_der=pki.ca_der,
    )


def attrs_with(content_type: str = OID_DATA, digest: bytes = DIGEST) -> bytes:
    """signedAttrs buatan tangan, untuk menguji penolakan nilai yang dilarang kontrak."""
    return der.set_of(
        der.sequence(der.oid(OID_ATTR_CONTENT_TYPE), der.set_of(der.oid(content_type))),
        der.sequence(der.oid(OID_ATTR_SIGNING_TIME), der.set_of(der.utc_time(NOW))),
        der.sequence(der.oid(OID_ATTR_MESSAGE_DIGEST), der.set_of(der.octet_string(digest))),
    )


def replace_last(data: bytes, old: bytes, new: bytes) -> bytes:
    index = data.rindex(old)
    return data[:index] + new + data[index + len(old):]


def test_signed_attrs_order_and_message_digest_pattern():
    attrs = build_signed_attrs(DIGEST, NOW)
    node = der.parse(attrs)
    assert node.tag == 0x31
    oids = [der.read_oid(attribute.children()[0]) for attribute in node.children()]
    assert oids == [OID_ATTR_CONTENT_TYPE, OID_ATTR_SIGNING_TIME, OID_ATTR_MESSAGE_DIGEST]
    assert MESSAGE_DIGEST_PATTERN + DIGEST in attrs  # pola yang dicek WYSIWYS di browser
    with pytest.raises(ValueError):
        build_signed_attrs(DIGEST[:31], NOW)


def test_content_info_round_trip(pki):
    attrs = build_signed_attrs(DIGEST, NOW)
    cms = build(pki, attrs)
    parsed = parse_content_info(cms)
    signer = parse_certificate(pki.user_der)

    assert parsed.signed_attrs_set == attrs
    assert parsed.content_type_oid == OID_DATA
    assert parsed.message_digest == DIGEST
    assert parsed.signing_time == NOW
    assert parsed.digest_algorithm_oid == OID_SHA256
    assert parsed.signature_algorithm_oid == OID_RSA_ENCRYPTION
    assert parsed.signature == sign_digest(sha256(attrs).digest(), pki.n, pki.d)
    assert (parsed.signer_issuer_der, parsed.signer_serial) == (signer.issuer_der, signer.serial)
    assert parsed.certificates == [pki.user_der, pki.ca_der]  # user dulu, lalu CA


def test_signed_attrs_are_tagged_a0_inside_cms_and_31_after_parse(pki):
    attrs = build_signed_attrs(DIGEST, NOW)
    cms = build(pki, attrs)
    assert b"\xa0" + attrs[1:] in cms
    assert attrs not in cms
    assert parse_content_info(cms).signed_attrs_set[0] == 0x31


def test_parse_rejects_contract_violations(pki):
    cms = build(pki, build_signed_attrs(DIGEST, NOW))
    sha512 = "2.16.840.1.101.3.4.2.3"
    sha1_with_rsa = "1.2.840.113549.1.1.5"
    broken = {
        "bukan signedData": cms.replace(der.oid(OID_SIGNED_DATA), der.oid(OID_DATA), 1),
        "version 2": cms.replace(der.integer(1), der.integer(2), 1),
        "digest bukan SHA-256": cms.replace(der.oid(OID_SHA256), der.oid(sha512), 1),
        "signatureAlgorithm lain": replace_last(cms, der.oid(OID_RSA_ENCRYPTION), der.oid(sha1_with_rsa)),
        "contentType bukan data": build(pki, attrs_with(content_type=OID_SIGNED_DATA)),
        "messageDigest 31 byte": build(pki, attrs_with(digest=DIGEST[:31])),
    }
    for reason, data in broken.items():
        with pytest.raises(PdfSignatureError) as error:
            parse_content_info(data)
        assert error.value.code == "malformed", reason


def test_parse_rejects_more_than_one_signer(pki):
    cms = build(pki, build_signed_attrs(DIGEST, NOW))
    content_type, wrapper = der.parse(cms).children()
    version, digests, encapsulated, certificates, signers = wrapper.children()[0].children()
    signer = signers.children()[0].raw
    two_signers = der.sequence(
        content_type.raw,
        der.explicit(0, der.sequence(
            version.raw, digests.raw, encapsulated.raw, certificates.raw, der.set_of(signer, signer)
        )),
    )
    with pytest.raises(PdfSignatureError):
        parse_content_info(two_signers)
