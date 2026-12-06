// Kontrak tipe Assignment 3 (Bagian 3.13 panduan). Dibekukan: ubah hanya lewat Bagian 10.
import type { ItemMeta } from './types'

export type SignatureStatusCode =
  | 'valid' | 'unsigned' | 'malformed' | 'digest_mismatch'
  | 'invalid_signature' | 'untrusted_certificate' | 'modified_after_signing'
export type SignatureVerdict = 'valid' | 'warning' | 'invalid'

export interface SigningCertificate {
  id: string; serial_hex: string; subject_cn: string
  not_before: string; not_after: string; created_at: string
  public_key_spki_b64: string; certificate_der_b64: string
}
export interface SigningKeyResponse { certificate: SigningCertificate | null }
export interface SigningChallenge { challenge_id: string; challenge_b64: string; expires_in: number }
export interface RegisterSigningKeyBody {
  challenge_id: string; public_key_spki_b64: string; pop_signature_b64: string
}
export interface SignPrepareResponse {
  session_id: string; item_id: string; expires_in: number
  prepared_pdf_b64: string; byte_range: [number, number, number, number]
  content_digest_hex: string; signed_attrs_b64: string
}
export interface SignCompleteBody { session_id: string; signature_b64: string }
export interface SignatureStatus {
  status: SignatureStatusCode; verdict: SignatureVerdict; message: string
  signer: { name: string; user_id: string | null; certificate_serial_hex: string } | null
  signing_time: string | null; covers_whole_document: boolean
  certificate_registered: boolean; certificate_revoked: boolean
  signer_is_team_leader: boolean | null
  server_record: { signed_at: string; signer_user_id: string } | null
}
export interface SignCompleteResponse { item: ItemMeta; signature: SignatureStatus }
export const POP_PREFIX = 'schematics-signing-pop-v1'
export const SIGNING_BACKUP_FORMAT = 'schematics-signing-key-v1'
export const CA_CERT_PATH = '/api/signing/ca.crt'
