from datetime import datetime, timedelta, timezone

import pytest

from app.signing import der
from app.signing.der import boolean, encode_length, integer, null, tlv
from app.signing.errors import DerError


@pytest.mark.parametrize(
    ("length", "expected"),
    [
        (0, "00"),
        (127, "7f"),
        (128, "81 80"),
        (255, "81 ff"),
        (256, "82 01 00"),
        (65535, "82 ff ff"),
        (65536, "83 01 00 00"),
        (16777215, "83 ff ff ff"),
        (16777216, "84 01 00 00 00"),
        (0xFFFFFFFF, "84 ff ff ff ff"),
    ],
)
def test_encode_length_uses_shortest_der_encoding(length: int, expected: str) -> None:
    assert encode_length(length) == bytes.fromhex(expected)


@pytest.mark.parametrize("length", [-1, 0x100000000])
def test_encode_length_rejects_lengths_outside_contract(length: int) -> None:
    with pytest.raises(ValueError):
        encode_length(length)


@pytest.mark.parametrize(
    ("tag", "content", "expected_header"),
    [
        (0x05, b"", "05 00"),
        (0x04, b"\x00\xff", "04 02"),
        (0x04, b"x" * 127, "04 7f"),
        (0x04, b"x" * 128, "04 81 80"),
    ],
)
def test_tlv_combines_tag_length_and_content(
    tag: int, content: bytes, expected_header: str
) -> None:
    assert tlv(tag, content) == bytes.fromhex(expected_header) + content


@pytest.mark.parametrize(
    ("value", "expected"),
    [
        (0, bytes.fromhex("02 01 00")),
        (127, bytes.fromhex("02 01 7f")),
        (128, bytes.fromhex("02 02 00 80")),
        (256, bytes.fromhex("02 02 01 00")),
        (2**2048, bytes.fromhex("02 82 01 01 01") + b"\x00" * 256),
    ],
)
def test_integer_uses_minimal_positive_der_encoding(value: int, expected: bytes) -> None:
    assert integer(value) == expected
    assert der.read_integer(der.parse(expected)) == value


def test_integer_rejects_negative_values() -> None:
    with pytest.raises(ValueError):
        integer(-1)


@pytest.mark.parametrize(("value", "expected"), [(True, "01 01 ff"), (False, "01 01 00")])
def test_boolean_uses_canonical_der_encoding(value: bool, expected: str) -> None:
    assert boolean(value) == bytes.fromhex(expected)
    assert der.read_boolean(der.parse(boolean(value))) is value


def test_null_has_empty_content() -> None:
    assert null() == b"\x05\x00"
    assert der.expect(der.parse(null()), 0x05).content == b""


@pytest.mark.parametrize(
    ("value", "expected"),
    [("1.2.840.113549.1.1.11", "06 09 2a 86 48 86 f7 0d 01 01 0b"),
     ("2.999.0.128", "06 05 88 37 00 81 00")],
)
def test_oid_round_trip(value: str, expected: str) -> None:
    assert der.oid(value) == bytes.fromhex(expected)
    assert der.read_oid(der.parse(bytes.fromhex(expected))) == value


@pytest.mark.parametrize("value", ["1", "1.40", "3.0", "2.-1", "1..4"])
def test_oid_rejects_invalid_arcs(value: str) -> None:
    with pytest.raises(ValueError):
        der.oid(value)


def test_octet_and_bit_strings_round_trip() -> None:
    data = bytes(range(256))
    octets = der.parse(der.octet_string(data))
    assert (octets.header_len, octets.length) == (4, 256)
    assert der.read_octet_string(octets) == data
    assert der.read_bit_string(der.parse(der.bit_string(data))) == (0, data)
    assert der.read_bit_string(der.parse(der.bit_string(b"\xc0", 6))) == (6, b"\xc0")
    assert der.read_bit_string(der.parse(der.bit_string(b""))) == (0, b"")


@pytest.mark.parametrize(("data", "unused"), [(b"", 1), (b"\x01", 1), (b"\x00", 8)])
def test_bit_string_encoder_rejects_invalid_padding(data: bytes, unused: int) -> None:
    with pytest.raises(ValueError):
        der.bit_string(data, unused)


