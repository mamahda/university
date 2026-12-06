import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CheckCircle2, Download, KeyRound, PenLine } from 'lucide-react'
import { useEffect, useState, type FormEvent } from 'react'
import {
  fetchItemBlob,
  isApiClientError,
  POP_PREFIX,
  signingApi,
  type ItemMeta,
  type SigningCertificate,
  type SignPrepareResponse,
} from '@/api'
import {
  BTN_DANGER,
  BTN_PRIMARY,
  BTN_SECONDARY,
  INPUT,
  LABEL,
  RECESSED,
  WELL,
} from '@/components/ui/tokens'
import { fromBase64, toBase64, toHex } from '@/lib/signing/bytes'
import { generateSigningKey, unlockSigningKey } from '@/lib/signing/keyBackup'
import { signMessage } from '@/lib/signing/rsaPkcs1'
import { checkPreparedPdf } from '@/lib/signing/wysiwys'
import { downloadJson, readTextFile } from '@/pages/sharing/download'
import { ErrorNote } from '@/pages/sharing/shared'
import { useAuthStore } from '@/stores/authStore'

const PASSPHRASE_MIN_LENGTH = 10
const BACKUP_FILENAME = 'schematics-signing-key-backup.json'
const MAX_BACKUP_BYTES = 16_384
const SIGNING_KEY_QUERY_KEY = ['signing', 'key'] as const

const encoder = new TextEncoder()

interface GeneratedKey {
  publicKeySpkiB64: string
  backupJson: string
  privateJwk: JsonWebKey
}

interface ReadyToSign {
  prepare: SignPrepareResponse
  signedAttrs: Uint8Array
  privateJwk: JsonWebKey
  previewUrl: string
}

function describeError(error: unknown, fallback: string): string {
  if (isApiClientError(error) || error instanceof Error) {
    return error.message
  }
  return fallback
}

/** Proof-of-possession message of contract 3.11: prefix | user | challenge | sha256(spki). */
async function popMessage(userId: string, challengeB64: string, spkiB64: string): Promise<Uint8Array> {
  const spkiDigest = await crypto.subtle.digest('SHA-256', fromBase64(spkiB64))
  return encoder.encode(
    `${POP_PREFIX}|${userId}|${challengeB64}|${toHex(new Uint8Array(spkiDigest))}`,
  )
}

/**
 * The team leader's signing key and proposal signature. The private key, its JWK
 * and the passphrase live only in this component's state and are cleared as soon
 * as they are no longer needed.
 */
