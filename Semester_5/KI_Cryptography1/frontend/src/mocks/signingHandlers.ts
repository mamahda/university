/**
 * Mock of the digital-signature endpoints (PANDUAN_AGENT_ASSIGNMENT_3.md, section 3.11)
 * for standalone frontend development (MSW mode) and tests. Response bodies have the
 * exact contract shapes. Nothing is cryptographically verified here: the mock only
 * checks sizes and formats, and builds a prepared PDF whose digest and signedAttrs
 * satisfy the browser-side WYSIWYS checks.
 */
import { http, HttpResponse } from 'msw'
import type {
  ItemMeta,
  SignatureStatus,
  SigningCertificate,
  SignPrepareResponse,
  Team,
  UserRole,
  Me,
} from '../api'

interface SigningRecord {
  user: Me
}

interface Gate {
  requireRole: (
    role: UserRole,
  ) => { ok: true; record: SigningRecord } | { ok: false; response: Response }
  requireSession: () => SigningRecord | null
  verifyCsrf: (request: Request) => Response | null
  requireSubmissionLeader: (
    request: Request,
  ) => { ok: true; record: SigningRecord; team: Team } | { ok: false; response: Response }
  getItem: (itemId: string) => { meta: ItemMeta; bytes: Uint8Array } | undefined
  saveProposal: (record: SigningRecord, team: Team, bytes: Uint8Array, filename: string) => ItemMeta
}

interface StoredCertificate {
  certificate: SigningCertificate
  userId: string
  revokedAt: string | null
}

interface StoredSignature {
  certificateId: string
  signerUserId: string
  signedAt: string
  signerName: string
}

interface SignSession {
  userId: string
  itemId: string
  prepared: Uint8Array<ArrayBuffer>
  expiresAt: number
}

const SESSION_TTL_SECONDS = 300
const RSA_2048_BYTES = 256
const MAX_VERIFY_BYTES = 10_485_760
const MOCK_SIGNATURE_MARKER = '%mock-signature'

const encoder = new TextEncoder()

const certificates = new Map<string, StoredCertificate>()
const activeCertificateByUser = new Map<string, string>()
const signatures = new Map<string, StoredSignature>()
const signedPdfHashes = new Map<string, string>()
const challenges = new Map<string, { userId: string; expiresAt: number }>()
const sessions = new Map<string, SignSession>()
let counter = 0

export function resetMockSigning(): void {
  certificates.clear()
  activeCertificateByUser.clear()
  signatures.clear()
  signedPdfHashes.clear()
  challenges.clear()
  sessions.clear()
  counter = 0
}

function nextId(prefix: string): string {
  counter += 1
  return `${prefix}-${String(counter).padStart(4, '0')}`
}

function toBase64(bytes: Uint8Array): string {
  let binary = ''
  for (const byte of bytes) {
    binary += String.fromCharCode(byte)
  }
  return btoa(binary)
}

function decodeBase64(value: unknown): Uint8Array | null {
  if (typeof value !== 'string' || value === '') {
    return null
  }
  try {
    return Uint8Array.from(atob(value), (char) => char.charCodeAt(0))
  } catch {
    return null
  }
}

function toHex(bytes: Uint8Array): string {
  return Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('')
}

async function sha256(...parts: Uint8Array[]): Promise<Uint8Array> {
  const total = parts.reduce((sum, part) => sum + part.length, 0)
  const joined = new Uint8Array(total)
  let offset = 0
  for (const part of parts) {
    joined.set(part, offset)
    offset += part.length
  }
  return new Uint8Array(await crypto.subtle.digest('SHA-256', joined))
}

function error(status: number, code: string, message: string): Response {
  return HttpResponse.json({ error: { code, message, details: {} } }, { status })
}

function json(body: object, status = 200): Response {
  return HttpResponse.json(body, { status, headers: { 'Cache-Control': 'no-store' } })
}

function activeCertificate(userId: string): StoredCertificate | null {
  const id = activeCertificateByUser.get(userId)
  return id ? (certificates.get(id) ?? null) : null
}

function unsignedStatus(): SignatureStatus {
  return {
    status: 'unsigned',
    verdict: 'invalid',
    message: 'Dokumen belum ditandatangani.',
    signer: null,
    signing_time: null,
    covers_whole_document: false,
    certificate_registered: false,
    certificate_revoked: false,
    signer_is_team_leader: null,
    server_record: null,
  }
}

