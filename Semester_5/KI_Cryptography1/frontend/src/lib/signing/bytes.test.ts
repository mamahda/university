import { describe, expect, it } from 'vitest'
import { concatBytes, fromBase64, fromHex, toBase64, toHex } from './bytes'

describe('signing bytes helpers', () => {
  it('round-trips base64', () => {
    const bytes = new Uint8Array([0, 1, 2, 250, 251, 255])
    expect(toBase64(bytes)).toBe('AAEC+vv/')
    expect(Array.from(fromBase64('AAEC+vv/'))).toEqual(Array.from(bytes))
  })

  it('rejects malformed base64', () => {
    expect(() => fromBase64('***')).toThrow()
  })

  it('round-trips hex and accepts uppercase', () => {
    const bytes = new Uint8Array([0, 15, 16, 255])
    expect(toHex(bytes)).toBe('000f10ff')
    expect(Array.from(fromHex('000F10ff'))).toEqual(Array.from(bytes))
  })

  it('rejects odd-length and non-hex input', () => {
    expect(() => fromHex('abc')).toThrow('Nilai hex tidak valid.')
    expect(() => fromHex('zz')).toThrow('Nilai hex tidak valid.')
  })

  it('concatenates parts in order, including empty ones', () => {
    const joined = concatBytes(new Uint8Array([1, 2]), new Uint8Array(), new Uint8Array([3]))
    expect(Array.from(joined)).toEqual([1, 2, 3])
    expect(concatBytes()).toHaveLength(0)
  })
})
