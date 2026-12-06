class SigningError(Exception):
    """Induk semua error modul signing. `code` = kode stabil untuk API/test."""
    code = "signing_error"

class DerError(SigningError):
    code = "der_error"

class CertificateError(SigningError):
    def __init__(self, code: str, message: str = "") -> None:
        super().__init__(message or code)
        self.code = code          # lihat daftar di 3.5

class PdfSignatureError(SigningError):
    def __init__(self, code: str, message: str = "") -> None:
        super().__init__(message or code)
        self.code = code          # lihat daftar di 3.7
