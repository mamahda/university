"""Placeholder tanda tangan, ByteRange, dan ekstraksi CMS di PDF (A2)."""
import io
import re
from collections.abc import Iterator
from dataclasses import dataclass
from datetime import datetime, timezone
from hashlib import sha256

from pypdf import PdfReader, PdfWriter
from pypdf._utils import read_non_whitespace, skip_over_comment
from pypdf.errors import PdfReadError
from pypdf.generic import (
    ArrayObject,
    ByteStringObject,
    DictionaryObject,
    IndirectObject,
    NameObject,
    NullObject,
    NumberObject,
    TextStringObject,
    read_object,
)

from . import der
from .constants import (
    BYTERANGE_PLACEHOLDER,
    SIG_CONTENTS_BYTES,
    SIG_FIELD_NAME,
    SIG_REASON,
    WIDGET_FLAGS,
)
from .errors import DerError, PdfSignatureError

_CONTENTS_PLACEHOLDER = b"/Contents <" + b"0" * (2 * SIG_CONTENTS_BYTES) + b">"
_HEX_SLOT = re.compile(rb"<[0-9a-fA-F]+>")
_PDF_READ_ERRORS = (PdfReadError, ValueError, KeyError, TypeError, IndexError, RecursionError)


def _fields_at(container: DictionaryObject, key: str) -> ArrayObject:
    if not isinstance(container, DictionaryObject):
        raise PdfReadError("Struktur field PDF tidak valid")
    entries = container[key] if key in container else None
    if entries is None or isinstance(entries, NullObject):
        return ArrayObject()
    if not isinstance(entries, ArrayObject):
        raise PdfReadError("Daftar field PDF tidak valid")
    return entries


def _signed_fields(reader: PdfReader) -> Iterator[tuple[str, object, tuple[str | int, ...]]]:
    root = reader.root_object
    form = root["/AcroForm"] if "/AcroForm" in root else None
    if form is None or isinstance(form, NullObject):
        return
    fields = [(field, None, ("/AcroForm", "/Fields", index))
              for index, field in enumerate(_fields_at(form, "/Fields"))]
    visited = set()
    while fields:
        reference, inherited_type, path = fields.pop()
        field = reference.get_object()
        if not isinstance(field, DictionaryObject):
            raise PdfReadError("Field PDF tidak valid")
        if id(field) in visited:
            continue
        visited.add(id(field))
        field_type = field["/FT"] if "/FT" in field else inherited_type
        if field_type == "/Sig" and "/V" in field:
            value = field["/V"]
            if value is not None and not isinstance(value, NullObject):
                name = str(field["/T"]) if "/T" in field else ""
                yield name, value, (*path, "/V")
        fields.extend((child, field_type, (*path, "/Kids", index))
                      for index, child in enumerate(_fields_at(field, "/Kids")))


def _next_token(stream: io.BytesIO) -> bytes:
    while token := read_non_whitespace(stream):
        stream.seek(-1, io.SEEK_CUR)
        if token != b"%":
            return token
        skip_over_comment(stream)
    raise PdfReadError("Token PDF tidak ditemukan")


def _contents_span(reader: PdfReader, path: tuple[str | int, ...]) -> tuple[int, int]:
    # Cari objek indirek terdekat agar token /Contents terikat ke field yang dipilih.
    raw = reader.trailer.raw_get("/Root")
    if not isinstance(raw, IndirectObject):
        raise PdfReadError("Referensi katalog PDF tidak valid")
    anchor, direct_path = raw, path
    for index, key in enumerate(path):
        if isinstance(raw, IndirectObject):
            anchor = raw
            direct_path = path[index:]
        node = raw.get_object()
        raw = node.raw_get(key) if isinstance(key, str) else node[key]
    if isinstance(raw, IndirectObject) or (
        anchor.generation == 0 and anchor.idnum in reader.xref_objStm
    ):
        raise PdfReadError("Slot tanda tangan harus memiliki token hex langsung")

    stream = reader.stream
    stream.seek(reader.xref[anchor.generation][anchor.idnum])
    if reader.read_object_header(stream) != (anchor.idnum, anchor.generation):
        raise PdfReadError("Offset objek tanda tangan tidak valid")
    for key in direct_path:
        token = _next_token(stream)
        if isinstance(key, int) and token == b"[":
            stream.read(1)
            for _ in range(key):
                _next_token(stream)
                read_object(stream, reader)
        elif isinstance(key, str) and stream.read(2) == b"<<":
            while _next_token(stream) == b"/":
                if read_object(stream, reader) == key:
                    break
                _next_token(stream)
                read_object(stream, reader)
            else:
                raise PdfReadError("Kunci field tanda tangan tidak ditemukan")
        else:
            raise PdfReadError("Lokasi field tanda tangan tidak valid")

    _next_token(stream)
    start = stream.tell()
    read_object(stream, reader)
    return start, stream.tell()


