import { fetchApi, uploadFileWithProgress } from './http'
import type {
  RegisterSigningKeyBody,
  SignatureStatus,
  SignCompleteBody,
  SignCompleteResponse,
  SigningCertificate,
  SigningChallenge,
  SigningKeyResponse,
  SignPrepareResponse,
} from './signingTypes'

const BASE = '/api/signing'

export const signingApi = {
  getMyKey(signal?: AbortSignal): Promise<SigningKeyResponse> {
    return fetchApi<SigningKeyResponse>(`${BASE}/keys/me`, { signal })
  },

  createChallenge(): Promise<SigningChallenge> {
    return fetchApi<SigningChallenge>(`${BASE}/keys/challenge`, { method: 'POST', body: {} })
  },

  registerKey(body: RegisterSigningKeyBody): Promise<SigningCertificate> {
    return fetchApi<SigningCertificate>(`${BASE}/keys`, { method: 'POST', body })
  },

  revokeKey(): Promise<void> {
    return fetchApi<void>(`${BASE}/keys/me`, { method: 'DELETE' })
  },

  prepareProposalSign(): Promise<SignPrepareResponse> {
    return fetchApi<SignPrepareResponse>('/api/teams/me/proposal/sign/prepare', {
      method: 'POST',
      body: {},
    })
  },

  completeProposalSign(body: SignCompleteBody): Promise<SignCompleteResponse> {
    return fetchApi<SignCompleteResponse>('/api/teams/me/proposal/sign/complete', {
      method: 'POST',
      body,
    })
  },

  getItemSignature(itemId: string, signal?: AbortSignal): Promise<SignatureStatus> {
    return fetchApi<SignatureStatus>(`/api/items/${encodeURIComponent(itemId)}/signature`, {
      signal,
    })
  },

  verifyPdf(file: File): Promise<SignatureStatus> {
    return uploadFileWithProgress<SignatureStatus>(`${BASE}/verify`, file)
  },
}
