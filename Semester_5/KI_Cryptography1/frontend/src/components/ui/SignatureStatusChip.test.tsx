import { screen } from '@testing-library/react'
import { http, HttpResponse } from 'msw'
import { beforeEach, describe, expect, it } from 'vitest'
import type { SignatureStatus } from '../../api'
import { resetMockState } from '../../mocks/handlers'
import { server } from '../../mocks/server'
import { renderWithProviders } from '../../test/test-utils'
import { SignatureStatusChip } from './SignatureStatusChip'

const ITEM_ID = '5a1b2c3d-4e5f-4a6b-8c7d-9e0f1a2b3c4d'

const VALID: SignatureStatus = {
  status: 'valid',
  verdict: 'valid',
  message: 'Tanda tangan valid dan dokumen utuh.',
  signer: { name: 'Budi Santoso', user_id: 'u1', certificate_serial_hex: 'ab12' },
  signing_time: '2026-12-01T10:00:00Z',
  covers_whole_document: true,
  certificate_registered: true,
  certificate_revoked: false,
  signer_is_team_leader: true,
  server_record: { signed_at: '2026-12-01T10:00:01Z', signer_user_id: 'u1' },
}

function serveStatus(status: SignatureStatus) {
  server.use(http.get('*/api/items/:itemId/signature', () => HttpResponse.json(status)))
}

describe('SignatureStatusChip', () => {
  beforeEach(() => resetMockState())

  it('shows a valid signature with the signer', async () => {
    serveStatus(VALID)
    renderWithProviders(<SignatureStatusChip itemId={ITEM_ID} />)

    const chip = await screen.findByTestId('signature-chip')
    expect(chip).toHaveAttribute('data-verdict', 'valid')
    expect(chip).toHaveTextContent('Tanda tangan valid')
    expect(chip).toHaveTextContent('Budi Santoso')
  })

  it('warns and lists why when the certificate was revoked or the signer is not the leader', async () => {
    serveStatus({
      ...VALID,
      verdict: 'warning',
      certificate_revoked: true,
      signer_is_team_leader: false,
    })
    renderWithProviders(<SignatureStatusChip itemId={ITEM_ID} />)

    const chip = await screen.findByTestId('signature-chip')
    expect(chip).toHaveAttribute('data-verdict', 'warning')
    expect(chip).toHaveTextContent('Sertifikat penanda tangan sudah dicabut.')
    expect(chip).toHaveTextContent('Penanda tangan bukan ketua tim.')
  })

  it('marks a document changed after signing as invalid', async () => {
    serveStatus({
      ...VALID,
      status: 'digest_mismatch',
      verdict: 'invalid',
      message: 'Isi dokumen berubah setelah ditandatangani.',
    })
    renderWithProviders(<SignatureStatusChip itemId={ITEM_ID} />)

    const chip = await screen.findByTestId('signature-chip')
    expect(chip).toHaveAttribute('data-verdict', 'invalid')
    expect(chip).toHaveTextContent('Tanda tangan tidak valid')
    expect(chip).toHaveTextContent('Isi dokumen berubah setelah ditandatangani.')
  })

  it('says plainly when the document is not signed yet', async () => {
    serveStatus({
      ...VALID,
      status: 'unsigned',
      verdict: 'invalid',
      message: 'Dokumen belum ditandatangani.',
      signer: null,
      signing_time: null,
    })
    renderWithProviders(<SignatureStatusChip itemId={ITEM_ID} />)

    expect(await screen.findByTestId('signature-chip')).toHaveTextContent('Belum ditandatangani')
  })

  it('degrades to a note when the status cannot be loaded', async () => {
    server.use(
      http.get('*/api/items/:itemId/signature', () =>
        HttpResponse.json(
          { error: { code: 'not_found', message: 'tidak ada', details: {} } },
          { status: 404 },
        ),
      ),
    )
    renderWithProviders(<SignatureStatusChip itemId={ITEM_ID} />)

    expect(await screen.findByTestId('signature-chip-error')).toBeInTheDocument()
  })
})