@dataclass(frozen=True)
class PreparedPdf:
    data: bytes                               # PDF lengkap dengan placeholder, ByteRange sudah di-patch
    byte_range: tuple[int, int, int, int]     # (0, a, b, len(data) - b)
    contents_offset: int                      # indeks '<' slot /Contents  (= a)
    original_length: int                      # panjang PDF asli (prefix yang dipertahankan)


def prepare_signature_placeholder(pdf_bytes: bytes, *, signer_name: str,
                                  signing_time: datetime) -> PreparedPdf:
    try:
        reader = PdfReader(io.BytesIO(pdf_bytes))
        if reader.is_encrypted:
            raise PdfSignatureError("pdf_encrypted")
        if next(_signed_fields(reader), None) is not None:
            raise PdfSignatureError("already_signed")
        writer = PdfWriter(reader, incremental=True)
        page = writer.pages[0]
    except _PDF_READ_ERRORS as exc:
        raise PdfSignatureError("pdf_invalid") from exc

    signature = DictionaryObject({
        NameObject("/Type"): NameObject("/Sig"),
        NameObject("/Filter"): NameObject("/Adobe.PPKLite"),
        NameObject("/SubFilter"): NameObject("/adbe.pkcs7.detached"),
        NameObject("/ByteRange"): ArrayObject(NumberObject(n) for n in (0, 1111111111, 2222222222, 3333333333)),
        NameObject("/Contents"): ByteStringObject(bytes(SIG_CONTENTS_BYTES)),
        NameObject("/M"): TextStringObject(signing_time.astimezone(timezone.utc).strftime("D:%Y%m%d%H%M%SZ")),
        NameObject("/Name"): TextStringObject(signer_name),
        NameObject("/Reason"): TextStringObject(SIG_REASON),
    })
    widget = DictionaryObject({
        NameObject("/FT"): NameObject("/Sig"),
        NameObject("/Type"): NameObject("/Annot"),
        NameObject("/Subtype"): NameObject("/Widget"),
        NameObject("/T"): TextStringObject(SIG_FIELD_NAME),
        NameObject("/V"): writer._add_object(signature),
        NameObject("/F"): NumberObject(WIDGET_FLAGS),
        NameObject("/Rect"): ArrayObject(NumberObject(0) for _ in range(4)),
        NameObject("/P"): page.indirect_reference,
    })
    widget_ref = writer._add_object(widget)

    try:
        if "/Annots" not in page or isinstance(page["/Annots"], NullObject):
            page[NameObject("/Annots")] = ArrayObject()
        page["/Annots"].append(widget_ref)

        root = writer.root_object
        if "/AcroForm" not in root or isinstance(root["/AcroForm"], NullObject):
            root[NameObject("/AcroForm")] = DictionaryObject()
        form = root["/AcroForm"]
        if "/Fields" not in form or isinstance(form["/Fields"], NullObject):
            form[NameObject("/Fields")] = ArrayObject()
        form["/Fields"].append(widget_ref)
        form[NameObject("/SigFlags")] = NumberObject(3)

        output = io.BytesIO()
        writer.write(output)
    except _PDF_READ_ERRORS as exc:
        raise PdfSignatureError("pdf_invalid") from exc

    data = output.getvalue()
    original_length = len(pdf_bytes)
    if (
        not data.startswith(pdf_bytes)
        or data.count(BYTERANGE_PLACEHOLDER, original_length) != 1
        or data.count(_CONTENTS_PLACEHOLDER, original_length) != 1
    ):
        raise PdfSignatureError("pdf_rewrite_failed")

    contents_key = data.index(_CONTENTS_PLACEHOLDER, original_length)
    a = contents_key + len(b"/Contents ")
    b = contents_key + len(_CONTENTS_PLACEHOLDER)
    c = len(data) - b
    range_start = data.index(BYTERANGE_PLACEHOLDER, original_length)
    range_end = range_start + len(BYTERANGE_PLACEHOLDER)
    replacement = f"[ 0 {a} {b} {c}".encode("ascii")
    if len(replacement) > len(BYTERANGE_PLACEHOLDER) - 2:
        raise PdfSignatureError("pdf_rewrite_failed")
    replacement = replacement.ljust(len(BYTERANGE_PLACEHOLDER) - 2) + b" ]"
    # Panjang tetap menjaga offset objek pada xref dan posisi slot /Contents.
    return PreparedPdf(data[:range_start] + replacement + data[range_end:], (0, a, b, c), a, original_length)


