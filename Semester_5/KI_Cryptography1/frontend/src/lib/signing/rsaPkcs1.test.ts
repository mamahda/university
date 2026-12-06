// @vitest-environment node
import { describe, expect, it } from 'vitest'
import {
  base64UrlToBytes,
  bigIntToBytes,
  bytesToBigInt,
  emsaPkcs1V15Encode,
  modPow,
  signDigest,
  signMessage,
  verifyDigest,
} from './rsaPkcs1'
import { RSA_PKCS1_VECTORS } from './rsaPkcs1.vectors'

const publicJwk = { kty: 'RSA', n: RSA_PKCS1_VECTORS.n_b64url, e: RSA_PKCS1_VECTORS.e_b64url }
const privateJwk = { ...publicJwk, d: RSA_PKCS1_VECTORS.d_b64url }
const algorithm = { name: 'RSASSA-PKCS1-v1_5', hash: 'SHA-256' }

function fromHex(hex: string): Uint8Array<ArrayBuffer> {
  const bytes = new Uint8Array(hex.length / 2)
  for (let index = 0; index < bytes.length; index++) {
    bytes[index] = Number.parseInt(hex.slice(index * 2, index * 2 + 2), 16)
  }
  return bytes
}

describe('RSA PKCS#1 v1.5 and SHA-256', () => {
  const cases = RSA_PKCS1_VECTORS.cases.map((testCase, index) => ({ testCase, index }))
  it.each(cases)(
    'matches shared test vector $index and verifies in WebCrypto',
    async ({ testCase }) => {
      const message = fromHex(testCase.message_hex)
      const digest = fromHex(testCase.digest_hex)
      const expected = fromHex(testCase.signature_hex)
      const signature = signDigest(digest, privateJwk)
      expect(signature).toEqual(expected)
      expect(await signMessage(message, privateJwk)).toEqual(expected)
      expect(verifyDigest(signature, digest, publicJwk)).toBe(true)

      const verifyKey = await crypto.subtle.importKey('jwk', publicJwk, algorithm, false, ['verify'])
      expect(await crypto.subtle.verify(algorithm, verifyKey, new Uint8Array(signature), message)).toBe(true)
    },
  )

  it('rejects a changed signature, wrong lengths, and a signature equal to the modulus', () => {
    const testCase = RSA_PKCS1_VECTORS.cases[1]
    const digest = fromHex(testCase.digest_hex)
    const signature = fromHex(testCase.signature_hex)
    const flipped = signature.slice()
    flipped[0] ^= 1
    expect(verifyDigest(flipped, digest, publicJwk)).toBe(false)
    expect(verifyDigest(signature.subarray(1), digest, publicJwk)).toBe(false)
    expect(verifyDigest(signature, digest.subarray(1), publicJwk)).toBe(false)
    expect(verifyDigest(base64UrlToBytes(publicJwk.n), digest, publicJwk)).toBe(false)
  })

  it('handles unsigned byte conversion and enforces the minimum padding size', () => {
    expect(base64UrlToBytes('-_8')).toEqual(Uint8Array.of(0xfb, 0xff))
    expect(bytesToBigInt(Uint8Array.of(0x00, 0x80, 0x01))).toBe(0x8001n)
    expect(bigIntToBytes(0x8001n, 3)).toEqual(Uint8Array.of(0x00, 0x80, 0x01))
    expect(() => bigIntToBytes(0x100n, 1)).toThrow(RangeError)
    expect(modPow(4n, 13n, 497n)).toBe(445n)
    expect(emsaPkcs1V15Encode(new Uint8Array(32), 62).subarray(0, 11))
      .toEqual(fromHex('0001ffffffffffffffff00'))
    expect(() => emsaPkcs1V15Encode(new Uint8Array(32), 61)).toThrow(RangeError)
  })
})
