import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import {
  AlertCircle,
  Check,
  FileText,
  GitBranch,
  ListChecks,
  Lock,
  RefreshCw,
  Send,
  Upload,
} from 'lucide-react'
import { useRef, useState, type ChangeEvent, type FormEvent } from 'react'
import { Link } from 'react-router-dom'
import { apiClient, isApiClientError, type FinalizeMissingItem, type Team } from '@/api'
import { formatBytes, PROPOSAL_MAX_BYTES, validateProposalFile } from '@/lib/fileValidation'
import { validateRepoUrl } from '@/lib/teamValidation'
import { useAuthStore } from '@/stores/authStore'
import { SignatureStatusChip } from '@/components/ui/SignatureStatusChip'
import { SECTION_HEADING } from '@/components/ui/tokens'
import { ProposalSigningPanel } from '@/pages/participant/sections/ProposalSigningPanel'
import { VideoSection } from '@/pages/participant/sections/VideoSection'

const TEAM_STATUS_COPY: Record<Team['status'], { label: string; className: string }> = {
  draft: {
    label: 'Draft',
    className: 'border-amber-500/30 bg-amber-950/30 text-amber-200',
  },
  final: {
    label: 'Final (Terkunci)',
    className: 'border-emerald-500/30 bg-emerald-950/30 text-emerald-200',
  },
}

const FINALIZE_MISSING_LABELS: Record<FinalizeMissingItem, string> = {
  proposal: 'Proposal PDF belum diunggah',
  video: 'Video Demo MP4 belum diunggah',
  repo_url: 'URL Repositori GitHub belum disimpan',
  min_members: 'Jumlah anggota tim belum mencapai batas minimum',
  members_incomplete: 'Masih ada anggota yang belum melengkapi profil/dokumen',
  proposal_unsigned: 'Proposal belum ditandatangani ketua',
}

function describeError(error: unknown, fallback: string): string {
  return isApiClientError(error) ? error.message : fallback
}

/**
 * The team's work in the order it is handed in: proposal, repository, video, then the
 * final submit. Every member sees the state; only the leader gets the controls.
 */
