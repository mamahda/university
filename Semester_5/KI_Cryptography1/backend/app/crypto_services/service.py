"""Fasad kripto: satu objek yang dipegang aplikasi.

CryptoService tidak tahu soal SQLite, FastAPI, ataupun .env. Ia hanya menerima
ROOT_KEY dan daftar cipher yang aktif.
"""

from collections.abc import Sequence

from . import envelope
from .envelope import SealedCiphertext
from .errors import KeyConfigError
from .keyring import Keyring
from .registry import CIPHER_NAMES, get_suite
from .timing import Timings


class CryptoService:
    def __init__(
        self,
        root_key: str,
        *,
        key_version: int = 1,
        ciphers: Sequence[str] = CIPHER_NAMES,
    ) -> None:
        self._keyring = Keyring(root_key, key_version)
        self.ciphers: tuple[str, ...] = tuple(dict.fromkeys(ciphers))
        if not self.ciphers:
            raise KeyConfigError("Minimal satu cipher harus aktif")
        for name in self.ciphers:
            get_suite(name)  # UnknownCipherError kalau salah ketik
        self.key_version = key_version

    def seal(
        self,
        plaintext: bytes,
        *,
        cipher: str,
        context: str,
        timings: Timings | None = None,
    ) -> SealedCiphertext:
        """Enkripsi `plaintext` dengan `cipher`. `context` = id item."""
        return envelope.seal(
            get_suite(cipher),
            plaintext,
            kek=self._keyring.kek(self.key_version),
            key_version=self.key_version,
            context=context,
            timings=timings,
        )

    def open(
        self, sealed: SealedCiphertext, *, context: str, timings: Timings | None = None
    ) -> bytes:
        """Dekripsi; IntegrityError kalau HMAC/tag tidak cocok."""
        return envelope.open_sealed(
            get_suite(sealed.cipher),
            sealed,
            kek=self._keyring.kek(sealed.key_version),
            context=context,
            timings=timings,
        )

    def email_index(self, email: str) -> bytes:
        """Blind index email (sudah dinormalisasi: strip + lowercase)."""
        return self._keyring.blind_index(email.strip().lower())

    def wrap_secret(self, secret: bytes, *, context: str) -> tuple[bytes, bytes, bytes, int]:
        """Kembalikan nonce, rahasia terbungkus, tag, dan versi KEK."""
        version = self.key_version
        nonce, wrapped, tag = envelope.wrap_keys(
            self._keyring.kek(version), secret, envelope.build_aad(context, "secret", version)
        )
        return nonce, wrapped, tag, version

    def unwrap_secret(
        self,
        wrap_nonce: bytes,
        wrapped: bytes,
        wrap_tag: bytes,
        *,
        context: str,
        key_version: int,
    ) -> bytes:
        return envelope.unwrap_keys(
            self._keyring.kek(key_version),
            wrap_nonce,
            wrapped,
            wrap_tag,
            envelope.build_aad(context, "secret", key_version),
        )

    def unwrap_aes_keys_for_sharing(self, sealed: SealedCiphertext, *, context: str) -> bytes:
        """Internal key transport: unwrap AES/HMAC keys without decrypting data."""
        if sealed.cipher != "aes":
            raise KeyConfigError("Hanya kunci AES yang dapat dibagikan")
        return envelope.unwrap_keys(
            self._keyring.kek(sealed.key_version),
            sealed.wrap_nonce,
            sealed.wrapped_keys,
            sealed.wrap_tag,
            envelope.build_aad(context, "aes", sealed.key_version),
        )
