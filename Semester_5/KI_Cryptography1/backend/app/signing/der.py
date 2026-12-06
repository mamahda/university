"""Encoder dan parser DER untuk tanda tangan digital."""

import re
from dataclasses import dataclass
from datetime import datetime, timezone

from .errors import DerError

_PRINTABLE_STRING = re.compile(r"[A-Za-z0-9 '()+,\-./:=?]*")


def encode_length(n: int) -> bytes:
    if not 0 <= n <= 0xFFFFFFFF:
        raise ValueError("Panjang DER harus antara 0 dan 4294967295")
    if n < 128:
        return bytes([n])

    byte_count = (n.bit_length() + 7) // 8
    return bytes([0x80 | byte_count]) + n.to_bytes(byte_count, "big")


def tlv(tag: int, content: bytes) -> bytes:
    return bytes([tag]) + encode_length(len(content)) + content


def integer(value: int) -> bytes:
    if value < 0:
        raise ValueError("DER INTEGER harus bernilai nonnegatif")

    byte_count = max(1, (value.bit_length() + 7) // 8)
    content = value.to_bytes(byte_count, "big")
    if content[0] & 0x80:
        content = b"\x00" + content
    return tlv(0x02, content)


def boolean(value: bool) -> bytes:
    return tlv(0x01, b"\xff" if value else b"\x00")


def null() -> bytes:
    return tlv(0x05, b"")


def oid(dotted: str) -> bytes:
    parts = dotted.split(".")
    if len(parts) < 2 or any(not part.isascii() or not part.isdecimal() for part in parts):
        raise ValueError("OID harus memiliki sedikitnya dua arc desimal")
    first, second, *remaining = map(int, parts)
    if first > 2 or (first < 2 and second >= 40):
        raise ValueError("Dua arc pertama OID tidak valid")

    content = bytearray()
    for arc in (40 * first + second, *remaining):
        groups = [arc & 0x7F]
        arc >>= 7
        while arc:
            groups.append(0x80 | (arc & 0x7F))
            arc >>= 7
        content.extend(reversed(groups))
    return tlv(0x06, bytes(content))


def octet_string(data: bytes) -> bytes:
    return tlv(0x04, data)


def _valid_bit_padding(data: bytes, unused_bits: int) -> bool:
    if not 0 <= unused_bits <= 7:
        return False
    if unused_bits == 0:
        return True
    return bool(data) and data[-1] & ((1 << unused_bits) - 1) == 0


def bit_string(data: bytes, unused_bits: int = 0) -> bytes:
    if not _valid_bit_padding(data, unused_bits):
        raise ValueError("Padding BIT STRING tidak valid")
    return tlv(0x03, bytes([unused_bits]) + data)


def utf8_string(s: str) -> bytes:
    return tlv(0x0C, s.encode("utf-8"))


def printable_string(s: str) -> bytes:
    if not _PRINTABLE_STRING.fullmatch(s):
        raise ValueError("Karakter PrintableString tidak valid")
    return tlv(0x13, s.encode("ascii"))


def utc_time(dt: datetime) -> bytes:
    if dt.utcoffset() is None:
        raise ValueError("UTCTime memerlukan zona waktu")
    dt = dt.astimezone(timezone.utc)
    if not 1950 <= dt.year <= 2049:
        raise ValueError("Tahun UTCTime harus antara 1950 dan 2049")
    return tlv(0x17, dt.strftime("%y%m%d%H%M%SZ").encode("ascii"))


def sequence(*items: bytes) -> bytes:
    return tlv(0x30, b"".join(items))


def set_of(*items: bytes) -> bytes:
    return tlv(0x31, b"".join(sorted(items)))


def _context_tag(base: int, n: int) -> int:
    if not 0 <= n <= 30:
        raise ValueError("Nomor tag konteks DER harus antara 0 dan 30")
    return base + n


def explicit(n: int, inner: bytes) -> bytes:
    return tlv(_context_tag(0xA0, n), inner)


def implicit_constructed(n: int, content: bytes) -> bytes:
    return tlv(_context_tag(0xA0, n), content)


def implicit_primitive(n: int, content: bytes) -> bytes:
    return tlv(_context_tag(0x80, n), content)


@dataclass(frozen=True)
class Node:
    tag: int          # byte tag (mis. 0x30)
    offset: int       # posisi awal TLV di buffer induk
    header_len: int
    length: int       # panjang isi
    raw: bytes        # seluruh TLV (header + isi)

    @property
    def content(self) -> bytes:
        return self.raw[self.header_len:]

    @property
    def constructed(self) -> bool:
        return bool(self.tag & 0x20)

    def children(self) -> list["Node"]:
        if not self.constructed:
            raise DerError("Tag DER primitif tidak memiliki child TLV")
        return parse_all(self.content)


def _parse_at(data: bytes, offset: int) -> Node:
    if len(data) - offset < 2:
        raise DerError("Header DER terpotong")
    tag, length = data[offset], data[offset + 1]
    if tag == 0 or tag & 0x1F == 0x1F:
        raise DerError("Tag DER tidak didukung")

    content_start = offset + 2
    if length >= 0x80:
        length_bytes = length & 0x7F
        if not 1 <= length_bytes <= 4:
            raise DerError("Bentuk panjang DER tidak didukung")
        length_end = content_start + length_bytes
        if length_end > len(data):
            raise DerError("Panjang DER terpotong")
        length = int.from_bytes(data[content_start:length_end], "big")
        if data[content_start] == 0 or length < 128:
            raise DerError("Panjang DER tidak minimal")
        content_start = length_end

    end = content_start + length
    if end > len(data):
        raise DerError("Isi DER melebihi panjang buffer")
    return Node(tag, offset, content_start - offset, length, data[offset:end])


def parse(data: bytes) -> Node:
    node = parse_prefix(data)
    if len(node.raw) != len(data):
        raise DerError("Ada sisa byte setelah TLV DER")
    return node


def parse_prefix(data: bytes) -> Node:
    return _parse_at(data, 0)


def parse_all(content: bytes) -> list[Node]:
    nodes = []
    offset = 0
    while offset < len(content):
        node = _parse_at(content, offset)
        nodes.append(node)
        offset += len(node.raw)
    return nodes


def read_integer(node: Node) -> int:
    content = expect(node, 0x02).content
    if not content:
        raise DerError("Isi INTEGER kosong")
    if len(content) > 1:
        sign_padding = 0xFF if content[1] & 0x80 else 0x00
        if content[0] == sign_padding:
            raise DerError("Padding INTEGER tidak minimal")
    return int.from_bytes(content, "big", signed=True)


def read_boolean(node: Node) -> bool:
    content = expect(node, 0x01).content
    if content not in (b"\x00", b"\xff"):
        raise DerError("Isi BOOLEAN DER harus 00 atau FF")
    return content == b"\xff"


def read_oid(node: Node) -> str:
    content = expect(node, 0x06).content
    arcs = []
    arc = 0
    for byte in content:
        if arc == 0 and byte == 0x80:
            raise DerError("Encoding arc OID tidak minimal")
        arc = (arc << 7) | (byte & 0x7F)
        if byte < 0x80:
            arcs.append(arc)
            arc = 0
    if not content or content[-1] & 0x80:
        raise DerError("Isi OID kosong atau terpotong")

    first = min(arcs[0] // 40, 2)
    try:
        return ".".join(map(str, [first, arcs[0] - 40 * first, *arcs[1:]]))
    except ValueError as exc:
        raise DerError("Nilai arc OID terlalu besar") from exc


def read_octet_string(node: Node) -> bytes:
    return expect(node, 0x04).content


def read_bit_string(node: Node) -> tuple[int, bytes]:
    content = expect(node, 0x03).content
    if not content:
        raise DerError("Byte jumlah bit padding tidak ada")
    unused_bits, data = content[0], content[1:]
    if not _valid_bit_padding(data, unused_bits):
        raise DerError("Padding BIT STRING tidak valid")
    return unused_bits, data


def read_string(node: Node) -> str:
    if node.tag not in (0x0C, 0x13, 0x16):
        raise DerError("Tag string DER tidak didukung")
    try:
        value = node.content.decode("utf-8" if node.tag == 0x0C else "ascii")
    except UnicodeDecodeError as exc:
        raise DerError("Encoding string DER tidak valid") from exc
    if node.tag == 0x13 and not _PRINTABLE_STRING.fullmatch(value):
        raise DerError("Karakter PrintableString tidak valid")
    return value


def read_time(node: Node) -> datetime:
    content = node.content
    if node.tag == 0x17 and re.fullmatch(rb"[0-9]{12}Z", content):
        year = int(content[:2])
        century = b"20" if year < 50 else b"19"
        digits, fraction = century + content[:-1], b""
    elif node.tag == 0x18:
        match = re.fullmatch(rb"([0-9]{14})(?:\.([0-9]*[1-9]))?Z", content)
        if not match:
            raise DerError("Format GeneralizedTime DER tidak valid")
        digits = match[1]
        fraction = match[2] or b""
    else:
        raise DerError("Tag atau format waktu DER tidak didukung")

    year = int(digits[:4])
    month, day, hour, minute, second = (int(digits[i:i + 2]) for i in range(4, 14, 2))
    microsecond = int(fraction[:6].ljust(6, b"0"))
    try:
        return datetime(year, month, day, hour, minute, second, microsecond, tzinfo=timezone.utc)
    except ValueError as exc:
        raise DerError("Tanggal atau jam DER tidak valid") from exc


def expect(node: Node, tag: int) -> Node:
    if node.tag != tag:
        raise DerError(f"Tag DER 0x{node.tag:02x} berbeda dari 0x{tag:02x}")
    return node