export function TeamSubmissionSection() {
  const queryClient = useQueryClient()
  const currentUserId = useAuthStore((state) => state.user?.id ?? null)

  const [actionError, setActionError] = useState<string | null>(null)
  const proposalInputRef = useRef<HTMLInputElement>(null)
  const [proposalError, setProposalError] = useState<string | null>(null)
  const [proposalPercent, setProposalPercent] = useState<number | null>(null)
  const [repoUrl, setRepoUrl] = useState('')
  const [repoError, setRepoError] = useState<string | null>(null)
  const [finalizeOpen, setFinalizeOpen] = useState(false)

  const teamQuery = useQuery({
    queryKey: ['teams', 'me'],
    queryFn: ({ signal }) => apiClient.teams.getMine(signal),
  })

  const team = teamQuery.data?.team ?? null
  const isLeader = Boolean(team && currentUserId && team.leader_id === currentUserId)
  const isLocked = team?.status === 'final'
  const canEdit = isLeader && !isLocked

  function applyTeam(next: Team | null) {
    queryClient.setQueryData(['teams', 'me'], { team: next })
    setActionError(null)
  }

  const proposalMutation = useMutation({
    mutationFn: (file: File) =>
      apiClient.teams.uploadProposal(file, {
        filename: file.name,
        onProgress: (progress) => setProposalPercent(progress.percent),
      }),
    onSuccess: (uploaded) => {
      setProposalPercent(null)
      if (team) {
        applyTeam({ ...team, submission: { ...team.submission, proposal: uploaded } })
      }
      void queryClient.invalidateQueries({ queryKey: ['teams', 'me'] })
    },
    onError: (error) => {
      setProposalPercent(null)
      setProposalError(describeError(error, 'Proposal gagal diunggah.'))
    },
  })

  const repoMutation = useMutation({
    mutationFn: (url: string) => apiClient.teams.updateRepo({ repo_url: url }),
    onSuccess: ({ repo_url }) => {
      setRepoUrl('')
      if (team) {
        applyTeam({ ...team, submission: { ...team.submission, repo_url } })
      }
      void queryClient.invalidateQueries({ queryKey: ['teams', 'me'] })
    },
    onError: (error) => {
      setRepoError(describeError(error, 'Link repositori gagal disimpan.'))
    },
  })

  const finalizeMutation = useMutation({
    mutationFn: () => apiClient.teams.finalize({ confirm: true }),
    onSuccess: ({ team: finalized }) => {
      setFinalizeOpen(false)
      applyTeam(finalized)
    },
    onError: (error) => {
      setFinalizeOpen(false)
      setActionError(describeError(error, 'Submit final gagal.'))
    },
  })

  const isBusy = proposalMutation.isPending || repoMutation.isPending || finalizeMutation.isPending

  async function handleProposalChange(event: ChangeEvent<HTMLInputElement>) {
    const file = event.target.files?.[0]
    event.target.value = ''
    if (!file) {
      return
    }
    setActionError(null)
    const result = await validateProposalFile(file)
    if (!result.valid) {
      setProposalError(result.errorMessage)
      return
    }
    setProposalError(null)
    proposalMutation.mutate(file)
  }

  function handleRepoSubmit(event: FormEvent) {
    event.preventDefault()
    setActionError(null)
    const error = validateRepoUrl(repoUrl)
    if (error) {
      setRepoError(error)
      return
    }
    setRepoError(null)
    repoMutation.mutate(repoUrl.trim())
  }

  if (teamQuery.isLoading) {
    return (
      <section className="rounded-2xl border border-edge bg-panel p-6 text-sm text-ink-3">
        Memuat submission tim...
      </section>
    )
  }

  if (teamQuery.isError) {
    return (
      <section
        data-testid="team-error-alert"
        className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-red-500/30 bg-red-950/30 px-4 py-3 text-sm text-red-200"
      >
        <span>{describeError(teamQuery.error, 'Data tim gagal dimuat.')}</span>
        <button
          type="button"
          onClick={() => void teamQuery.refetch()}
          className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-red-500/40 px-2.5 py-1.5 text-xs font-medium text-red-100 transition hover:bg-red-950/50"
        >
          <RefreshCw className="h-3.5 w-3.5" aria-hidden="true" />
          Coba Muat Ulang
        </button>
      </section>
    )
  }

  if (!team) {
    return (
      <section
        data-testid="team-submission-empty"
        className="rounded-2xl border border-edge bg-panel p-6 text-sm text-ink-2"
      >
        <p className="font-medium text-white">Anda belum tergabung dalam tim mana pun.</p>
        <p className="mt-1 text-ink-3">
          Proposal, video, dan repositori adalah karya tim. Buat atau gabung tim dulu.
        </p>
        <Link
          to="/team"
          className="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-sky px-4 py-2 text-sm font-medium text-black transition hover:bg-sky-soft"
        >
          Buka halaman Tim
        </Link>
      </section>
    )
  }

  return (
    <div className="space-y-6">
      <section
        data-testid={isLeader ? 'leader-submission-section' : 'member-submission-view'}
        className="space-y-4 rounded-2xl border border-edge bg-panel p-6"
      >
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h2 className="text-xl font-semibold text-white">{team.name}</h2>
            <p className="mt-1 text-xs text-ink-3">
              {isLeader
                ? 'Anda ketua tim: hanya Anda yang dapat mengunggah dan submit final.'
                : 'Hanya ketua tim yang dapat mengunggah. Anda dapat memantau statusnya di sini.'}
            </p>
          </div>
          <span
            data-testid="team-section-status-badge"
            className={`rounded-full border px-3 py-1 text-xs font-medium ${TEAM_STATUS_COPY[team.status].className}`}
          >
            {TEAM_STATUS_COPY[team.status].label}
          </span>
        </div>

        {isLocked && (
          <p
            data-testid="team-locked-notice"
            className="flex items-start gap-2.5 rounded-xl border border-emerald-500/30 bg-emerald-950/20 px-3.5 py-3 text-sm text-emerald-200"
          >
            <Lock className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
            Tim sudah final dan terkunci untuk penjurian. Karya tidak dapat diubah lagi.
          </p>
        )}

        {actionError && (
          <div
            data-testid="team-error-alert"
            className="flex items-start gap-2.5 rounded-xl border border-red-500/30 bg-red-950/30 px-4 py-3 text-sm text-red-200"
          >
            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
            <span>{actionError}</span>
          </div>
        )}

        {/* Proposal PDF (max 10 MB) */}
        <div className="rounded-xl border border-edge bg-well px-3.5 py-3">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <span className="flex items-center gap-2 text-sm text-ink-2">
              <FileText className="h-4 w-4 text-ink-3" aria-hidden="true" />
              Proposal PDF
            </span>
            <span className="text-xs text-ink-3">Maksimal {formatBytes(PROPOSAL_MAX_BYTES)}</span>
          </div>

          {team.submission.proposal ? (
            <p data-testid="proposal-meta" className="mt-2 text-xs text-ink-3">
              {team.submission.proposal.original_filename} ·{' '}
              {formatBytes(team.submission.proposal.size_bytes)}
            </p>
          ) : (
            <p className="mt-2 text-xs text-ink-3">Belum ada proposal yang diunggah.</p>
          )}

          {team.submission.proposal && (
            <div className="mt-2">
              <SignatureStatusChip itemId={team.submission.proposal.item_id} />
            </div>
          )}

          {canEdit && (
            <>
              <input
                ref={proposalInputRef}
                id="file-input-proposal"
                data-testid="file-input-proposal"
                type="file"
                accept="application/pdf"
                className="sr-only"
                onChange={(event) => void handleProposalChange(event)}
              />
              <button
                type="button"
                disabled={isBusy}
                onClick={() => proposalInputRef.current?.click()}
                className="mt-3 inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-edge bg-panel px-3 py-1.5 text-xs font-medium text-ink-2 transition hover:border-sky/70 hover:text-white disabled:opacity-50"
              >
                <Upload className="h-3.5 w-3.5" aria-hidden="true" />
                {team.submission.proposal ? 'Ganti Proposal' : 'Unggah Proposal'}
              </button>
            </>
          )}

          {proposalPercent !== null && (
            <div
              data-testid="proposal-progress"
              className="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-edge-soft"
            >
              <div
                className="h-full bg-sky transition-[width]"
                style={{ width: `${proposalPercent}%` }}
              />
            </div>
          )}

          {proposalError && (
            <p
              data-testid="proposal-error"
              className="mt-2 rounded-xl border border-red-500/30 bg-red-950/30 px-2.5 py-1.5 text-xs text-red-200"
            >
              {proposalError}
            </p>
          )}
        </div>

        {canEdit && <ProposalSigningPanel proposal={team.submission.proposal} />}

        {/* GitHub repository URL */}
        <div className="rounded-xl border border-edge bg-well px-3.5 py-3">
          <span className="flex items-center gap-2 text-sm text-ink-2">
            <GitBranch className="h-4 w-4 text-ink-3" aria-hidden="true" />
            Repositori GitHub
          </span>

          {team.submission.repo_url ? (
            <p data-testid="repo-url-value" className="mt-2 break-all text-xs text-ink-3">
              {team.submission.repo_url}
            </p>
          ) : (
            <p className="mt-2 text-xs text-ink-3">Belum ada link repositori.</p>
          )}

          {canEdit && (
            <form onSubmit={handleRepoSubmit} className="mt-3">
              <label htmlFor="repo-url-input" className="block text-xs font-medium text-ink-3">
                URL Repositori GitHub
              </label>
              <div className="mt-1.5 flex flex-wrap gap-2">
                <input
                  id="repo-url-input"
                  name="repo_url"
                  type="url"
                  value={repoUrl}
                  onChange={(event) => setRepoUrl(event.target.value)}
                  placeholder="https://github.com/tim-garuda/schematics-app"
                  className="min-w-0 flex-1 rounded-xl border border-edge bg-well px-3 py-2 text-sm text-ink outline-none transition focus:border-edge"
                />
                <button
                  type="submit"
                  disabled={isBusy}
                  className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-edge bg-panel px-3 py-2 text-xs font-medium text-ink-2 transition hover:border-sky/70 hover:text-white disabled:opacity-50"
                >
                  {repoMutation.isPending ? 'Menyimpan...' : 'Simpan Link'}
                </button>
              </div>
            </form>
          )}

          {repoError && (
            <p
              data-testid="repo-error"
              className="mt-2 rounded-xl border border-red-500/30 bg-red-950/30 px-2.5 py-1.5 text-xs text-red-200"
            >
              {repoError}
            </p>
          )}
        </div>
      </section>

      <VideoSection />

      {!isLocked && (
        <section className="rounded-2xl border border-edge bg-panel p-6">
          <h2 className="flex items-center gap-2 text-base font-semibold text-white">
            <ListChecks className="h-4 w-4 text-ink-3" aria-hidden="true" />
            Syarat Submit Final
          </h2>

          {team.finalize_missing.length === 0 ? (
            <p
              data-testid="finalize-checklist"
              className="mt-2 flex items-center gap-1.5 text-sm text-emerald-200"
            >
              <Check className="h-3.5 w-3.5" aria-hidden="true" />
              Semua syarat sudah terpenuhi.
            </p>
          ) : (
            <ul
              data-testid="finalize-checklist"
              className="mt-2 list-inside list-disc space-y-0.5 text-sm text-ink-3"
            >
              {team.finalize_missing.map((item) => (
                <li key={item}>{FINALIZE_MISSING_LABELS[item]}</li>
              ))}
            </ul>
          )}

          {isLeader && (
            <button
              type="button"
              disabled={isBusy || team.finalize_missing.length > 0}
              onClick={() => setFinalizeOpen(true)}
              className="mt-4 inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-sky px-4 py-2.5 text-sm font-medium text-black transition hover:bg-sky-soft disabled:cursor-not-allowed disabled:opacity-40"
            >
              <Send className="h-4 w-4" aria-hidden="true" />
              Submit Final
            </button>
          )}
        </section>
      )}

      {finalizeOpen && (
        <div
          data-testid="finalize-confirm-modal"
          role="dialog"
          aria-modal="true"
          aria-labelledby="finalize-modal-title"
          className="fixed inset-0 z-40 flex items-center justify-center bg-well/80 px-4"
        >
          <div className="w-full max-w-md rounded-2xl border border-edge bg-panel p-6 shadow-[0_10px_40px_rgba(0,0,0,0.9)]">
            <h2 id="finalize-modal-title" className={SECTION_HEADING}>
              Konfirmasi Submit Final
            </h2>
            <p className="mt-2 text-sm text-ink-3">
              Setelah submit final, data tim dan seluruh berkas submission{' '}
              <strong className="text-ink-2">terkunci permanen</strong> dan diteruskan ke juri.
              Keanggotaan, proposal, video, dan link repositori tidak dapat diubah lagi.
            </p>
            <div className="mt-5 flex flex-wrap justify-end gap-2.5">
              <button
                type="button"
                onClick={() => setFinalizeOpen(false)}
                className="cursor-pointer rounded-xl border border-edge px-3.5 py-2 text-sm text-ink-2 transition hover:border-sky/70"
              >
                Batal
              </button>
              <button
                type="button"
                disabled={finalizeMutation.isPending}
                onClick={() => finalizeMutation.mutate()}
                className="cursor-pointer rounded-md bg-[#ededed] px-3.5 py-2 text-sm font-medium text-black transition hover:bg-white disabled:opacity-50"
              >
                {finalizeMutation.isPending ? 'Mengirim...' : 'Ya, Submit Final'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
