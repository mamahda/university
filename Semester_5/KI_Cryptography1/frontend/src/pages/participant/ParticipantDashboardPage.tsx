import { useQuery } from '@tanstack/react-query'
import {
  AlertCircle,
  ArrowRight,
  Check,
  Clock,
  Minus,
  RefreshCw,
  XCircle,
} from 'lucide-react'
import { Link } from 'react-router-dom'
import { apiClient, type VerificationStatus } from '@/api'
import {
  computeCountdown,
  formatDeadlineDisplay,
  useLiveNow,
} from '@/lib/countdown'
import { useAuthStore } from '@/stores/authStore'
import { VerificationStatusChip } from '@/components/ui/VerificationStatusChip'
import {
  BTN_PRIMARY,
  BTN_SECONDARY,
  CARD,
  FOCUS,
  PAGE_TITLE,
  SECTION_HEADING,
} from '@/components/ui/tokens'

/**
 * The participant's home answers one question: what is still missing? Each area
 * (personal, team, team submission) lists only its open items and links to the page
 * where they are done; the work itself lives on those pages.
 */

interface TodoItem {
  label: string
  done: boolean
}

interface TodoGroup {
  key: string
  title: string
  to: string
  items: TodoItem[]
  note?: string
}

interface DeadlineRowProps {
  testId: string
  title: string
  subtitle: string
  deadlineIso: string | null
  nowMs: number
}

/** One deadline in the header's timeline: its name, date, state and live clock. */
function DeadlineRow({ testId, title, subtitle, deadlineIso, nowMs }: DeadlineRowProps) {
  const snapshot = deadlineIso ? computeCountdown(deadlineIso, nowMs) : null
  const formattedDate = deadlineIso ? formatDeadlineDisplay(deadlineIso) : 'Belum ditetapkan'

  return (
    <li data-testid={testId} className="py-3 first:pt-0 last:pb-0">
      <div className="flex flex-wrap items-start justify-between gap-x-3 gap-y-1">
        <div className="min-w-0">
          <p className="flex items-center gap-1.5 text-xs font-medium text-ink-3">
            <Clock className="h-3.5 w-3.5" aria-hidden="true" />
            {subtitle}
          </p>
          <h3 className="mt-0.5 text-sm font-semibold text-white">{title}</h3>
        </div>

        {snapshot && (
          <span
            className={`shrink-0 rounded-full border px-2.5 py-0.5 text-xs font-semibold ${
              snapshot.expired
                ? 'border-rose-500/40 bg-rose-950/50 text-rose-200'
                : 'border-emerald-500/40 bg-emerald-950/50 text-emerald-200'
            }`}
          >
            {snapshot.expired ? 'Tenggat Terlewat' : 'Aktif'}
          </span>
        )}
      </div>

      {snapshot ? (
        <div className="mt-2 flex flex-wrap items-baseline gap-x-4 gap-y-1">
          <p className="text-lg font-semibold text-white tabular-nums">
            {[
              [snapshot.days, 'h'],
              [snapshot.hours, 'j'],
              [snapshot.minutes, 'm'],
              [snapshot.seconds, 'd'],
            ]
              .map(([value, unit]) => `${String(value).padStart(2, '0')}${unit}`)
              .join(' ')}
          </p>
          <p className="text-xs text-ink-3">
            Batas akhir: <span className="text-ink-2">{formattedDate}</span>
          </p>
        </div>
      ) : (
        <p className="mt-2 text-sm text-ink-3">Format waktu tenggat tidak valid.</p>
      )}
    </li>
  )
}

/** One area of the checklist: its open items, or a single line saying it is done. */
function TodoColumn({ group }: { group: TodoGroup }) {
  const missing = group.items.filter((item) => !item.done)

  return (
    <div data-testid={`todo-${group.key}`} className="flex flex-col p-5">
      <div className="flex items-baseline justify-between gap-2">
        <h3 className="text-base font-semibold text-white">{group.title}</h3>
        <span className="shrink-0 text-xs text-ink-3 tabular-nums">
          {group.items.length - missing.length}/{group.items.length} selesai
        </span>
      </div>

      {missing.length === 0 ? (
        <p className="mt-3 flex items-center gap-1.5 text-sm text-emerald-200">
          <Check className="h-4 w-4 shrink-0" aria-hidden="true" />
          Semua sudah dikumpulkan
        </p>
      ) : (
        <ul className="mt-3 space-y-2">
          {missing.map((item) => (
            <li key={item.label} className="flex items-start gap-2 text-sm text-ink-2">
              <Minus className="mt-1 h-3.5 w-3.5 shrink-0 text-amber-300" aria-hidden="true" />
              <span>{item.label}</span>
            </li>
          ))}
        </ul>
      )}

      {group.note && <p className="mt-2 text-xs text-ink-3">{group.note}</p>}

      <Link
        to={group.to}
        className={`mt-auto inline-flex items-center gap-1.5 self-start rounded-lg pt-4 text-sm font-semibold text-sky transition hover:text-sky-soft ${FOCUS}`}
      >
        Buka {group.title}
        <ArrowRight className="h-4 w-4" aria-hidden="true" />
      </Link>
    </div>
  )
}

