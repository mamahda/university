import { beforeEach, describe, expect, it } from 'vitest'
import { fetchApi, signingApi, uploadFileWithProgress } from '../api'
import { toBase64 } from '../lib/signing/bytes'
import { resetMockState, seedMockActiveSession, setMockRegistrationDeadline } from './handlers'

const filled = (length: number) => toBase64(new Uint8Array(length).fill(7))

function pdfFile(): File {
  const bytes = new TextEncoder().encode('%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n')
  return new File([bytes], 'proposal.pdf', { type: 'application/pdf' })
}

describe('signing mock handlers', () => {
  beforeEach(() => {
    resetMockState()
    setMockRegistrationDeadline('2099-01-01T00:00:00+07:00')
  })

  it('refuses a key to a participant that is not verified yet', async () => {
    seedMockActiveSession('sari@mahasiswa.ac.id')
    await expect(signingApi.createChallenge()).rejects.toMatchObject({
      code: 'verification_required',
    })
  })

  it('registers a key, signs the proposal, and reports the status', async () => {
    seedMockActiveSession('terverifikasi@mahasiswa.ac.id')
    await fetchApi('/api/teams', { method: 'POST', body: { name: 'Tim Uji' } })
    await uploadFileWithProgress('/api/teams/me/proposal', pdfFile())

    expect((await signingApi.getMyKey()).certificate).toBeNull()
    const challenge = await signingApi.createChallenge()
    const certificate = await signingApi.registerKey({
      challenge_id: challenge.challenge_id,
      public_key_spki_b64: filled(294),
      pop_signature_b64: filled(256),
    })
    expect(certificate.subject_cn).toBe('Nadia Putri')
    await expect(signingApi.createChallenge()).rejects.toMatchObject({ code: 'key_exists' })

    const prepared = await signingApi.prepareProposalSign()
    expect(prepared.byte_range[0]).toBe(0)
    expect(prepared.content_digest_hex).toHaveLength(64)

    const signature = { session_id: prepared.session_id, signature_b64: filled(256) }
    const done = await signingApi.completeProposalSign(signature)
    expect(done.signature).toMatchObject({ status: 'valid', verdict: 'valid' })
    await expect(signingApi.completeProposalSign(signature)).rejects.toMatchObject({
      code: 'session_invalid',
    })
    await expect(signingApi.prepareProposalSign()).rejects.toMatchObject({
      code: 'already_signed',
    })
    expect((await signingApi.getItemSignature(done.item.item_id)).status).toBe('valid')
  })

  it('turns the chip yellow after the key is revoked', async () => {
    seedMockActiveSession('terverifikasi@mahasiswa.ac.id')
    await fetchApi('/api/teams', { method: 'POST', body: { name: 'Tim Uji' } })
    await uploadFileWithProgress('/api/teams/me/proposal', pdfFile())
    const challenge = await signingApi.createChallenge()
    await signingApi.registerKey({
      challenge_id: challenge.challenge_id,
      public_key_spki_b64: filled(294),
      pop_signature_b64: filled(256),
    })
    const prepared = await signingApi.prepareProposalSign()
    const done = await signingApi.completeProposalSign({
      session_id: prepared.session_id,
      signature_b64: filled(256),
    })

    await signingApi.revokeKey()
    expect(await signingApi.getItemSignature(done.item.item_id)).toMatchObject({
      verdict: 'warning',
      certificate_revoked: true,
    })
    await expect(signingApi.revokeKey()).rejects.toMatchObject({ code: 'not_found' })
  })

  it('verifies an uploaded pdf and reports unsigned for an unknown one', async () => {
    seedMockActiveSession('terverifikasi@mahasiswa.ac.id')
    expect(await signingApi.verifyPdf(pdfFile())).toMatchObject({
      status: 'unsigned',
      verdict: 'invalid',
    })
  })
})
