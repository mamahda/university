import { SIGNING_BACKUP_FORMAT } from '@/api'
import { fromBase64, toBase64, type Bytes } from './bytes'

const BACKUP_ITERATIONS = 600_000
const SALT_BYTES = 16
const GCM_NONCE_BYTES = 12
const MIN_PASSPHRASE_LENGTH = 10
const MAX_BACKUP_CIPHERTEXT_B64 = 8192

const encoder = new TextEncoder()

const INVALID_BACKUP = 'File backup tidak valid.'

function decodeField(value: unknown, expectedLength?: number): Bytes {
  if (typeof value !== 'string') {
    throw new Error(INVALID_BACKUP)
  }
  let bytes: Bytes
  try {
    bytes = fromBase64(value)
  } catch {
    throw new Error(INVALID_BACKUP)
  }
  if (expectedLength !== undefined && bytes.length !== expectedLength) {
    throw new Error(INVALID_BACKUP)
  }
  return bytes
}

async function derivePassphraseKey(passphrase: string, salt: Bytes): Promise<CryptoKey> {
  const material = await crypto.subtle.importKey(
    'raw',
    encoder.encode(passphrase),
    'PBKDF2',
    false,
    ['deriveKey'],
  )
  return crypto.subtle.deriveKey(
    { name: 'PBKDF2', hash: 'SHA-256', salt, iterations: BACKUP_ITERATIONS },
    material,
    { name: 'AES-GCM', length: 256 },
    false,
    ['encrypt', 'decrypt'],
  )
}

/** Creates an RSA-2048 signing key pair and the passphrase-protected backup file. */
export async function generateSigningKey(passphrase: string): Promise<{
  publicKeySpkiB64: string
  backupJson: string
  privateJwk: JsonWebKey
}> {
  if (passphrase.length < MIN_PASSPHRASE_LENGTH) {
    throw new Error(`Passphrase minimal ${MIN_PASSPHRASE_LENGTH} karakter.`)
  }
  const pair = await crypto.subtle.generateKey(
    {
      name: 'RSASSA-PKCS1-v1_5',
      modulusLength: 2048,
      publicExponent: new Uint8Array([1, 0, 1]),
      hash: 'SHA-256',
    },
    true,
    ['sign', 'verify'],
  )
  const spki = new Uint8Array(await crypto.subtle.exportKey('spki', pair.publicKey))
  const privateJwk = await crypto.subtle.exportKey('jwk', pair.privateKey)

  const salt = crypto.getRandomValues(new Uint8Array(SALT_BYTES))
  const nonce = crypto.getRandomValues(new Uint8Array(GCM_NONCE_BYTES))
  const aesKey = await derivePassphraseKey(passphrase, salt)
  const sealed = await crypto.subtle.encrypt(
    {
      name: 'AES-GCM',
      iv: nonce,
      additionalData: encoder.encode(SIGNING_BACKUP_FORMAT),
      tagLength: 128,
    },
    aesKey,
    encoder.encode(JSON.stringify(privateJwk)),
  )

  const publicKeySpkiB64 = toBase64(spki)
  return {
    publicKeySpkiB64,
    privateJwk,
    backupJson: JSON.stringify({
      format: SIGNING_BACKUP_FORMAT,
      kdf: 'PBKDF2-SHA256',
      iterations: BACKUP_ITERATIONS,
      salt_b64: toBase64(salt),
      cipher: 'AES-256-GCM',
      nonce_b64: toBase64(nonce),
      public_key_spki_b64: publicKeySpkiB64,
      ciphertext_b64: toBase64(new Uint8Array(sealed)),
    }),
  }
}

/** Opens a backup file with its passphrase; throws an Indonesian message on any failure. */
export async function unlockSigningKey(
  backupJson: string,
  passphrase: string,
): Promise<{ privateJwk: JsonWebKey; publicKeySpkiB64: string }> {
  let parsed: Record<string, unknown>
  try {
    parsed = JSON.parse(backupJson) as Record<string, unknown>
  } catch {
    throw new Error(INVALID_BACKUP)
  }
  if (
    parsed === null ||
    typeof parsed !== 'object' ||
    parsed.format !== SIGNING_BACKUP_FORMAT ||
    parsed.kdf !== 'PBKDF2-SHA256' ||
    parsed.cipher !== 'AES-256-GCM' ||
    parsed.iterations !== BACKUP_ITERATIONS ||
    typeof parsed.public_key_spki_b64 !== 'string' ||
    typeof parsed.ciphertext_b64 !== 'string' ||
    parsed.ciphertext_b64.length > MAX_BACKUP_CIPHERTEXT_B64
  ) {
    throw new Error(INVALID_BACKUP)
  }
  const salt = decodeField(parsed.salt_b64, SALT_BYTES)
  const nonce = decodeField(parsed.nonce_b64, GCM_NONCE_BYTES)
  const sealed = decodeField(parsed.ciphertext_b64)
  decodeField(parsed.public_key_spki_b64)

  const aesKey = await derivePassphraseKey(passphrase, salt)
  let plaintext: ArrayBuffer
  try {
    plaintext = await crypto.subtle.decrypt(
      {
        name: 'AES-GCM',
        iv: nonce,
        additionalData: encoder.encode(SIGNING_BACKUP_FORMAT),
        tagLength: 128,
      },
      aesKey,
      sealed,
    )
  } catch {
    throw new Error('Passphrase salah atau file backup rusak.')
  }

  let privateJwk: JsonWebKey
  try {
    privateJwk = JSON.parse(new TextDecoder().decode(plaintext)) as JsonWebKey
  } catch {
    throw new Error(INVALID_BACKUP)
  }
  if (privateJwk.kty !== 'RSA' || !privateJwk.n || !privateJwk.d) {
    throw new Error(INVALID_BACKUP)
  }
  return { privateJwk, publicKeySpkiB64: parsed.public_key_spki_b64 }
}