export function ParticipantDashboardPage() {
  const user = useAuthStore((state) => state.user)
  const nowMs = useLiveNow(1000)

  const settingsQuery = useQuery({
    queryKey: ['settings'],
    queryFn: ({ signal }) => apiClient.public.getSettings(signal),
  })

  const profileQuery = useQuery({
    queryKey: ['profile'],
    queryFn: ({ signal }) => apiClient.profile.get(signal),
  })

  const documentsQuery = useQuery({
    queryKey: ['documents'],
    queryFn: ({ signal }) => apiClient.documents.list(signal),
  })

  const teamQuery = useQuery({
    queryKey: ['teams', 'me'],
    queryFn: ({ signal }) => apiClient.teams.getMine(signal),
  })

  const isInitialLoading =
    settingsQuery.isLoading ||
    profileQuery.isLoading ||
    documentsQuery.isLoading ||
    teamQuery.isLoading

  // A refetch of already-cached data leaves `isLoading` false, so the refresh
  // button needs `isFetching` to acknowledge the click at all.
  const isRefreshing =
    settingsQuery.isFetching ||
    profileQuery.isFetching ||
    documentsQuery.isFetching ||
    teamQuery.isFetching

  const hasQueryError =
    settingsQuery.isError ||
    profileQuery.isError ||
    documentsQuery.isError ||
    teamQuery.isError

  function handleRetryAll() {
    void settingsQuery.refetch()
    void profileQuery.refetch()
    void documentsQuery.refetch()
    void teamQuery.refetch()
  }

  const profile = profileQuery.data
  const documents = documentsQuery.data
  const team = teamQuery.data?.team ?? null
  const settings = settingsQuery.data

  const verificationStatus: VerificationStatus =
    profile?.verification_status ?? user?.verification_status ?? 'belum_lengkap'

  const rejectionNote =
    profile?.verification_note ?? user?.verification_note ?? null

  const isTeamLeader = Boolean(team && user && team.leader_id === user.id)
  const finalizeMissing = team?.finalize_missing ?? []

  const groups: TodoGroup[] = [
    {
      key: 'personal',
      title: 'Submission Personal',
      to: '/profile',
      items: [
        { label: 'Lengkapi data diri (7 field)', done: Boolean(profile?.profile_complete) },
        { label: 'Unggah scan KTP', done: Boolean(documents?.ktp) },
        { label: 'Unggah scan KTM / KRSM', done: Boolean(documents?.ktm) },
        { label: 'Unggah bukti twibbon', done: Boolean(documents?.twibbon) },
      ],
    },
    {
      key: 'team',
      title: 'Tim',
      to: '/team',
      items: [
        { label: 'Buat atau gabung tim', done: Boolean(team) },
        {
          label: `Ajak anggota sampai minimal ${settings?.min_team_size ?? 2} orang`,
          done: Boolean(team) && !finalizeMissing.includes('min_members'),
        },
        {
          label: 'Semua anggota melengkapi data diri dan dokumen',
          done: Boolean(team) && !finalizeMissing.includes('members_incomplete'),
        },
      ],
    },
    {
      key: 'team-submission',
      title: 'Submission Tim',
      to: '/team/submission',
      note: team && !isTeamLeader ? 'Diunggah oleh ketua tim.' : undefined,
      items: [
        { label: 'Unggah proposal PDF', done: Boolean(team?.submission.proposal) },
        {
          label: 'Proposal ditandatangani ketua',
          done: Boolean(team?.submission.proposal) && !finalizeMissing.includes('proposal_unsigned'),
        },
        { label: 'Unggah video demo MP4', done: Boolean(team?.submission.video) },
        { label: 'Simpan link repositori GitHub', done: Boolean(team?.submission.repo_url) },
        { label: 'Submit final', done: team?.status === 'final' },
      ],
    },
  ]

  const allItems = groups.flatMap((group) => group.items)
  const doneCount = allItems.filter((item) => item.done).length

  return (
    <div className="space-y-6">
      <section
        data-testid="dashboard-hero"
        className={`relative overflow-hidden ${CARD} p-6 sm:p-8`}
      >
        <div className="flex flex-wrap items-start justify-between gap-6">
          <div className="min-w-0 max-w-xl">
            <h1 className={PAGE_TITLE}>Dashboard</h1>
            <p className="mt-2 text-sm leading-relaxed text-ink-2">
              Selamat datang,{' '}
              <span className="font-semibold text-white">
                {profile?.full_name || user?.full_name || user?.email || 'Peserta'}
              </span>
            </p>
          </div>

          <button
            type="button"
            onClick={handleRetryAll}
            disabled={isInitialLoading}
            aria-busy={isRefreshing}
            className={BTN_SECONDARY}
          >
            <RefreshCw
              className={`h-4 w-4 ${isRefreshing ? 'motion-safe:animate-spin' : ''}`}
              aria-hidden="true"
            />
            Segarkan Status
          </button>
        </div>

      </section>

      {verificationStatus === 'ditolak' && (
        <section
          role="alert"
          data-testid="rejection-alert"
          className="rounded-2xl border border-rose-400/40 bg-rose-500/10 p-5 text-rose-100"
        >
          <div className="flex items-start gap-3">
            <XCircle className="mt-0.5 h-5 w-5 shrink-0 text-rose-400" aria-hidden="true" />
            <div className="flex-1">
              <h2 className="text-base font-semibold text-white">
                Verifikasi Peserta Ditolak — Perlu Perbaikan
              </h2>
              <p className="mt-1.5 text-sm text-rose-200">
                {rejectionNote
                  ? `Catatan Superadmin: "${rejectionNote}"`
                  : 'Panitia menolak dokumen atau data diri Anda. Silakan periksa kembali profil dan unggah ulang dokumen identitas yang jelas.'}
              </p>
              <p className="mt-1.5 text-sm text-rose-200/90">
                Selama tenggat pendaftaran belum terlewat, mengunggah ulang dokumen atau
                memperbaiki profil akan mengembalikan status Anda ke{' '}
                <strong className="font-semibold text-white">Menunggu Verifikasi</strong>.
              </p>
              <Link to="/profile" className={`mt-4 ${BTN_PRIMARY}`}>
                Perbaiki di Submission Personal
                <ArrowRight className="h-4 w-4" aria-hidden="true" />
              </Link>
            </div>
          </div>
        </section>
      )}

      {hasQueryError && (
        <section
          role="alert"
          data-testid="dashboard-error-alert"
          className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-500/40 bg-amber-950/40 px-5 py-4 text-sm text-amber-200"
        >
          <div className="flex items-center gap-2.5">
            <AlertCircle className="h-4 w-4 shrink-0 text-amber-400" aria-hidden="true" />
            <span>Sebagian data dashboard gagal dimuat dari server.</span>
          </div>
          <button
            type="button"
            onClick={handleRetryAll}
            className={`inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-amber-400/40 bg-well px-3.5 py-2 text-sm font-semibold text-amber-100 transition hover:bg-amber-950 ${FOCUS}`}
          >
            <RefreshCw
              className={`h-4 w-4 ${isRefreshing ? 'motion-safe:animate-spin' : ''}`}
              aria-hidden="true"
            />
            Coba Muat Ulang
          </button>
        </section>
      )}

      {isInitialLoading ? (
        <div
          role="status"
          data-testid="dashboard-loading"
          className={`flex items-center justify-center gap-2.5 ${CARD} p-6 text-sm text-ink-2`}
        >
          <RefreshCw
            className="h-4 w-4 shrink-0 text-ink-3 motion-safe:animate-spin"
            aria-hidden="true"
          />
          Memuat apa saja yang belum dikumpulkan...
        </div>
      ) : (
        <section
          data-testid="todo-card"
          aria-labelledby="todo-heading"
          className={CARD}
        >
          <div className="flex flex-wrap items-center justify-between gap-3 border-b border-edge-soft px-5 py-4">
            <div>
              <h2 id="todo-heading" className="text-lg font-semibold text-white">
                Yang belum dikumpulkan
              </h2>
              <p data-testid="todo-summary" className="mt-0.5 text-sm text-ink-3 tabular-nums">
                {doneCount === allItems.length
                  ? 'Semua berkas sudah dikumpulkan.'
                  : `${doneCount} dari ${allItems.length} langkah selesai`}
              </p>
            </div>
            <VerificationStatusChip
              status={verificationStatus}
              testId="verification-status-badge"
            />
          </div>

          <div className="grid divide-y divide-edge-soft lg:grid-cols-3 lg:divide-x lg:divide-y-0">
            {groups.map((group) => (
              <TodoColumn key={group.key} group={group} />
            ))}
          </div>
        </section>
      )}

      {settings && (
        <section
          aria-labelledby="timeline-heading"
          className={`${CARD} p-6`}
        >
          <h2 id="timeline-heading" className={SECTION_HEADING}>
            Timeline
          </h2>
          <ul className="mt-3 divide-y divide-edge-soft">
            <DeadlineRow
              testId="registration-countdown-card"
              subtitle="Pendaftaran & Dokumen"
              title="Tenggat Pendaftaran Peserta"
              deadlineIso={settings.registration_deadline}
              nowMs={nowMs}
            />
            <DeadlineRow
              testId="submission-countdown-card"
              subtitle="Proposal, Video & Finalisasi"
              title="Tenggat Pengumpulan Karya"
              deadlineIso={settings.submission_deadline}
              nowMs={nowMs}
            />
          </ul>
        </section>
      )}

      <section
        data-testid="announcement-card"
        aria-labelledby="announcement-heading"
        className={`${CARD} p-6 text-center`}
      >
        <h2 id="announcement-heading" className="text-lg font-bold text-sky">
          Pengumuman
        </h2>
        <p className="mt-2 text-sm text-ink-2">
          {settings
            ? 'Belum ada pengumuman baru dari panitia.'
            : 'Pengumuman panitia akan tampil di sini.'}
        </p>
      </section>
    </div>
  )
}
