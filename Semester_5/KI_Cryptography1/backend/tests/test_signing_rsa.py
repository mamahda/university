import json
from base64 import urlsafe_b64decode
from hashlib import sha256
from pathlib import Path
from secrets import token_bytes

import pytest
from Crypto.Hash import SHA256
from Crypto.PublicKey import RSA
from Crypto.Signature import pkcs1_15

from app.signing import der, rsa_pkcs1 as rsa
from app.signing.constants import OID_RSA_ENCRYPTION, OID_SHA256, SHA256_DIGESTINFO_PREFIX
from app.signing.errors import DerError


VECTORS = json.loads((Path(__file__).parent / "fixtures" / "rsa_pkcs1_vectors.json").read_text())


def _decode_number(text: str) -> int:
    padded = text + "=" * (-len(text) % 4)
    return int.from_bytes(urlsafe_b64decode(padded), "big")


PUBLIC_KEY = rsa.RsaPublicKey(_decode_number(VECTORS["n_b64url"]), _decode_number(VECTORS["e_b64url"]))
PRIVATE_EXPONENT = _decode_number(VECTORS["d_b64url"])


@pytest.mark.parametrize("case", VECTORS["cases"], ids=["empty", "abc", "1000 bytes"])
def test_shared_rsa_vectors(case: dict[str, str]) -> None:
    message = bytes.fromhex(case["message_hex"])
    digest = bytes.fromhex(case["digest_hex"])
    signature = bytes.fromhex(case["signature_hex"])
    assert sha256(message).digest() == digest
    assert rsa.sign_digest(digest, PUBLIC_KEY.n, PRIVATE_EXPONENT) == signature
    assert rsa.sign_message(message, PUBLIC_KEY.n, PRIVATE_EXPONENT) == signature
    assert rsa.verify_digest(signature, digest, PUBLIC_KEY)
    assert rsa.verify_message(signature, message, PUBLIC_KEY)


def test_matches_pycryptodome_for_random_messages() -> None:
    key = RSA.construct((PUBLIC_KEY.n, PUBLIC_KEY.e, PRIVATE_EXPONENT))
    oracle = pkcs1_15.new(key)
    for size in range(1, 21):
        message = token_bytes(size * 32)
        expected = oracle.sign(SHA256.new(message))
        assert rsa.sign_message(message, key.n, key.d) == expected
        assert rsa.verify_message(expected, message, PUBLIC_KEY)


def test_padding_requires_a_sha256_digest_and_at_least_eight_ff_bytes() -> None:
    digest = sha256(b"abc").digest()
    info = SHA256_DIGESTINFO_PREFIX + digest
    minimum_size = len(info) + 11
    assert rsa.emsa_pkcs1_v15_encode(digest, minimum_size) == b"\x00\x01" + b"\xff" * 8 + b"\x00" + info
    with pytest.raises(ValueError):
        rsa.emsa_pkcs1_v15_encode(digest[:-1], PUBLIC_KEY.size_bytes)
    with pytest.raises(ValueError):
        rsa.emsa_pkcs1_v15_encode(digest, minimum_size - 1)


def test_verifier_rejects_invalid_signatures() -> None:
    digest = sha256(b"abc").digest()
    signature = rsa.sign_digest(digest, PUBLIC_KEY.n, PRIVATE_EXPONENT)
    flipped = signature[:-1] + bytes([signature[-1] ^ 1])
    modulus = PUBLIC_KEY.n.to_bytes(PUBLIC_KEY.size_bytes, "big")
    assert not rsa.verify_digest(flipped, digest, PUBLIC_KEY)
    assert not rsa.verify_digest(signature[:-1], digest, PUBLIC_KEY)
    assert not rsa.verify_digest(modulus, digest, PUBLIC_KEY)
    assert not rsa.verify_digest(signature, digest[:-1], PUBLIC_KEY)
    assert not rsa.verify_message(signature, b"modified", PUBLIC_KEY)


def test_verifier_rejects_noncanonical_recovered_encoding(monkeypatch: pytest.MonkeyPatch) -> None:
    digest = sha256(b"abc").digest()
    size = PUBLIC_KEY.size_bytes
    signature = rsa.sign_digest(digest, PUBLIC_KEY.n, PRIVATE_EXPONENT)
    encoded = rsa.emsa_pkcs1_v15_encode(digest, size)
    malformed = encoded[:2] + encoded[3:] + b"\x01"
    monkeypatch.setattr(rsa, "pow", lambda *_: int.from_bytes(malformed, "big"), raising=False)
    assert not rsa.verify_digest(signature, digest, PUBLIC_KEY)


def test_spki_matches_pycryptodome_and_validates_participant_key() -> None:
    expected = RSA.construct((PUBLIC_KEY.n, PUBLIC_KEY.e)).export_key(format="DER")
    assert PUBLIC_KEY.size_bytes == 256
    assert rsa.encode_spki(PUBLIC_KEY) == expected
    parsed = rsa.parse_spki(expected)
    assert parsed == PUBLIC_KEY
    rsa.require_user_key(parsed)
    with pytest.raises(ValueError):
        rsa.require_user_key(rsa.RsaPublicKey(parsed.n, 3))
    with pytest.raises(ValueError):
        rsa.require_user_key(rsa.RsaPublicKey(parsed.n >> 1, parsed.e))


def test_parse_spki_rejects_wrong_oid_parameters_and_trailing_data() -> None:
    encoded = rsa.encode_spki(PUBLIC_KEY)
    _, public_key = der.parse(encoded).children()
    wrong_algorithm = der.sequence(der.oid(OID_SHA256), der.null())
    wrong_parameter = der.sequence(der.oid(OID_RSA_ENCRYPTION), der.integer(0))
    for invalid in (
        der.sequence(wrong_algorithm, public_key.raw),
        der.sequence(wrong_parameter, public_key.raw),
        encoded + b"\x00",
    ):
        with pytest.raises(DerError):
            rsa.parse_spki(invalid)
