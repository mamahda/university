import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { describe, expect, it } from 'vitest'
import { computeCountdown } from '@/lib/countdown'
import { DEFAULT_MOCK_SETTINGS, seedMockActiveSession } from '@/mocks/handlers'
import { server } from '@/mocks/server'
import { AppRoutes } from '@/router'
import { useAuthStore } from '@/stores/authStore'
import { renderWithProviders } from '@/test/test-utils'

describe('computeCountdown helper', () => {
  it('calculates remaining days, hours, minutes, and seconds before deadline', () => {
    const nowMs = Date.parse('2026-11-18T10:00:00Z')
    const deadlineIso = '2026-11-20T13:05:09Z'

    const snapshot = computeCountdown(deadlineIso, nowMs)
    expect(snapshot).toEqual({
      expired: false,
      totalRemainingMs: (2 * 86_400 + 3 * 3600 + 5 * 60 + 9) * 1000,
      days: 2,
      hours: 3,
      minutes: 5,
      seconds: 9,
    })
  })

  it('marks countdown as expired with zeroed units once deadline has passed', () => {
    const nowMs = Date.parse('2026-12-10T00:00:00Z')
    const snapshot = computeCountdown('2026-12-05T23:59:00Z', nowMs)

    expect(snapshot).toEqual({
      expired: true,
      totalRemainingMs: 0,
      days: 0,
      hours: 0,
      minutes: 0,
      seconds: 0,
    })
  })

  it('returns null for malformed date strings', () => {
    expect(computeCountdown('bukan-tanggal')).toBeNull()
  })
})

describe('ParticipantDashboardPage', () => {
  it('renders deadline countdowns and lists only what is still missing, per area', async () => {
    const sessionUser = seedMockActiveSession('budi@mahasiswa.ac.id')!
    useAuthStore.getState().setSessionUser(sessionUser)

    renderWithProviders(<AppRoutes />, {
      routerProps: { initialEntries: ['/dashboard'] },
    })

    expect(screen.getByRole('heading', { name: /^Dashboard$/ })).toBeInTheDocument()

    const regCard = await screen.findByTestId('registration-countdown-card')
    const subCard = await screen.findByTestId('submission-countdown-card')
    expect(within(regCard).getByText(/Tenggat Pendaftaran Peserta/i)).toBeInTheDocument()
    expect(within(subCard).getByText(/Tenggat Pengumpulan Karya/i)).toBeInTheDocument()

    expect(await screen.findByTestId('verification-status-badge')).toHaveTextContent(
      'Menunggu verifikasi',
    )
    // Budi: personal complete; team joined but Sari's documents are missing; no team work yet.
    expect(screen.getByTestId('todo-summary')).toHaveTextContent('6 dari 12 langkah selesai')

    const personal = screen.getByTestId('todo-personal')
    expect(within(personal).getByText('Semua sudah dikumpulkan')).toBeInTheDocument()

    const team = screen.getByTestId('todo-team')
    expect(
      within(team).getByText('Semua anggota melengkapi data diri dan dokumen'),
    ).toBeInTheDocument()
    expect(within(team).queryByText('Buat atau gabung tim')).not.toBeInTheDocument()

    const submission = screen.getByTestId('todo-team-submission')
    for (const label of [
      'Unggah proposal PDF',
      'Proposal ditandatangani ketua',
      'Unggah video demo MP4',
      'Simpan link repositori GitHub',
      'Submit final',
    ]) {
      expect(within(submission).getByText(label)).toBeInTheDocument()
    }
    expect(
      within(submission).getByRole('link', { name: /Buka Submission Tim/i }),
    ).toHaveAttribute('href', '/team/submission')

    expect(screen.queryByTestId('rejection-alert')).not.toBeInTheDocument()
    // The work itself lives on its own pages now, not on the dashboard.
    expect(screen.queryByTestId('team-card')).not.toBeInTheDocument()
    expect(screen.queryByRole('heading', { name: /^DOKUMEN$/ })).not.toBeInTheDocument()
  })

  it('displays Tenggat Terlewat badge when competition deadlines are in the past', async () => {
    server.use(
      http.get('*/api/settings', () =>
        HttpResponse.json({
          ...DEFAULT_MOCK_SETTINGS,
          registration_deadline: '2020-01-01T00:00:00+07:00',
          submission_deadline: '2020-01-15T00:00:00+07:00',
        }),
      ),
    )

    const sessionUser = seedMockActiveSession('budi@mahasiswa.ac.id')!
    useAuthStore.getState().setSessionUser(sessionUser)

    renderWithProviders(<AppRoutes />, {
      routerProps: { initialEntries: ['/dashboard'] },
    })

    const regCard = await screen.findByTestId('registration-countdown-card')
    expect(within(regCard).getByText('Tenggat Terlewat')).toBeInTheDocument()
  })

  it('shows the rejection reason and sends the participant to Submission Personal to fix it', async () => {
    const sessionUser = seedMockActiveSession('ditolak@mahasiswa.ac.id')!
    useAuthStore.getState().setSessionUser(sessionUser)

    renderWithProviders(<AppRoutes />, {
      routerProps: { initialEntries: ['/dashboard'] },
    })

    const rejectionAlert = await screen.findByTestId('rejection-alert')
    expect(
      within(rejectionAlert).getByText(/Verifikasi Peserta Ditolak — Perlu Perbaikan/i),
    ).toBeInTheDocument()
    expect(
      within(rejectionAlert).getByText(
        /Scan KTM tidak terbaca, mohon unggah ulang dokumen yang jelas\./i,
      ),
    ).toBeInTheDocument()
    expect(
      within(rejectionAlert).getByRole('link', { name: /Perbaiki di Submission Personal/i }),
    ).toHaveAttribute('href', '/profile')

    expect(await screen.findByTestId('verification-status-badge')).toHaveTextContent('Ditolak')
    expect(
      within(await screen.findByTestId('todo-team')).getByText('Buat atau gabung tim'),
    ).toBeInTheDocument()
  })

  it('surfaces error banner when a dashboard endpoint fails and recovers on retry', async () => {
    const user = userEvent.setup()
    const sessionUser = seedMockActiveSession('budi@mahasiswa.ac.id')!
    useAuthStore.getState().setSessionUser(sessionUser)

    let failing = true
    server.use(
      http.get('*/api/teams/me', () => {
        if (failing) {
          return HttpResponse.json(
            {
              error: {
                code: 'rate_limited',
                message: 'Terlalu banyak permintaan',
                details: {},
              },
            },
            { status: 429 },
          )
        }
        return HttpResponse.json({ team: null }, { status: 200 })
      }),
    )

    renderWithProviders(<AppRoutes />, {
      routerProps: { initialEntries: ['/dashboard'] },
    })

    const errorBanner = await screen.findByTestId('dashboard-error-alert')
    failing = false
    await user.click(within(errorBanner).getByRole('button', { name: /Coba Muat Ulang/i }))

    await waitFor(() => {
      expect(screen.queryByTestId('dashboard-error-alert')).not.toBeInTheDocument()
    })
    expect(within(screen.getByTestId('todo-team')).getByText('Buat atau gabung tim')).toBeInTheDocument()
  })
})
