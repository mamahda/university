import { configure, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { apiClient, fetchApi, uploadFileWithProgress, type ItemMeta } from '../../../api'
import {
  resetMockState,
  seedMockActiveSession,
  setMockRegistrationDeadline,
} from '../../../mocks/handlers'
import { server } from '../../../mocks/server'
import { useAuthStore } from '../../../stores/authStore'
import { renderWithProviders } from '../../../test/test-utils'
import { ProposalSigningPanel } from './ProposalSigningPanel'

const downloads = vi.hoisted(() => ({ files: new Map<string, string>() }))

vi.mock('@/pages/sharing/download', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/pages/sharing/download')>()),
  downloadJson: (filename: string, json: string) => downloads.files.set(filename, json),
}))

// signMessage belongs to member 1 and is still a stub; a fixed-size fake keeps this UI test independent.
vi.mock('@/lib/signing/rsaPkcs1', () => ({
  signMessage: vi.fn(async () => new Uint8Array(256).fill(9)),
}))

const PASSPHRASE = 'frasa-rahasia-panjang'

// Key generation runs PBKDF2 with 600k iterations; give async queries room when workers compete for CPU.
configure({ asyncUtilTimeout: 15_000 })

function signIn(email: string) {
  const user = seedMockActiveSession(email)
  if (!user) {
    throw new Error(`Seeded account missing: ${email}`)
  }
  useAuthStore.getState().setSessionUser(user)
}

async function leaderWithProposal(): Promise<ItemMeta> {
  signIn('terverifikasi@mahasiswa.ac.id')
  await fetchApi('/api/teams', { method: 'POST', body: { name: 'Tim Uji' } })
  const bytes = new TextEncoder().encode('%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n')
  await uploadFileWithProgress(
    '/api/teams/me/proposal',
    new File([bytes], 'proposal.pdf', { type: 'application/pdf' }),
  )
  const { team } = await apiClient.teams.getMine()
  if (!team?.submission.proposal) {
    throw new Error('Proposal was not stored')
  }
  return team.submission.proposal
}

async function registerKey(user: ReturnType<typeof userEvent.setup>) {
  await user.type(await screen.findByTestId('signing-passphrase-input'), PASSPHRASE)
  await user.type(screen.getByTestId('signing-passphrase-confirm-input'), PASSPHRASE)
  await user.click(screen.getByTestId('signing-generate-btn'))
  await user.click(await screen.findByTestId('signing-download-backup-btn'))
  await user.click(screen.getByTestId('signing-backup-saved-checkbox'))
  await user.click(screen.getByTestId('signing-register-btn'))
  await screen.findByTestId('signing-certificate')
}

async function chooseBackup(user: ReturnType<typeof userEvent.setup>, passphrase: string) {
  const backup = downloads.files.get('schematics-signing-key-backup.json') ?? ''
  await user.upload(
    await screen.findByTestId('signing-backup-file-input'),
    new File([backup], 'backup.json', { type: 'application/json' }),
  )
  await user.type(screen.getByTestId('signing-open-passphrase-input'), passphrase)
  await user.click(screen.getByTestId('signing-prepare-btn'))
}

