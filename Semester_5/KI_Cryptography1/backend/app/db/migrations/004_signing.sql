BEGIN IMMEDIATE;

-- Assignment 3: tanda tangan digital proposal. Hanya menambah tabel.
CREATE TABLE IF NOT EXISTS signing_ca (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    cert_der BLOB NOT NULL,
    wrap_nonce BLOB NOT NULL,
    wrapped_private_key BLOB NOT NULL,
    wrap_tag BLOB NOT NULL,
    key_version INTEGER NOT NULL,
    created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now'))
);

CREATE TABLE IF NOT EXISTS signing_certificates (
    id TEXT PRIMARY KEY,
    user_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    serial_hex TEXT NOT NULL UNIQUE,
    spki_der BLOB NOT NULL,
    cert_der BLOB NOT NULL,
    subject_cn TEXT NOT NULL,
    not_before TEXT NOT NULL,
    not_after TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now')),
    revoked_at TEXT
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_signing_certificates_active
    ON signing_certificates(user_id) WHERE revoked_at IS NULL;

CREATE TABLE IF NOT EXISTS document_signatures (
    id TEXT PRIMARY KEY,
    item_id TEXT NOT NULL UNIQUE REFERENCES items(id) ON DELETE CASCADE,
    signer_user_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    certificate_id TEXT NOT NULL REFERENCES signing_certificates(id) ON DELETE CASCADE,
    pdf_sha256 BLOB NOT NULL,
    signed_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now'))
);

PRAGMA user_version = 4;
COMMIT;