function statusForItem(itemId: string): SignatureStatus {
  const record = signatures.get(itemId)
  if (!record) {
    return unsignedStatus()
  }
  const stored = certificates.get(record.certificateId)
  const revoked = stored?.revokedAt != null
  return {
    status: 'valid',
    verdict: revoked ? 'warning' : 'valid',
    message: 'Tanda tangan valid dan dokumen utuh.',
    signer: {
      name: record.signerName,
      user_id: record.signerUserId,
      certificate_serial_hex: stored?.certificate.serial_hex ?? '',
    },
    signing_time: record.signedAt,
    covers_whole_document: true,
    certificate_registered: stored !== undefined,
    certificate_revoked: revoked,
    signer_is_team_leader: true,
    server_record: { signed_at: record.signedAt, signer_user_id: record.signerUserId },
  }
}

/**
 * Appends a signature placeholder to the original PDF (incremental-update style) and
 * returns what the real server returns for prepare: the prepared bytes, the ByteRange,
 * the digest of both ranges, and a DER SET carrying the messageDigest attribute.
 */
async function buildPrepared(original: Uint8Array): Promise<{
  prepared: Uint8Array<ArrayBuffer>
  byteRange: [number, number, number, number]
  digest: Uint8Array
  signedAttrs: Uint8Array
}> {
  const head = encoder.encode(`\n${MOCK_SIGNATURE_MARKER}\n/Contents <`)
  const slot = encoder.encode('0'.repeat(64))
  const tail = encoder.encode('>\n%%EOF\n')
  const prepared = new Uint8Array(original.length + head.length + slot.length + tail.length)
  prepared.set(original, 0)
  prepared.set(head, original.length)
  prepared.set(slot, original.length + head.length)
  prepared.set(tail, original.length + head.length + slot.length)

  const a = original.length + head.length - 1 // index of '<'
  const b = original.length + head.length + slot.length + 1 // index after '>'
  const byteRange: [number, number, number, number] = [0, a, b, prepared.length - b]
  const digest = await sha256(prepared.slice(0, a), prepared.slice(b))

  // SET { SEQUENCE { OID messageDigest, SET { OCTET STRING digest } } }
  const oid = Uint8Array.from([0x06, 0x09, 0x2a, 0x86, 0x48, 0x86, 0xf7, 0x0d, 0x01, 0x09, 0x04])
  const valueSet = Uint8Array.from([0x31, 0x22, 0x04, 0x20, ...digest])
  const sequence = Uint8Array.from([0x30, oid.length + valueSet.length, ...oid, ...valueSet])
  const signedAttrs = Uint8Array.from([0x31, sequence.length, ...sequence])
  return { prepared, byteRange, digest, signedAttrs }
}

