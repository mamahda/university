import io
import re
from datetime import datetime, timezone
from hashlib import sha256

import pytest
from pypdf import PdfReader, PdfWriter
from pypdf.generic import (
    ArrayObject, ByteStringObject, DictionaryObject, NameObject,
    NullObject, NumberObject, TextStringObject,
)

from app.signing import der
from app.signing.constants import BYTERANGE_PLACEHOLDER, SIG_CONTENTS_BYTES
from app.signing.errors import DerError, PdfSignatureError
from app.signing.pdf import (
    byte_range_digest,
    embed_cms,
    extract_signatures,
    prepare_signature_placeholder,
)
from signing_helpers import make_pdf


def prepare(pdf_bytes):
    return prepare_signature_placeholder(
        pdf_bytes, signer_name="Ketua Tim", signing_time=datetime(2026, 12, 1, tzinfo=timezone.utc)
    )


def test_prepare_preserves_original_and_reserves_one_contents_slot():
    original = make_pdf(pages=2, text="Proposal")
    prepared = prepare(original)
    start, a, b, c = prepared.byte_range

    assert prepared.data[:prepared.original_length] == original
    assert start == 0
    assert a == prepared.contents_offset >= len(original)
    assert b + c == len(prepared.data)
    slot = b"<" + b"0" * (2 * SIG_CONTENTS_BYTES) + b">"
    assert prepared.data[a:b] == slot
    assert prepared.data[len(original):].count(b"/Contents " + slot) == 1
    assert BYTERANGE_PLACEHOLDER not in prepared.data[len(original):]

    reader = PdfReader(io.BytesIO(prepared.data))
    field = reader.get_fields()["ProposalSignature"]
    assert tuple(field["/V"]["/ByteRange"]) == prepared.byte_range
    assert field["/V"]["/SubFilter"] == "/adbe.pkcs7.detached"
    assert reader.pages[0].extract_text() == "Proposal"


def test_prepare_preserves_existing_acroform_fields():
    writer = PdfWriter()
    writer.add_blank_page(595, 842)
    field = DictionaryObject({NameObject("/FT"): NameObject("/Tx"),
                              NameObject("/T"): NameObject("/ExistingField")})
    writer.root_object[NameObject("/AcroForm")] = DictionaryObject({
        NameObject("/Fields"): ArrayObject([writer._add_object(field)]),
    })
    buffer = io.BytesIO()
    writer.write(buffer)

    reader = PdfReader(io.BytesIO(prepare(buffer.getvalue()).data))
    assert len(reader.root_object["/AcroForm"]["/Fields"]) == 2
    assert reader.root_object["/AcroForm"]["/SigFlags"] == 3


def test_prepare_accepts_acroform_with_null_fields():
    writer = PdfWriter()
    writer.add_blank_page(595, 842)
    writer.root_object[NameObject("/AcroForm")] = DictionaryObject({
        NameObject("/Fields"): NullObject(),
    })
    buffer = io.BytesIO()
    writer.write(buffer)

    reader = PdfReader(io.BytesIO(prepare(buffer.getvalue()).data))
    assert list(reader.get_fields()) == ["ProposalSignature"]


def test_prepare_rejects_encrypted_pdf():
    writer = PdfWriter()
    writer.add_blank_page(595, 842)
    writer.encrypt("password")
    buffer = io.BytesIO()
    writer.write(buffer)

    with pytest.raises(PdfSignatureError, match="pdf_encrypted"):
        prepare(buffer.getvalue())


def test_prepare_rejects_invalid_pdf():
    with pytest.raises(PdfSignatureError, match="pdf_invalid"):
        prepare(b"invalid PDF")


def test_prepare_rejects_a_pdf_with_a_signature_value():
    signed = embed_cms(prepare(make_pdf()), b"\x30\x00")

    with pytest.raises(PdfSignatureError, match="already_signed"):
        prepare(signed)


def test_byte_range_digest_covers_only_the_two_ranges():
    assert byte_range_digest(b"oneSLOTtwoLATER", (0, 3, 7, 3)) == sha256(b"onetwo").digest()


def test_embed_changes_only_the_contents_slot():
    prepared = prepare(make_pdf())
    _, a, b, _ = prepared.byte_range
    embedded = embed_cms(prepared, b"\x30\x01\xaf")

    assert embedded[:a] == prepared.data[:a]
    assert embedded[a:b] == b"<3001af" + b"0" * (2 * (SIG_CONTENTS_BYTES - 3)) + b">"
    assert embedded[b:] == prepared.data[b:]
    assert byte_range_digest(embedded, prepared.byte_range) == byte_range_digest(
        prepared.data, prepared.byte_range
    )