export function ProposalSigningPanel({ proposal }: { proposal: ItemMeta | null }) {
  const queryClient = useQueryClient()
  const user = useAuthStore((state) => state.user)
  const verified = user?.verification_status === 'terverifikasi'

  const [passphrase, setPassphrase] = useState('')
  const [confirm, setConfirm] = useState('')
  const [formError, setFormError] = useState<string | null>(null)
  const [generating, setGenerating] = useState(false)
  const [generated, setGenerated] = useState<GeneratedKey | null>(null)
  const [backupSaved, setBackupSaved] = useState(false)

  const [backupFile, setBackupFile] = useState<File | null>(null)
  const [signPassphrase, setSignPassphrase] = useState('')
  const [ready, setReady] = useState<ReadyToSign | null>(null)
  const [signedNotice, setSignedNotice] = useState(false)
  const [confirmRevoke, setConfirmRevoke] = useState(false)

  const keyQuery = useQuery({
    queryKey: SIGNING_KEY_QUERY_KEY,
    queryFn: ({ signal }) => signingApi.getMyKey(signal),
    enabled: verified,
  })
  const certificate = keyQuery.data?.certificate ?? null

  const previewUrl = ready?.previewUrl ?? null
  useEffect(() => {
    return () => {
      if (previewUrl) {
        URL.revokeObjectURL(previewUrl)
      }
    }
  }, [previewUrl])

  const registerMutation = useMutation({
    mutationFn: async (key: GeneratedKey) => {
      if (!user) {
        throw new Error('Sesi belum aktif.')
      }
      const challenge = await signingApi.createChallenge()
      const message = await popMessage(user.id, challenge.challenge_b64, key.publicKeySpkiB64)
      const signature = await signMessage(message, key.privateJwk)
      return signingApi.registerKey({
        challenge_id: challenge.challenge_id,
        public_key_spki_b64: key.publicKeySpkiB64,
        pop_signature_b64: toBase64(signature),
      })
    },
    onSuccess: () => {
      setGenerated(null)
      setBackupSaved(false)
      void queryClient.invalidateQueries({ queryKey: SIGNING_KEY_QUERY_KEY })
    },
  })

  const prepareMutation = useMutation({
    mutationFn: async (input: {
      file: File
      passphrase: string
      certificate: SigningCertificate
    }): Promise<ReadyToSign> => {
      if (!proposal) {
        throw new Error('Unggah proposal terlebih dahulu.')
      }
      const text = await readTextFile(input.file, MAX_BACKUP_BYTES)
      const { privateJwk, publicKeySpkiB64 } = await unlockSigningKey(text, input.passphrase)
      if (publicKeySpkiB64 !== input.certificate.public_key_spki_b64) {
        throw new Error('File backup ini bukan milik sertifikat yang terdaftar.')
      }

      const prepare = await signingApi.prepareProposalSign()
      if (prepare.item_id !== proposal.item_id) {
        throw new Error('Server menyiapkan proposal yang berbeda dari yang Anda lihat. Muat ulang halaman.')
      }
      const original = await fetchItemBlob(proposal.item_id)
      const signedAttrs = await checkPreparedPdf({
        originalPdf: await original.blob.arrayBuffer(),
        prepare,
      })
      const previewUrl = URL.createObjectURL(
        new Blob([fromBase64(prepare.prepared_pdf_b64)], { type: 'application/pdf' }),
      )
      return { prepare, signedAttrs, privateJwk, previewUrl }
    },
    onSuccess: (next) => {
      setReady(next)
      setSignPassphrase('')
    },
  })

  const completeMutation = useMutation({
    mutationFn: async (target: ReadyToSign) => {
      const signature = await signMessage(target.signedAttrs, target.privateJwk)
      return signingApi.completeProposalSign({
        session_id: target.prepare.session_id,
        signature_b64: toBase64(signature),
      })
    },
    onSuccess: () => {
      setReady(null)
      setBackupFile(null)
      setSignedNotice(true)
      void queryClient.invalidateQueries({ queryKey: ['teams', 'me'] })
      void queryClient.invalidateQueries({ queryKey: ['signing'] })
    },
  })

  const revokeMutation = useMutation({
    mutationFn: () => signingApi.revokeKey(),
    onSuccess: () => {
      setConfirmRevoke(false)
      setSignedNotice(false)
      void queryClient.invalidateQueries({ queryKey: ['signing'] })
    },
  })

  async function handleGenerate(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (passphrase.length < PASSPHRASE_MIN_LENGTH) {
      setFormError(`Passphrase minimal ${PASSPHRASE_MIN_LENGTH} karakter.`)
      return
    }
    if (passphrase !== confirm) {
      setFormError('Konfirmasi passphrase tidak sama.')
      return
    }

    setFormError(null)
    setGenerating(true)
    try {
      setGenerated(await generateSigningKey(passphrase))
      setBackupSaved(false)
      setPassphrase('')
      setConfirm('')
    } catch {
      setFormError('Gagal membuat pasangan kunci di browser ini.')
    } finally {
      setGenerating(false)
    }
  }

  function handlePrepare(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (!backupFile || !certificate) {
      return
    }
    prepareMutation.mutate({ file: backupFile, passphrase: signPassphrase, certificate })
  }

  function discardReady() {
    setReady(null)
    setBackupFile(null)
  }

  return (
    <section
      className={`${WELL} px-3.5 py-3`}
      aria-labelledby="signing-heading"
      data-testid="signing-panel"
    >
      <h3 id="signing-heading" className="flex items-center gap-2 text-sm text-ink-2">
        Tanda tangan proposal
      </h3>

      {!verified ? (
        <p data-testid="signing-unverified" className="mt-3 text-sm text-ink-3">
          Tanda tangan tersedia setelah data diverifikasi panitia.
        </p>
      ) : null}

      {verified && keyQuery.isPending ? (
        <p className="mt-3 text-sm text-ink-3">Memuat status kunci...</p>
      ) : null}

      {verified && keyQuery.isError ? (
        <ErrorNote message={describeError(keyQuery.error, 'Gagal memuat status kunci.')} />
      ) : null}

      {verified && keyQuery.isSuccess && !certificate && !generated ? (
        <form onSubmit={(event) => void handleGenerate(event)} className="mt-3 space-y-3" noValidate>
          <p className="text-sm text-ink-3">
            Anda belum punya kunci tanda tangan. Kunci dibuat di browser ini; private key tidak
            pernah dikirim ke server dan disimpan dalam file yang dilindungi passphrase.
          </p>
          <div>
            <label htmlFor="signing-passphrase" className={LABEL}>
              Passphrase backup
              <span className="ml-1 font-normal text-ink-3">
                (minimal {PASSPHRASE_MIN_LENGTH} karakter)
              </span>
            </label>
            <input
              id="signing-passphrase"
              data-testid="signing-passphrase-input"
              type="password"
              autoComplete="new-password"
              value={passphrase}
              onChange={(event) => {
                setPassphrase(event.target.value)
                setFormError(null)
              }}
              className={`mt-1 ${INPUT}`}
            />
          </div>
          <div>
            <label htmlFor="signing-passphrase-confirm" className={LABEL}>
              Ulangi passphrase
            </label>
            <input
              id="signing-passphrase-confirm"
              data-testid="signing-passphrase-confirm-input"
              type="password"
              autoComplete="new-password"
              value={confirm}
              onChange={(event) => {
                setConfirm(event.target.value)
                setFormError(null)
              }}
              className={`mt-1 ${INPUT}`}
            />
          </div>
          <button type="submit" data-testid="signing-generate-btn" disabled={generating} className={BTN_PRIMARY}>
            <KeyRound className="h-4 w-4" aria-hidden="true" />
            {generating ? 'Membuat kunci...' : 'Buat kunci tanda tangan'}
          </button>
          {formError ? <ErrorNote message={formError} testId="signing-key-error" /> : null}
        </form>
      ) : null}

      {generated ? (
        <div data-testid="signing-key-generated" className="mt-3 space-y-3">
          <p className="text-sm text-ink-2">
            Kunci sudah dibuat. Unduh dan simpan file backup sebelum mendaftarkannya. File ini
            satu-satunya salinan private key Anda; tanpa file dan passphrase, proposal tidak bisa
            ditandatangani lagi dengan kunci ini.
          </p>
          <button
            type="button"
            data-testid="signing-download-backup-btn"
            onClick={() => downloadJson(BACKUP_FILENAME, generated.backupJson)}
            className={BTN_SECONDARY}
          >
            <Download className="h-4 w-4" aria-hidden="true" />
            Unduh file backup
          </button>
          <label className="flex cursor-pointer items-start gap-2 text-sm text-ink-2">
            <input
              type="checkbox"
              data-testid="signing-backup-saved-checkbox"
              checked={backupSaved}
              onChange={(event) => setBackupSaved(event.target.checked)}
              className="mt-0.5"
            />
            Saya sudah menyimpan file backup di tempat yang aman.
          </label>
          <button
            type="button"
            data-testid="signing-register-btn"
            disabled={!backupSaved || registerMutation.isPending}
            onClick={() => registerMutation.mutate(generated)}
            className={BTN_PRIMARY}
          >
            {registerMutation.isPending ? 'Mendaftarkan...' : 'Daftarkan kunci dan terbitkan sertifikat'}
          </button>
          {registerMutation.isError ? (
            <ErrorNote
              message={describeError(registerMutation.error, 'Gagal mendaftarkan kunci.')}
              testId="signing-register-error"
            />
          ) : null}
        </div>
      ) : null}

      {certificate ? (
        <div className="mt-3 space-y-4">
          <div data-testid="signing-certificate" className="space-y-2">
            <p className="flex items-start gap-2 text-sm text-emerald-200" role="status">
              <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
              Sertifikat tanda tangan aktif atas nama {certificate.subject_cn}.
            </p>
            <p className={`${RECESSED} px-3 py-2 text-xs text-ink-3`}>
              Serial <code className="font-mono text-ink-2">{certificate.serial_hex}</code>
            </p>
          </div>

          {signedNotice ? (
            <p
              data-testid="signing-success"
              role="status"
              className="rounded-xl border border-emerald-500/40 bg-emerald-950/30 px-3 py-2.5 text-sm text-emerald-200"
            >
              Proposal berhasil ditandatangani.
            </p>
          ) : null}

          {!ready ? (
            <form onSubmit={handlePrepare} className="space-y-3" noValidate>
              <p className="text-sm text-ink-3">
                {proposal
                  ? 'Untuk menandatangani proposal, buka kunci Anda dengan file backup dan passphrase.'
                  : 'Unggah proposal terlebih dahulu sebelum menandatangani.'}
              </p>
              <div>
                <label htmlFor="signing-backup-file" className={LABEL}>
                  File backup kunci
                </label>
                <input
                  id="signing-backup-file"
                  data-testid="signing-backup-file-input"
                  type="file"
                  accept="application/json,.json"
                  disabled={!proposal}
                  onChange={(event) => setBackupFile(event.target.files?.[0] ?? null)}
                  className={`mt-1 ${INPUT}`}
                />
              </div>
              <div>
                <label htmlFor="signing-open-passphrase" className={LABEL}>
                  Passphrase
                </label>
                <input
                  id="signing-open-passphrase"
                  data-testid="signing-open-passphrase-input"
                  type="password"
                  autoComplete="off"
                  disabled={!proposal}
                  value={signPassphrase}
                  onChange={(event) => setSignPassphrase(event.target.value)}
                  className={`mt-1 ${INPUT}`}
                />
              </div>
              <button
                type="submit"
                data-testid="signing-prepare-btn"
                disabled={!proposal || !backupFile || !signPassphrase || prepareMutation.isPending}
                className={BTN_PRIMARY}
              >
                <PenLine className="h-4 w-4" aria-hidden="true" />
                {prepareMutation.isPending ? 'Memeriksa dokumen...' : 'Siapkan tanda tangan'}
              </button>
              {prepareMutation.isError ? (
                <ErrorNote
                  message={describeError(prepareMutation.error, 'Gagal menyiapkan tanda tangan.')}
                  testId="signing-prepare-error"
                />
              ) : null}
            </form>
          ) : (
            <div data-testid="signing-ready" className="space-y-3">
              <p className="text-sm text-ink-2">
                Dokumen sudah diperiksa: isinya sama dengan proposal Anda. Periksa pratinjau, lalu
                tandatangani.
              </p>
              <iframe
                title="Pratinjau PDF yang akan ditandatangani"
                src={ready.previewUrl}
                className="h-96 w-full rounded-xl border border-edge bg-white"
              />
              <div className="flex flex-wrap gap-2">
                <button
                  type="button"
                  data-testid="signing-sign-btn"
                  disabled={completeMutation.isPending}
                  onClick={() => completeMutation.mutate(ready)}
                  className={BTN_PRIMARY}
                >
                  <PenLine className="h-4 w-4" aria-hidden="true" />
                  {completeMutation.isPending ? 'Menandatangani...' : 'Tandatangani'}
                </button>
                <button
                  type="button"
                  data-testid="signing-cancel-btn"
                  disabled={completeMutation.isPending}
                  onClick={discardReady}
                  className={BTN_SECONDARY}
                >
                  Batal
                </button>
              </div>
              {completeMutation.isError ? (
                <ErrorNote
                  message={describeError(completeMutation.error, 'Gagal menandatangani proposal.')}
                  testId="signing-sign-error"
                />
              ) : null}
            </div>
          )}

          <div className="border-t border-edge-soft pt-3">
            {confirmRevoke ? (
              <div data-testid="signing-revoke-confirm" className="space-y-2">
                <p className="text-sm text-ink-2">
                  Kunci ini tidak bisa dipakai lagi. Proposal yang sudah ditandatangani tetap ada,
                  tetapi statusnya menjadi peringatan karena sertifikat dicabut. Lanjutkan?
                </p>
                <div className="flex gap-2">
                  <button
                    type="button"
                    data-testid="signing-revoke-confirm-btn"
                    disabled={revokeMutation.isPending}
                    onClick={() => revokeMutation.mutate()}
                    className={BTN_DANGER}
                  >
                    {revokeMutation.isPending ? 'Mencabut...' : 'Ya, cabut kunci'}
                  </button>
                  <button
                    type="button"
                    onClick={() => setConfirmRevoke(false)}
                    className={BTN_SECONDARY}
                  >
                    Batal
                  </button>
                </div>
                {revokeMutation.isError ? (
                  <ErrorNote message={describeError(revokeMutation.error, 'Gagal mencabut kunci.')} />
                ) : null}
              </div>
            ) : (
              <button
                type="button"
                data-testid="signing-revoke-btn"
                onClick={() => setConfirmRevoke(true)}
                className={BTN_DANGER}
              >
                Cabut kunci
              </button>
            )}
          </div>
        </div>
      ) : null}
    </section>
  )
}
