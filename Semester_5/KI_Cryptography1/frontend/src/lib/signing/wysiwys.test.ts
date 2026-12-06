import { describe, expect, it } from 'vitest'
import type { SignPrepareResponse } from '@/api'
import { concatBytes, fromHex, toBase64, toHex } from './bytes'
import { checkPreparedPdf } from './wysiwys'

const encoder = new TextEncoder()
const ORIGINAL = encoder.encode('%PDF-1.4\nisi proposal asli\n%%EOF\n')

/** Builds a response the way the server does: original + placeholder, digest over both ranges. */
async function buildPrepare(): Promise<SignPrepareResponse> {
  const head = encoder.encode('\n/Contents <')
  const slot = encoder.encode('0'.repeat(32))
  const tail = encoder.encode('>\n%%EOF\n')
  const prepared = concatBytes(ORIGINAL, head, slot, tail)
  const a = ORIGINAL.length + head.length - 1
  const b = ORIGINAL.length + head.length + slot.length + 1
  const digest = new Uint8Array(
    await crypto.subtle.digest('SHA-256', concatBytes(prepared.subarray(0, a), prepared.subarray(b))),
  )
  // SET { SEQUENCE { OID messageDigest, SET { OCTET STRING digest } } }
  const attribute = concatBytes(fromHex('06092a864886f70d010904'), fromHex('31220420'), digest)
  const sequence = concatBytes(Uint8Array.of(0x30, attribute.length), attribute)
  const signedAttrs = concatBytes(Uint8Array.of(0x31, sequence.length), sequence)
  return {
    session_id: 's',
    item_id: 'i',
    expires_in: 300,
    prepared_pdf_b64: toBase64(prepared),
    byte_range: [0, a, b, prepared.length - b],
    content_digest_hex: toHex(digest),
    signed_attrs_b64: toBase64(signedAttrs),
  }
}

const original = () => ORIGINAL.slice().buffer

describe('checkPreparedPdf (WYSIWYS)', () => {
  it('accepts an honest response and returns the bytes to sign', async () => {
    const prepare = await buildPrepare()
    const signedAttrs = await checkPreparedPdf({ originalPdf: original(), prepare })
    expect(signedAttrs[0]).toBe(0x31)
    expect(toBase64(signedAttrs)).toBe(prepare.signed_attrs_b64)
  })

  it('rejects a prepared pdf whose prefix differs from the original', async () => {
    const prepare = await buildPrepare()
    const other = encoder.encode('%PDF-1.4\nisi proposal LAIN!\n%%EOF\n')
    await expect(checkPreparedPdf({ originalPdf: other.buffer, prepare })).rejects.toThrow(
      'berbeda dari proposal',
    )
  })

  it('rejects a ByteRange that does not start at zero or does not reach the end', async () => {
    const prepare = await buildPrepare()
    const [, a, b, c] = prepare.byte_range
    await expect(
      checkPreparedPdf({ originalPdf: original(), prepare: { ...prepare, byte_range: [1, a, b, c] } }),
    ).rejects.toThrow('ByteRange')
    await expect(
      checkPreparedPdf({ originalPdf: original(), prepare: { ...prepare, byte_range: [0, a, b, c - 1] } }),
    ).rejects.toThrow('ByteRange')
  })

  it('rejects a digest that does not match the signed ranges', async () => {
    const prepare = await buildPrepare()
    await expect(
      checkPreparedPdf({
        originalPdf: original(),
        prepare: { ...prepare, content_digest_hex: '0'.repeat(64) },
      }),
    ).rejects.toThrow('Digest dokumen tidak cocok')
  })

  it('rejects signedAttrs that do not carry the document digest', async () => {
    const prepare = await buildPrepare()
    const forged = new Uint8Array(40).fill(0x31)
    await expect(
      checkPreparedPdf({
        originalPdf: original(),
        prepare: { ...prepare, signed_attrs_b64: toBase64(forged) },
      }),
    ).rejects.toThrow('tidak memuat digest')
  })
})