def test_embed_rejects_oversized_cms():
    with pytest.raises(PdfSignatureError, match="signature_too_large"):
        embed_cms(prepare(make_pdf()), bytes(SIG_CONTENTS_BYTES + 1))


def test_extract_unsigned_pdf():
    assert extract_signatures(make_pdf()) == []


CMS = b"\x30\x62\x04\x60" + b"a" * 96


@pytest.fixture
def cms_parser(monkeypatch):
    def parse_known_cms(data):
        if not data.startswith(CMS):
            raise DerError("CMS fixture tidak cocok")
        return der.Node(tag=0x30, offset=0, header_len=2, length=98, raw=CMS)

    monkeypatch.setattr(der, "parse_prefix", parse_known_cms)


def test_extract_checks_zero_padding(cms_parser):
    prepared = prepare(make_pdf())
    signed = embed_cms(prepared, CMS)
    signature, = extract_signatures(signed)
    assert signature.cms_der == CMS
    assert signature.byte_range == prepared.byte_range
    assert signature.field_name == "ProposalSignature"
    assert signature.sub_filter == "/adbe.pkcs7.detached"

    with pytest.raises(PdfSignatureError, match="malformed"):
        extract_signatures(embed_cms(prepared, CMS + b"\x01"))


def test_extract_rejects_an_identical_slot_in_a_different_object(cms_parser):
    writer = PdfWriter()
    writer.add_blank_page(595, 842)
    padded_cms = CMS.ljust(SIG_CONTENTS_BYTES, b"\0")
    writer.root_object[NameObject("/Other")] = DictionaryObject({
        NameObject("/Contents"): ByteStringObject(padded_cms),
    })
    buffer = io.BytesIO()
    writer.write(buffer)

    prepared = prepare(buffer.getvalue())
    signed = embed_cms(prepared, CMS)
    duplicate = b"<" + padded_cms.hex().encode("ascii") + b">"
    a = signed.index(duplicate)
    b = a + len(duplicate)
    replacement = f"[ 0 {a} {b} {len(signed) - b}".encode("ascii")
    replacement = replacement.ljust(len(BYTERANGE_PLACEHOLDER) - 2) + b" ]"
    changed = re.sub(rb"\[ 0 \d+ \d+ \d+ +\]", replacement, signed, count=1)

    with pytest.raises(PdfSignatureError, match="malformed"):
        extract_signatures(changed)


def test_extract_accepts_signature_in_an_earlier_revision(cms_parser):
    prepared = prepare(make_pdf())
    signed = embed_cms(prepared, CMS)
    writer = PdfWriter(PdfReader(io.BytesIO(signed)), incremental=True)
    writer.add_metadata({"/Title": "Updated proposal"})
    buffer = io.BytesIO()
    writer.write(buffer)

    signature, = extract_signatures(buffer.getvalue())
    assert signature.cms_der == CMS
    assert signature.byte_range[2] + signature.byte_range[3] == len(signed) < len(buffer.getbuffer())


def test_extract_finds_a_direct_signature_in_nested_fields(cms_parser):
    writer = PdfWriter()
    writer.add_blank_page(595, 842)
    signature = DictionaryObject({
        NameObject("/SubFilter"): NameObject("/adbe.pkcs7.detached"),
        NameObject("/ByteRange"): ArrayObject(NumberObject(n) for n in (0, 1111111111, 2222222222, 3333333333)),
        NameObject("/Contents"): ByteStringObject(CMS),
    })
    child = DictionaryObject({
        NameObject("/T"): TextStringObject("Nested signature"),
        NameObject("/V"): signature,
    })
    parent = DictionaryObject({
        NameObject("/FT"): writer._add_object(NameObject("/Sig")),
        NameObject("/Kids"): ArrayObject([child]),
    })
    writer.root_object[NameObject("/AcroForm")] = DictionaryObject({
        NameObject("/Fields"): ArrayObject([parent]),
    })
    buffer = io.BytesIO()
    writer.write(buffer)
    data = buffer.getvalue()
    slot = b"<" + CMS.hex().encode("ascii") + b">"
    a = data.index(slot)
    b = a + len(slot)
    replacement = f"[ 0 {a} {b} {len(data) - b}".encode("ascii")
    signed = data.replace(BYTERANGE_PLACEHOLDER, replacement.ljust(len(BYTERANGE_PLACEHOLDER) - 2) + b" ]")

    extracted, = extract_signatures(signed)
    assert extracted.field_name == "Nested signature"
    assert extracted.cms_der == CMS


def test_embed_and_extract_round_trip_with_real_der():
    prepared = prepare(make_pdf())
    signature, = extract_signatures(embed_cms(prepared, CMS))
    assert signature.cms_der == CMS
