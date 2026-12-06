import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it } from 'vitest'
import { resetMockState, seedMockActiveSession } from '../../mocks/handlers'
import { AppRoutes } from '../../router'
import { useAuthStore } from '../../stores/authStore'
import { renderWithProviders } from '../../test/test-utils'

function signInAs(email: string) {
  const user = seedMockActiveSession(email)
  if (!user) {
    throw new Error(`Seeded account missing: ${email}`)
  }
  useAuthStore.getState().setSessionUser(user)
}

function pdfFile(name = 'dokumen.pdf'): File {
  const bytes = new TextEncoder().encode('%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n')
  return new File([bytes], name, { type: 'application/pdf' })
}

function renderPage() {
  return renderWithProviders(<AppRoutes />, { routerProps: { initialEntries: ['/verify-pdf'] } })
}

describe('VerifyPdfPage', () => {
  beforeEach(() => {
    resetMockState()
    useAuthStore.getState().clearSession()
  })

  it.each([
    ['terverifikasi@mahasiswa.ac.id'],
    ['juri1@panitia.id'],
    ['admin@panitia.id'],
  ])('is reachable by %s', async (email) => {
    signInAs(email)
    renderPage()
    expect(await screen.findByTestId('verify-pdf-page')).toBeInTheDocument()
  })

  it('reports an unsigned pdf and keeps the file unsent until chosen', async () => {
    const user = userEvent.setup()
    signInAs('terverifikasi@mahasiswa.ac.id')
    renderPage()

    expect(await screen.findByTestId('verify-pdf-btn')).toBeDisabled()
    await user.upload(screen.getByTestId('verify-pdf-input'), pdfFile())
    await user.click(screen.getByTestId('verify-pdf-btn'))

    const result = await screen.findByTestId('verify-pdf-result')
    expect(result).toHaveTextContent('Belum ditandatangani')
    expect(result).toHaveTextContent('Dokumen belum ditandatangani.')
  })

  it('rejects a file that is not a pdf before sending it', async () => {
    const user = userEvent.setup({ applyAccept: false })
    signInAs('terverifikasi@mahasiswa.ac.id')
    renderPage()

    await user.upload(
      await screen.findByTestId('verify-pdf-input'),
      new File(['x'], 'catatan.txt', { type: 'text/plain' }),
    )

    expect(await screen.findByTestId('verify-pdf-file-error')).toHaveTextContent('.pdf')
    expect(screen.getByTestId('verify-pdf-btn')).toBeDisabled()
  })

  it('offers the CA certificate download with the Adobe import steps', async () => {
    signInAs('terverifikasi@mahasiswa.ac.id')
    renderPage()

    expect(await screen.findByTestId('verify-ca-link')).toHaveAttribute(
      'href',
      '/api/signing/ca.crt',
    )
    expect(screen.getByText(/Use this certificate as a trusted root/)).toBeInTheDocument()
  })
})