def byte_range_digest(data: bytes, byte_range: tuple[int, int, int, int]) -> bytes:
    _, a, b, c = byte_range
    view = memoryview(data)
    digest = sha256(view[:a])
    digest.update(view[b:b + c])
    return digest.digest()


def embed_cms(prepared: PreparedPdf, cms_der: bytes) -> bytes:
    if len(cms_der) > SIG_CONTENTS_BYTES:
        raise PdfSignatureError("signature_too_large")
    start = prepared.contents_offset + 1
    end = start + 2 * SIG_CONTENTS_BYTES
    hex_cms = cms_der.hex().encode("ascii").ljust(end - start, b"0")
    return prepared.data[:start] + hex_cms + prepared.data[end:]


@dataclass(frozen=True)
class ExtractedSignature:
    field_name: str
    sub_filter: str
    byte_range: tuple[int, int, int, int]
    cms_der: bytes                            # sudah dipotong sesuai panjang TLV DER (der.parse_prefix)


def extract_signatures(pdf_bytes: bytes) -> list[ExtractedSignature]:
    try:
        reader = PdfReader(io.BytesIO(pdf_bytes))
        if reader.is_encrypted:
            raise PdfSignatureError("malformed")
        signatures = []
        for name, signature, path in _signed_fields(reader):
            if not isinstance(signature, DictionaryObject):
                raise PdfSignatureError("malformed")
            byte_range = signature["/ByteRange"]
            if not isinstance(byte_range, ArrayObject) or len(byte_range) != 4 or not all(
                isinstance(value, NumberObject) for value in byte_range
            ):
                raise PdfSignatureError("malformed")
            start, a, b, c = map(int, byte_range)
            if start != 0 or not 0 < a < b <= len(pdf_bytes) or not 0 <= c <= len(pdf_bytes) - b:
                raise PdfSignatureError("malformed")

            if _contents_span(reader, (*path, "/Contents")) != (a, b):
                raise PdfSignatureError("malformed")
            slot = pdf_bytes[a:b]
            if len(slot) % 2 or not _HEX_SLOT.fullmatch(slot):
                raise PdfSignatureError("malformed")
            raw_contents = bytes.fromhex(slot[1:-1].decode("ascii"))
            cms = der.parse_prefix(raw_contents).raw
            if any(raw_contents[len(cms):]):
                raise PdfSignatureError("malformed")
            sub_filter = signature["/SubFilter"]
            if not isinstance(sub_filter, NameObject):
                raise PdfSignatureError("malformed")
            signatures.append(ExtractedSignature(name, str(sub_filter), (start, a, b, c), cms))
        return signatures
    except (*_PDF_READ_ERRORS, DerError) as exc:
        raise PdfSignatureError("malformed") from exc
