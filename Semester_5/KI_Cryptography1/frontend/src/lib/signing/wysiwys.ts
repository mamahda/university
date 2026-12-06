import type { SignPrepareResponse } from '@/api'
import { concatBytes, fromBase64, fromHex, toHex } from './bytes'

/** DER prefix of the messageDigest attribute value: OID, SET, OCTET STRING(32). */
const MESSAGE_DIGEST_PREFIX = fromHex('06092a864886f70d01090431220420')

function startsWith(data: Uint8Array, prefix: Uint8Array): boolean {
  return data.length >= prefix.length && prefix.every((byte, index) => data[index] === byte)
}

function contains(data: Uint8Array, pattern: Uint8Array): boolean {
  for (let start = 0; start + pattern.length <= data.length; start += 1) {
    if (pattern.every((byte, index) => data[start + index] === byte)) {
      return true
    }
  }
  return false
}

/**
 * WYSIWYS: before signing, verify that the PDF prepared by the server is the proposal
 * the user already has, that the signed range covers it, and that the bytes to sign
 * carry the digest of exactly that range. Returns the signedAttrs bytes to sign.
 */
export async function checkPreparedPdf(input: {
  originalPdf: ArrayBuffer
  prepare: SignPrepareResponse
}): Promise<Uint8Array> {
  const { prepare } = input
  const original = new Uint8Array(input.originalPdf)
  const prepared = fromBase64(prepare.prepared_pdf_b64)
  const [start, gapStart, gapEnd, tailLength] = prepare.byte_range

  if (!startsWith(prepared, original)) {
    throw new Error('PDF yang disiapkan server berbeda dari proposal Anda. Tanda tangan dibatalkan.')
  }
  if (start !== 0 || gapStart > gapEnd || gapEnd + tailLength !== prepared.length) {
    throw new Error('Rentang tanda tangan (ByteRange) tidak valid. Tanda tangan dibatalkan.')
  }

  const signedRange = concatBytes(
    prepared.subarray(0, gapStart),
    prepared.subarray(gapEnd, gapEnd + tailLength),
  )
  const digest = new Uint8Array(await crypto.subtle.digest('SHA-256', signedRange))
  if (toHex(digest) !== prepare.content_digest_hex.toLowerCase()) {
    throw new Error('Digest dokumen tidak cocok dengan PDF yang disiapkan. Tanda tangan dibatalkan.')
  }

  const signedAttrs = fromBase64(prepare.signed_attrs_b64)
  if (!contains(signedAttrs, concatBytes(MESSAGE_DIGEST_PREFIX, digest))) {
    throw new Error('Data yang akan ditandatangani tidak memuat digest dokumen. Tanda tangan dibatalkan.')
  }
  return signedAttrs
}
