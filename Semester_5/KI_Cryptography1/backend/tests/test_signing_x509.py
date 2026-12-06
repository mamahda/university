from dataclasses import replace
from datetime import datetime, timedelta, timezone
from hashlib import sha1

import pytest
from Crypto.PublicKey import RSA

from app.crypto_services import CryptoService, IntegrityError, KeyConfigError
from app.signing import der, x509
from app.signing.constants import (
    CA_COMMON_NAME,
    CA_ORGANIZATION,
    CA_VALIDITY,
    CA_WRAP_CONTEXT,
    CLOCK_SKEW,
    OID_EXT_AUTHORITY_KEY_ID,
    OID_EXT_BASIC_CONSTRAINTS,
    OID_EXT_KEY_USAGE,
    OID_EXT_SUBJECT_KEY_ID,
    USER_ORGANIZATION,
    USER_VALIDITY,
)
from app.signing.errors import CertificateError, DerError

NOW = datetime(2026, 12, 1, 12, 0, tzinfo=timezone.utc)
USER_ID = "d08bfead-d8c6-4211-957e-05c70d88a873"


@pytest.fixture(scope="module")
def ca_keypair() -> tuple[x509.Certificate, bytes]:
    cert_der, private_key = x509.generate_ca(NOW)
    return x509.parse_certificate(cert_der), private_key


@pytest.fixture(scope="module")
def user_spki() -> bytes:
    return RSA.generate(2048).public_key().export_key(format="DER")


def _issue_user(ca_keypair: tuple[x509.Certificate, bytes], spki: bytes) -> x509.Certificate:
    ca, private_key = ca_keypair
    n, d = x509.load_private_numbers(private_key)
    encoded = x509.issue_certificate(
        subject_name_der=x509.build_name(
            common_name="Ana Putri", organization=USER_ORGANIZATION, user_id=USER_ID,
        ),
        subject_spki_der=spki,
        is_ca=False,
        issuer_name_der=ca.subject_der,
        issuer_spki_der=ca.spki_der,
        issuer_n=n,
        issuer_d=d,
        now=NOW,
        validity=USER_VALIDITY,
    )
    return x509.parse_certificate(encoded)


@pytest.fixture(scope="module")
def participant(ca_keypair: tuple[x509.Certificate, bytes], user_spki: bytes) -> x509.Certificate:
    return _issue_user(ca_keypair, user_spki)


def test_self_signed_root_and_pkcs8_private_key(ca_keypair: tuple[x509.Certificate, bytes]) -> None:
    ca, pkcs8 = ca_keypair
    assert ca.subject == {"C": "ID", "O": CA_ORGANIZATION, "CN": CA_COMMON_NAME}
    assert ca.issuer_der == ca.subject_der
    assert ca.is_ca and ca.key_usage == b"\x06"
    assert ca.public_key.n.bit_length() == 3072 and ca.public_key.e == 65537
    assert ca.not_before == NOW - CLOCK_SKEW
    assert ca.not_after == NOW + CA_VALIDITY
    assert 0 < ca.serial < (1 << 127)
    assert int(ca.serial_hex, 16) == ca.serial
    assert [node.tag for node in der.parse(pkcs8).children()] == [0x02, 0x30, 0x04]
    assert x509.load_private_numbers(pkcs8)[0] == ca.public_key.n
    with pytest.raises(ValueError):
        x509.load_private_numbers(ca.spki_der)
    x509.verify_certificate(ca, ca, NOW)


def test_participant_certificate_and_extension_layout(
    ca_keypair: tuple[x509.Certificate, bytes], participant: x509.Certificate, user_spki: bytes,
) -> None:
    ca, _ = ca_keypair
    assert participant.subject == {
        "C": "ID", "O": USER_ORGANIZATION, "CN": "Ana Putri", "serialNumber": USER_ID,
    }
    assert participant.spki_der == user_spki
    assert not participant.is_ca and participant.key_usage == b"\xc0"
    assert participant.not_before == NOW - CLOCK_SKEW
    assert participant.not_after == NOW + USER_VALIDITY
    x509.verify_certificate(participant, ca, participant.not_before)
    x509.verify_certificate(participant, ca, participant.not_after)

    tbs = der.parse(participant.tbs_der).children()
    extensions, = tbs[-1].children()
    constraints, usage, ski, aki = (node.children() for node in extensions.children())
    assert [der.read_oid(fields[0]) for fields in (constraints, usage, ski, aki)] == [
        OID_EXT_BASIC_CONSTRAINTS, OID_EXT_KEY_USAGE, OID_EXT_SUBJECT_KEY_ID, OID_EXT_AUTHORITY_KEY_ID,
    ]
    assert [len(fields) for fields in (constraints, usage, ski, aki)] == [3, 3, 2, 2]
    assert der.read_boolean(constraints[1]) and der.read_boolean(usage[1])
    assert der.read_octet_string(constraints[-1]) == der.sequence()
    assert der.read_octet_string(usage[-1]) == b"\x03\x02\x06\xc0"
    for spki, identifier in ((user_spki, ski), (ca.spki_der, aki)):
        _, key = der.parse(spki).children()
        expected = sha1(der.read_bit_string(key)[1]).digest()
        value = der.parse(der.read_octet_string(identifier[-1]))
        if identifier == ski:
            assert der.read_octet_string(value) == expected
        else:
            key_id, = value.children()
            assert der.expect(key_id, 0x80).content == expected