describe('ProposalSigningPanel', () => {
  beforeEach(() => {
    resetMockState()
    downloads.files.clear()
    useAuthStore.getState().clearSession()
    setMockRegistrationDeadline('2099-01-01T00:00:00+07:00')
    URL.createObjectURL = vi.fn(() => 'blob:mock-pdf')
    URL.revokeObjectURL = vi.fn()
  })

  afterEach(() => {
    useAuthStore.getState().clearSession()
  })

  it('tells an unverified participant that signing waits for verification', async () => {
    signIn('sari@mahasiswa.ac.id')
    renderWithProviders(<ProposalSigningPanel proposal={null} />)

    expect(await screen.findByTestId('signing-unverified')).toHaveTextContent(
      'setelah data diverifikasi panitia',
    )
    expect(screen.queryByTestId('signing-generate-btn')).not.toBeInTheDocument()
  })

  it('keeps registration disabled until the backup is downloaded and confirmed', async () => {
    const user = userEvent.setup()
    const proposal = await leaderWithProposal()
    renderWithProviders(<ProposalSigningPanel proposal={proposal} />)

    await user.type(await screen.findByTestId('signing-passphrase-input'), PASSPHRASE)
    await user.type(screen.getByTestId('signing-passphrase-confirm-input'), 'beda-passphrase')
    await user.click(screen.getByTestId('signing-generate-btn'))
    expect(await screen.findByTestId('signing-key-error')).toHaveTextContent('tidak sama')

    await user.clear(screen.getByTestId('signing-passphrase-confirm-input'))
    await user.type(screen.getByTestId('signing-passphrase-confirm-input'), PASSPHRASE)
    await user.click(screen.getByTestId('signing-generate-btn'))
    expect(await screen.findByTestId('signing-register-btn')).toBeDisabled()
    await user.click(screen.getByTestId('signing-backup-saved-checkbox'))
    expect(screen.getByTestId('signing-register-btn')).toBeEnabled()
  }, 30_000)

  it('creates a key, checks the prepared pdf, and signs the proposal', async () => {
    const user = userEvent.setup()
    const proposal = await leaderWithProposal()
    renderWithProviders(<ProposalSigningPanel proposal={proposal} />)

    await registerKey(user)
    expect(screen.getByTestId('signing-certificate')).toHaveTextContent('Nadia Putri')

    await chooseBackup(user, PASSPHRASE)
    expect(await screen.findByTestId('signing-ready')).toBeInTheDocument()
    await user.click(screen.getByTestId('signing-sign-btn'))

    expect(await screen.findByTestId('signing-success')).toBeInTheDocument()
    expect(screen.queryByTestId('signing-ready')).not.toBeInTheDocument()
  }, 60_000)

  it('refuses to sign when the backup passphrase is wrong', async () => {
    const user = userEvent.setup()
    const proposal = await leaderWithProposal()
    renderWithProviders(<ProposalSigningPanel proposal={proposal} />)

    await registerKey(user)
    await chooseBackup(user, 'frasa-yang-salah')

    expect(await screen.findByTestId('signing-prepare-error')).toHaveTextContent(
      'Passphrase salah',
    )
    expect(screen.queryByTestId('signing-ready')).not.toBeInTheDocument()
  }, 60_000)

  it('stops when the server prepares a different pdf than the proposal', async () => {
    const user = userEvent.setup()
    const proposal = await leaderWithProposal()
    server.use(
      http.post('*/api/teams/me/proposal/sign/prepare', () =>
        HttpResponse.json({
          session_id: 'x',
          item_id: proposal.item_id,
          expires_in: 300,
          prepared_pdf_b64: btoa('%PDF-1.4\nDOKUMEN LAIN\n'),
          byte_range: [0, 10, 12, 8],
          content_digest_hex: '0'.repeat(64),
          signed_attrs_b64: btoa('x'),
        }),
      ),
    )
    renderWithProviders(<ProposalSigningPanel proposal={proposal} />)

    await registerKey(user)
    await chooseBackup(user, PASSPHRASE)

    expect(await screen.findByTestId('signing-prepare-error')).toHaveTextContent(
      'berbeda dari proposal',
    )
    expect(screen.queryByTestId('signing-sign-btn')).not.toBeInTheDocument()
  }, 60_000)

  it('revokes the key after confirmation', async () => {
    const user = userEvent.setup()
    const proposal = await leaderWithProposal()
    renderWithProviders(<ProposalSigningPanel proposal={proposal} />)

    await registerKey(user)
    await user.click(screen.getByTestId('signing-revoke-btn'))
    expect(screen.getByTestId('signing-revoke-confirm')).toBeInTheDocument()
    await user.click(screen.getByTestId('signing-revoke-confirm-btn'))

    await waitFor(() => expect(screen.queryByTestId('signing-certificate')).not.toBeInTheDocument())
    expect(await screen.findByTestId('signing-generate-btn')).toBeInTheDocument()
  }, 60_000)
})
