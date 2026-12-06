"""RSASSA-PKCS1-v1_5 dengan SHA-256 untuk tanda tangan digital."""

import hmac
from dataclasses import dataclass
from hashlib import sha256

from . import der
from .constants import (
    OID_RSA_ENCRYPTION,
    RSA_PUBLIC_EXPONENT,
    RSA_USER_BITS,
    SHA256_DIGESTINFO_PREFIX,
    SHA256_LEN,
)
from .errors import DerError


@dataclass(frozen=True)
class RsaPublicKey:
    n: int
    e: int

    @property
    def size_bytes(self) -> int:
        return (self.n.bit_length() + 7) // 8


def emsa_pkcs1_v15_encode(digest: bytes, k: int) -> bytes:
    if len(digest) != SHA256_LEN:
        raise ValueError("Digest SHA-256 harus berukuran 32 byte")
    digest_info = SHA256_DIGESTINFO_PREFIX + digest
    padding_length = k - len(digest_info) - 3
    if padding_length < 8:
        raise ValueError("Modulus RSA terlalu kecil untuk DigestInfo")
    return b"\x00\x01" + b"\xff" * padding_length + b"\x00" + digest_info


def sign_digest(digest: bytes, n: int, d: int) -> bytes:
    if n <= 0 or d <= 0:
        raise ValueError("Komponen kunci privat RSA tidak valid")
    size = (n.bit_length() + 7) // 8
    message = int.from_bytes(emsa_pkcs1_v15_encode(digest, size), "big")
    return pow(message, d, n).to_bytes(size, "big")


def verify_digest(signature: bytes, digest: bytes, key: RsaPublicKey) -> bool:
    size = key.size_bytes
    if len(signature) != size or key.n <= 0 or key.e <= 1:
        return False
    signature_number = int.from_bytes(signature, "big")
    if signature_number >= key.n:
        return False
    try:
        expected = emsa_pkcs1_v15_encode(digest, size)
    except ValueError:
        return False
    encoded = pow(signature_number, key.e, key.n).to_bytes(size, "big")
    return hmac.compare_digest(encoded, expected)


def sign_message(message: bytes, n: int, d: int) -> bytes:
    return sign_digest(sha256(message).digest(), n, d)


def verify_message(signature: bytes, message: bytes, key: RsaPublicKey) -> bool:
    return verify_digest(signature, sha256(message).digest(), key)


def encode_spki(key: RsaPublicKey) -> bytes:
    algorithm = der.sequence(der.oid(OID_RSA_ENCRYPTION), der.null())
    public_key = der.sequence(der.integer(key.n), der.integer(key.e))
    return der.sequence(algorithm, der.bit_string(public_key))


def parse_spki(spki_der: bytes) -> RsaPublicKey:
    fields = der.expect(der.parse(spki_der), 0x30).children()
    if len(fields) != 2:
        raise DerError("Struktur SPKI tidak valid")
    algorithm, public_key = fields
    algorithm_fields = der.expect(algorithm, 0x30).children()
    if len(algorithm_fields) != 2 or der.read_oid(algorithm_fields[0]) != OID_RSA_ENCRYPTION:
        raise DerError("Algoritma SPKI harus rsaEncryption")
    if der.expect(algorithm_fields[1], 0x05).content:
        raise DerError("Parameter rsaEncryption harus NULL")

    unused_bits, key_der = der.read_bit_string(public_key)
    if unused_bits:
        raise DerError("BIT STRING SPKI harus berisi byte utuh")
    key_fields = der.expect(der.parse(key_der), 0x30).children()
    if len(key_fields) != 2:
        raise DerError("Struktur kunci publik RSA tidak valid")
    n, e = map(der.read_integer, key_fields)
    if n <= 0 or e <= 1:
        raise DerError("Komponen kunci publik RSA tidak valid")
    return RsaPublicKey(n, e)


def require_user_key(key: RsaPublicKey) -> None:
    if key.n <= 0 or key.n.bit_length() != RSA_USER_BITS or key.e != RSA_PUBLIC_EXPONENT:
        raise ValueError("Kunci peserta harus RSA-2048 dengan eksponen publik 65537")