def test_modified_tbs_is_rejected(
    ca_keypair: tuple[x509.Certificate, bytes], participant: x509.Certificate,
) -> None:
    modified = x509.parse_certificate(participant.der.replace(b"Ana Putri", b"Ina Putri", 1))
    assert modified.subject["CN"] == "Ina Putri"
    with pytest.raises(CertificateError, match="bad_signature"):
        x509.verify_certificate(modified, ca_keypair[0], NOW)


def test_certificate_rejects_a_different_root(
    participant: x509.Certificate, monkeypatch: pytest.MonkeyPatch,
) -> None:
    monkeypatch.setattr(x509, "CA_COMMON_NAME", "Other Root CA")
    other_root, _ = x509.generate_ca(NOW)
    with pytest.raises(CertificateError, match="issuer_mismatch"):
        x509.verify_certificate(participant, x509.parse_certificate(other_root), NOW)


def test_issuer_needs_ca_constraints_and_key_cert_sign(
    ca_keypair: tuple[x509.Certificate, bytes], participant: x509.Certificate,
) -> None:
    ca, _ = ca_keypair
    for issuer in (replace(ca, is_ca=False), replace(ca, key_usage=b"\x02")):
        with pytest.raises(CertificateError, match="issuer_not_ca"):
            x509.verify_certificate(participant, issuer, NOW)


@pytest.mark.parametrize(("offset", "code"), [(-1, "not_yet_valid"), (1, "expired")])
def test_verification_rejects_times_outside_validity(
    ca_keypair: tuple[x509.Certificate, bytes], participant: x509.Certificate, offset: int, code: str,
) -> None:
    boundary = participant.not_before if offset < 0 else participant.not_after
    with pytest.raises(CertificateError, match=code):
        x509.verify_certificate(participant, ca_keypair[0], boundary + timedelta(seconds=offset))


def test_participant_needs_digital_signature_usage(
    ca_keypair: tuple[x509.Certificate, bytes], user_spki: bytes, monkeypatch: pytest.MonkeyPatch,
) -> None:
    monkeypatch.setattr(x509, "KEY_USAGE_USER", der.bit_string(b"\x40", 6))
    participant = _issue_user(ca_keypair, user_spki)
    with pytest.raises(CertificateError, match="bad_key_usage"):
        x509.verify_certificate(participant, ca_keypair[0], NOW)


def test_parser_rejects_inconsistent_signature_algorithm(participant: x509.Certificate) -> None:
    tbs, _, signature = der.parse(participant.der).children()
    other_algorithm = der.sequence(der.oid("1.2.840.113549.1.1.5"), der.null())
    with pytest.raises(DerError):
        x509.parse_certificate(der.sequence(tbs.raw, other_algorithm, signature.raw))


def test_wrap_secret_binds_ca_private_key_to_context_and_key_version(
    ca_keypair: tuple[x509.Certificate, bytes],
) -> None:
    root_key = "synthetic-wrap-test-root-key-for-ca"
    service = CryptoService(root_key, key_version=2)
    ca, pkcs8 = ca_keypair
    nonce, wrapped, tag, version = service.wrap_secret(pkcs8, context=CA_WRAP_CONTEXT)
    assert version == 2 and wrapped != pkcs8
    assert (len(nonce), len(tag)) == (12, 16)
    recovered = service.unwrap_secret(nonce, wrapped, tag, context=CA_WRAP_CONTEXT, key_version=version)
    assert recovered == pkcs8
    assert x509.load_private_numbers(recovered)[0] == ca.public_key.n
    with pytest.raises(IntegrityError):
        service.unwrap_secret(nonce, wrapped, tag, context="other", key_version=version)
    with pytest.raises(IntegrityError):
        changed_tag = bytes([tag[0] ^ 1]) + tag[1:]
        service.unwrap_secret(nonce, wrapped, changed_tag, context=CA_WRAP_CONTEXT, key_version=version)
    with pytest.raises(KeyConfigError):
        service.unwrap_secret(nonce, wrapped, tag, context=CA_WRAP_CONTEXT, key_version=1)
