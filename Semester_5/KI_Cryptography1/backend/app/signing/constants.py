"""Konstanta Assignment 3 (tanda tangan digital). JANGAN diubah tanpa kesepakatan tim."""
from datetime import timedelta

# --- RSA ---
RSA_USER_BITS = 2048
RSA_CA_BITS = 3072
RSA_PUBLIC_EXPONENT = 65537
# DigestInfo DER untuk SHA-256 (RFC 8017 §9.2 catatan 1), termasuk parameter NULL.
SHA256_DIGESTINFO_PREFIX = bytes.fromhex("3031300d060960864801650304020105000420")
SHA256_LEN = 32

# --- OID ---
OID_RSA_ENCRYPTION = "1.2.840.113549.1.1.1"
OID_SHA256_WITH_RSA = "1.2.840.113549.1.1.11"
OID_SHA256 = "2.16.840.1.101.3.4.2.1"
OID_DATA = "1.2.840.113549.1.7.1"
OID_SIGNED_DATA = "1.2.840.113549.1.7.2"
OID_ATTR_CONTENT_TYPE = "1.2.840.113549.1.9.3"
OID_ATTR_MESSAGE_DIGEST = "1.2.840.113549.1.9.4"
OID_ATTR_SIGNING_TIME = "1.2.840.113549.1.9.5"
OID_CN = "2.5.4.3"
OID_SERIAL_NUMBER = "2.5.4.5"
OID_COUNTRY = "2.5.4.6"
OID_ORGANIZATION = "2.5.4.10"
OID_EXT_SUBJECT_KEY_ID = "2.5.29.14"
OID_EXT_KEY_USAGE = "2.5.29.15"
OID_EXT_BASIC_CONSTRAINTS = "2.5.29.19"
OID_EXT_AUTHORITY_KEY_ID = "2.5.29.35"

# --- Identitas sertifikat ---
CA_COUNTRY = "ID"
CA_ORGANIZATION = "Panitia Schematics NIC"
CA_COMMON_NAME = "Schematics NIC Root CA"
USER_ORGANIZATION = "Peserta Schematics NIC"
CA_VALIDITY = timedelta(days=3650)
USER_VALIDITY = timedelta(days=365)
CLOCK_SKEW = timedelta(minutes=5)          # notBefore = now - CLOCK_SKEW
KEY_USAGE_USER = bytes.fromhex("030206c0")  # BIT STRING: digitalSignature + nonRepudiation
KEY_USAGE_CA = bytes.fromhex("03020106")    # BIT STRING: keyCertSign + cRLSign
CA_WRAP_CONTEXT = "signing-ca"

# --- PDF ---
SIG_FIELD_NAME = "ProposalSignature"
SIG_REASON = "Proposal Schematics NIC"
SIG_CONTENTS_BYTES = 8192                   # slot /Contents = 16384 karakter hex
BYTERANGE_PLACEHOLDER = b"[ 0 1111111111 2222222222 3333333333 ]"
WIDGET_FLAGS = 132                          # Print (4) + Locked (128)

# --- Sesi & protokol ---
SESSION_TTL_SECONDS = 300
POP_PREFIX = "schematics-signing-pop-v1"
CHALLENGE_BYTES = 32
