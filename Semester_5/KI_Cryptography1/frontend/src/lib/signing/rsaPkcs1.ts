export const SHA256_DIGESTINFO_PREFIX: Uint8Array = new Uint8Array([
  0x30, 0x31, 0x30, 0x0d, 0x06, 0x09, 0x60, 0x86, 0x48, 0x01, 0x65, 0x03, 0x04, 0x02, 0x01, 0x05,
  0x00, 0x04, 0x20,
])

export function base64UrlToBytes(value: string): Uint8Array {
  if (!/^[A-Za-z0-9_-]*$/.test(value) || value.length % 4 === 1) {
    throw new Error('Base64url tidak valid')
  }
  const decoded = atob(value.replace(/-/g, '+').replace(/_/g, '/'))
  return Uint8Array.from(decoded, (character) => character.charCodeAt(0))
}

export function bytesToBigInt(bytes: Uint8Array): bigint {
  let value = 0n
  for (const byte of bytes) {
    value = (value << 8n) | BigInt(byte)
  }
  return value
}

export function bigIntToBytes(value: bigint, length: number): Uint8Array {
  if (value < 0n || !Number.isSafeInteger(length) || length < 0) {
    throw new RangeError('Nilai atau panjang byte tidak valid')
  }
  const bytes = new Uint8Array(length)
  for (let index = length - 1; index >= 0 && value !== 0n; index--) {
    bytes[index] = Number(value & 0xffn)
    value >>= 8n
  }
  if (value !== 0n) {
    throw new RangeError('Nilai tidak muat dalam panjang byte yang diminta')
  }
  return bytes
}

export function modPow(base: bigint, exponent: bigint, modulus: bigint): bigint {
  if (exponent < 0n || modulus <= 0n) {
    throw new RangeError('Eksponen atau modulus tidak valid')
  }
  let result = 1n % modulus
  let factor = base % modulus
  if (factor < 0n) factor += modulus
  while (exponent > 0n) {
    if (exponent & 1n) result = (result * factor) % modulus
    exponent >>= 1n
    factor = (factor * factor) % modulus
  }
  return result
}

export function emsaPkcs1V15Encode(digest: Uint8Array, k: number): Uint8Array {
  if (digest.length !== 32) {
    throw new RangeError('Digest SHA-256 harus berukuran 32 byte')
  }
  const separator = k - SHA256_DIGESTINFO_PREFIX.length - digest.length - 1
  if (!Number.isSafeInteger(k) || separator < 10) {
    throw new RangeError('Modulus RSA terlalu kecil untuk DigestInfo')
  }
  const encoded = new Uint8Array(k)
  encoded[1] = 1
  encoded.fill(0xff, 2, separator)
  encoded.set(SHA256_DIGESTINFO_PREFIX, separator + 1)
  encoded.set(digest, k - digest.length)
  return encoded
}

function readJwkNumber(value: string | undefined): bigint {
  if (!value) throw new Error('Komponen kunci RSA tidak tersedia')
  return bytesToBigInt(base64UrlToBytes(value))
}

function modulusSize(modulus: bigint): number {
  return Math.ceil(modulus.toString(2).length / 8)
}

export function signDigest(digest: Uint8Array, privateJwk: JsonWebKey): Uint8Array {
  const n = readJwkNumber(privateJwk.n)
  const d = readJwkNumber(privateJwk.d)
  if (n <= 0n || d <= 0n) throw new Error('Komponen kunci privat RSA tidak valid')
  const size = modulusSize(n)
  const encoded = emsaPkcs1V15Encode(digest, size)
  return bigIntToBytes(modPow(bytesToBigInt(encoded), d, n), size)
}

export function verifyDigest(
  signature: Uint8Array,
  digest: Uint8Array,
  publicJwk: Pick<JsonWebKey, 'n' | 'e'>,
): boolean {
  try {
    const n = readJwkNumber(publicJwk.n)
    const e = readJwkNumber(publicJwk.e)
    const size = modulusSize(n)
    if (n <= 0n || e <= 1n || signature.length !== size) return false
    const signatureNumber = bytesToBigInt(signature)
    if (signatureNumber >= n) return false

    const expected = emsaPkcs1V15Encode(digest, size)
    const encoded = bigIntToBytes(modPow(signatureNumber, e, n), size)
    let difference = 0
    for (let index = 0; index < size; index++) {
      difference |= encoded[index] ^ expected[index]
    }
    return difference === 0
  } catch {
    return false
  }
}

export async function signMessage(message: Uint8Array, privateJwk: JsonWebKey): Promise<Uint8Array> {
  const digest = await crypto.subtle.digest('SHA-256', new Uint8Array(message))
  return signDigest(new Uint8Array(digest), privateJwk)
}