export function createSigningHandlers(gate: Gate) {
  return [
    http.get('*/api/signing/ca.crt', () => {
      return new HttpResponse(encoder.encode('mock-root-ca-certificate'), {
        status: 200,
        headers: {
          'Content-Type': 'application/pkix-cert',
          'Content-Disposition': 'attachment; filename="schematics-nic-root-ca.crt"',
          'Cache-Control': 'no-store',
        },
      })
    }),

    http.get('*/api/signing/keys/me', () => {
      const session = gate.requireRole('peserta')
      if (!session.ok) {
        return session.response
      }
      const stored = activeCertificate(session.record.user.id)
      return json({ certificate: stored?.certificate ?? null })
    }),

    http.post('*/api/signing/keys/challenge', ({ request }) => {
      const session = gate.requireRole('peserta')
      if (!session.ok) {
        return session.response
      }
      const csrfError = gate.verifyCsrf(request)
      if (csrfError) {
        return csrfError
      }
      const { user } = session.record
      if (user.verification_status !== 'terverifikasi') {
        return error(409, 'verification_required', 'Data Anda harus diverifikasi panitia terlebih dahulu.')
      }
      if (activeCertificate(user.id)) {
        return error(409, 'key_exists', 'Anda sudah memiliki kunci tanda tangan aktif.')
      }
      const challengeId = nextId('challenge')
      challenges.set(challengeId, {
        userId: user.id,
        expiresAt: Date.now() + SESSION_TTL_SECONDS * 1000,
      })
      return json({
        challenge_id: challengeId,
        challenge_b64: toBase64(crypto.getRandomValues(new Uint8Array(32))),
        expires_in: SESSION_TTL_SECONDS,
      })
    }),

    http.post('*/api/signing/keys', async ({ request }) => {
      const session = gate.requireRole('peserta')
      if (!session.ok) {
        return session.response
      }
      const csrfError = gate.verifyCsrf(request)
      if (csrfError) {
        return csrfError
      }
      const { user } = session.record
      if (user.verification_status !== 'terverifikasi') {
        return error(409, 'verification_required', 'Data Anda harus diverifikasi panitia terlebih dahulu.')
      }
      if (activeCertificate(user.id)) {
        return error(409, 'key_exists', 'Anda sudah memiliki kunci tanda tangan aktif.')
      }

      const body = (await request.json().catch(() => null)) as {
        challenge_id?: unknown
        public_key_spki_b64?: unknown
        pop_signature_b64?: unknown
      } | null
      const challenge = typeof body?.challenge_id === 'string' ? challenges.get(body.challenge_id) : undefined
      if (!challenge || challenge.userId !== user.id || challenge.expiresAt < Date.now()) {
        return error(400, 'challenge_invalid', 'Tantangan tidak valid atau sudah kedaluwarsa.')
      }
      challenges.delete(body?.challenge_id as string)

      const spki = decodeBase64(body?.public_key_spki_b64)
      if (!spki || spki.length < 270) {
        return error(400, 'invalid_public_key', 'Kunci publik tidak valid.')
      }
      const pop = decodeBase64(body?.pop_signature_b64)
      if (!pop || pop.length !== RSA_2048_BYTES) {
        return error(400, 'pop_invalid', 'Bukti kepemilikan kunci tidak valid.')
      }
      if (!user.full_name) {
        return error(409, 'profile_incomplete', 'Lengkapi profil Anda terlebih dahulu.')
      }

      const now = new Date()
      const certificate: SigningCertificate = {
        id: nextId('cert'),
        serial_hex: toHex(crypto.getRandomValues(new Uint8Array(16))),
        subject_cn: user.full_name,
        not_before: new Date(now.getTime() - 5 * 60_000).toISOString(),
        not_after: new Date(now.getTime() + 365 * 86_400_000).toISOString(),
        created_at: now.toISOString(),
        public_key_spki_b64: body?.public_key_spki_b64 as string,
        certificate_der_b64: toBase64(encoder.encode('mock-user-certificate')),
      }
      certificates.set(certificate.id, { certificate, userId: user.id, revokedAt: null })
      activeCertificateByUser.set(user.id, certificate.id)
      return json(certificate, 201)
    }),

    http.delete('*/api/signing/keys/me', ({ request }) => {
      const session = gate.requireRole('peserta')
      if (!session.ok) {
        return session.response
      }
      const csrfError = gate.verifyCsrf(request)
      if (csrfError) {
        return csrfError
      }
      const stored = activeCertificate(session.record.user.id)
      if (!stored) {
        return error(404, 'not_found', 'Tidak ada kunci tanda tangan aktif.')
      }
      stored.revokedAt = new Date().toISOString()
      activeCertificateByUser.delete(session.record.user.id)
      return new HttpResponse(null, { status: 204, headers: { 'Cache-Control': 'no-store' } })
    }),

    http.post('*/api/teams/me/proposal/sign/prepare', async ({ request }) => {
      const gated = gate.requireSubmissionLeader(request)
      if (!gated.ok) {
        return gated.response
      }
      const { record, team } = gated
      const stored = activeCertificate(record.user.id)
      if (!stored) {
        return error(409, 'key_required', 'Buat kunci tanda tangan terlebih dahulu.')
      }
      const proposal = team.submission.proposal
      const item = proposal ? gate.getItem(proposal.item_id) : undefined
      if (!proposal || !item) {
        return error(409, 'proposal_missing', 'Unggah proposal terlebih dahulu.')
      }
      if (signatures.has(proposal.item_id)) {
        return error(409, 'already_signed', 'Proposal ini sudah ditandatangani.')
      }

      const { prepared, byteRange, digest, signedAttrs } = await buildPrepared(item.bytes)
      const sessionId = nextId('sign')
      sessions.set(sessionId, {
        userId: record.user.id,
        itemId: proposal.item_id,
        prepared,
        expiresAt: Date.now() + SESSION_TTL_SECONDS * 1000,
      })
      const body: SignPrepareResponse = {
        session_id: sessionId,
        item_id: proposal.item_id,
        expires_in: SESSION_TTL_SECONDS,
        prepared_pdf_b64: toBase64(prepared),
        byte_range: byteRange,
        content_digest_hex: toHex(digest),
        signed_attrs_b64: toBase64(signedAttrs),
      }
      return json(body)
    }),

    http.post('*/api/teams/me/proposal/sign/complete', async ({ request }) => {
      const gated = gate.requireSubmissionLeader(request)
      if (!gated.ok) {
        return gated.response
      }
      const { record, team } = gated
      const body = (await request.json().catch(() => null)) as {
        session_id?: unknown
        signature_b64?: unknown
      } | null

      const sessionId = typeof body?.session_id === 'string' ? body.session_id : ''
      const signSession = sessions.get(sessionId)
      sessions.delete(sessionId)
      if (!signSession || signSession.userId !== record.user.id || signSession.expiresAt < Date.now()) {
        return error(400, 'session_invalid', 'Sesi tanda tangan tidak valid atau sudah kedaluwarsa.')
      }
      if (team.submission.proposal?.item_id !== signSession.itemId) {
        return error(409, 'proposal_changed', 'Proposal berubah sejak disiapkan. Ulangi penandatanganan.')
      }
      const signature = decodeBase64(body?.signature_b64)
      if (!signature || signature.length !== RSA_2048_BYTES) {
        return error(400, 'signature_invalid', 'Tanda tangan tidak valid.')
      }
      const stored = activeCertificate(record.user.id)
      if (!stored) {
        return error(409, 'key_required', 'Buat kunci tanda tangan terlebih dahulu.')
      }

      const previousName = team.submission.proposal?.original_filename ?? 'proposal.pdf'
      const item = gate.saveProposal(record, team, signSession.prepared, previousName)
      const signedAt = new Date().toISOString()
      signatures.set(item.item_id, {
        certificateId: stored.certificate.id,
        signerUserId: record.user.id,
        signedAt,
        signerName: stored.certificate.subject_cn,
      })
      signedPdfHashes.set(toHex(await sha256(signSession.prepared)), item.item_id)
      return json({ item, signature: statusForItem(item.item_id) })
    }),

    http.get('*/api/items/:itemId/signature', ({ params }) => {
      if (!gate.requireSession()) {
        return error(401, 'unauthenticated', 'Sesi belum aktif atau sudah kedaluwarsa')
      }
      const item = gate.getItem(String(params.itemId))
      if (!item) {
        return error(404, 'not_found', 'File tidak ditemukan atau Anda tidak memiliki hak akses.')
      }
      if (item.meta.content_type !== 'application/pdf') {
        return error(409, 'not_pdf', 'Hanya file PDF yang memiliki tanda tangan.')
      }
      return json(statusForItem(item.meta.item_id))
    }),

    http.post('*/api/signing/verify', async ({ request }) => {
      if (!gate.requireSession()) {
        return error(401, 'unauthenticated', 'Sesi belum aktif atau sudah kedaluwarsa')
      }
      const csrfError = gate.verifyCsrf(request)
      if (csrfError) {
        return csrfError
      }
      let filename = ''
      try {
        filename = decodeURIComponent(request.headers.get('X-Filename') ?? '')
      } catch {
        filename = ''
      }
      if (!filename.toLowerCase().endsWith('.pdf')) {
        return error(415, 'unsupported_type', 'Hanya file PDF yang dapat diverifikasi.')
      }
      const bytes = new Uint8Array(await request.arrayBuffer())
      if (bytes.length === 0) {
        return error(400, 'validation_error', 'File kosong.')
      }
      if (bytes.length > MAX_VERIFY_BYTES) {
        return error(413, 'too_large', 'Ukuran PDF melebihi batas 10 MB.')
      }

      const signedItemId = signedPdfHashes.get(toHex(await sha256(bytes)))
      if (signedItemId) {
        return json(statusForItem(signedItemId))
      }
      if (new TextDecoder().decode(bytes).includes(MOCK_SIGNATURE_MARKER)) {
        return json({
          ...unsignedStatus(),
          status: 'digest_mismatch',
          message: 'Isi dokumen berubah setelah ditandatangani.',
        })
      }
      return json(unsignedStatus())
    }),
  ]
}