def test_supported_string_types_round_trip() -> None:
    printable = "ID AZ09 '()+,-./:=?"
    utf8 = "André 日本"
    assert der.read_string(der.parse(der.printable_string(printable))) == printable
    assert der.read_string(der.parse(der.utf8_string(utf8))) == utf8
    assert der.read_string(der.parse(tlv(0x16, b"a@example.org"))) == "a@example.org"
    with pytest.raises(ValueError):
        der.printable_string("a@example.org")


def test_utc_time_round_trip_across_year_boundaries() -> None:
    local = datetime(2050, 1, 1, 6, 59, 59, tzinfo=timezone(timedelta(hours=7)))
    assert der.utc_time(local) == tlv(0x17, b"491231235959Z")
    assert der.read_time(der.parse(der.utc_time(local))) == local.astimezone(timezone.utc)
    earliest = datetime(1950, 1, 1, tzinfo=timezone.utc)
    assert der.read_time(der.parse(der.utc_time(earliest))) == earliest


@pytest.mark.parametrize("value", [datetime(2026, 1, 1), datetime(2050, 1, 1, tzinfo=timezone.utc)])
def test_utc_time_rejects_invalid_datetime(value: datetime) -> None:
    with pytest.raises(ValueError):
        der.utc_time(value)


def test_generalized_time_reader() -> None:
    node = der.parse(tlv(0x18, b"20500228010203.1234Z"))
    assert der.read_time(node) == datetime(2050, 2, 28, 1, 2, 3, 123400, tzinfo=timezone.utc)


def test_constructed_tags_order_and_child_offsets() -> None:
    first, second = integer(1), integer(2)
    encoded = der.sequence(
        der.set_of(second, first),
        der.explicit(0, second),
        der.implicit_constructed(3, second + first),
        der.implicit_primitive(0, b"a"),
    )
    set_node, explicit, constructed, primitive = der.parse(encoded).children()
    assert [node.tag for node in (set_node, explicit, constructed, primitive)] == [0x31, 0xA0, 0xA3, 0x80]
    assert [node.offset for node in (set_node, explicit, constructed, primitive)] == [0, 8, 13, 21]
    assert [node.raw for node in set_node.children()] == [first, second]
    assert [node.raw for node in explicit.children()] == [second]
    assert [node.raw for node in constructed.children()] == [second, first]
    assert primitive.content == b"a"
    assert not primitive.constructed
    with pytest.raises(DerError):
        primitive.children()


@pytest.mark.parametrize(
    "data",
    ["", "04", "04 80 00 00", "04 81 01 ff", "04 82 00 80", "04 82 01",
     "04 03 ff", "1f 01 00", "00 00"],
)
def test_parse_rejects_malformed_tlv(data: str) -> None:
    with pytest.raises(DerError):
        der.parse(bytes.fromhex(data))


def test_parse_prefix_accepts_trailing_bytes_while_parse_rejects_them() -> None:
    encoded = null() + b"\x00\x00"
    assert der.parse_prefix(encoded).raw == null()
    with pytest.raises(DerError):
        der.parse(encoded)
    assert der.parse_all(b"") == []


@pytest.mark.parametrize(
    ("read", "tag", "content"),
    [
        (der.read_integer, 0x02, b""),
        (der.read_integer, 0x02, b"\x00\x7f"),
        (der.read_integer, 0x02, b"\xff\x80"),
        (der.read_boolean, 0x01, b"\x01"),
        (der.read_oid, 0x06, b""),
        (der.read_oid, 0x06, b"\x80\x2a"),
        (der.read_oid, 0x06, b"\x2a\x81"),
        (der.read_bit_string, 0x03, b""),
        (der.read_bit_string, 0x03, b"\x01\x01"),
        (der.read_octet_string, 0x05, b""),
        (der.read_string, 0x0C, b"\xff"),
        (der.read_string, 0x13, b"a@b"),
        (der.read_time, 0x17, b"261301000000Z"),
        (der.read_time, 0x18, b"20500101000000.10Z"),
    ],
)
def test_readers_reject_noncanonical_or_invalid_content(read, tag: int, content: bytes) -> None:
    with pytest.raises(DerError):
        read(der.parse(tlv(tag, content)))
