import { useQuery } from '@tanstack/react-query'
import { ShieldAlert, ShieldCheck, ShieldQuestion, ShieldX } from 'lucide-react'
import { signingApi, type SignatureStatus, type SignatureVerdict } from '@/api'
import { formatTimestamp } from '@/lib/datetime'

/**
 * Status is never carried by color alone: each verdict keeps its own glyph and
 * label so it survives a monochrome render and a screen reader.
 */
const VERDICT_COPY: Record<
  SignatureVerdict,
  { label: string; className: string; Icon: typeof ShieldCheck }
> = {
  valid: {
    label: 'Tanda tangan valid',
    className: 'border-emerald-500/30 bg-emerald-950/30 text-emerald-200',
    Icon: ShieldCheck,
  },
  warning: {
    label: 'Tanda tangan perlu perhatian',
    className: 'border-amber-500/30 bg-amber-950/30 text-amber-200',
    Icon: ShieldAlert,
  },
  invalid: {
    label: 'Tanda tangan tidak valid',
    className: 'border-red-500/40 bg-red-950/30 text-red-200',
    Icon: ShieldX,
  },
}

/** "Not signed yet" is an ordinary state before signing, so it stays neutral instead of red. */
const UNSIGNED_COPY = {
  label: 'Belum ditandatangani',
  className: 'border-edge bg-well text-ink-2',
  Icon: ShieldQuestion,
}

function warningReasons(status: SignatureStatus): string[] {
  const reasons: string[] = []
  if (!status.certificate_registered) {
    reasons.push('Sertifikat tidak terdaftar di server.')
  }
  if (status.certificate_revoked) {
    reasons.push('Sertifikat penanda tangan sudah dicabut.')
  }
  if (status.signer_is_team_leader === false) {
    reasons.push('Penanda tangan bukan ketua tim.')
  }
  return reasons
}

/** Renders one signature status; `defaultOpen` shows the details without a click. */
export function SignatureStatusView({
  status,
  defaultOpen = false,
}: {
  status: SignatureStatus
  defaultOpen?: boolean
}) {
  const { label, className, Icon } =
    status.status === 'unsigned' ? UNSIGNED_COPY : VERDICT_COPY[status.verdict]
  const reasons = status.verdict === 'warning' ? warningReasons(status) : []

  return (
    <details
      data-testid="signature-chip"
      data-verdict={status.verdict}
      open={defaultOpen}
      className="text-xs"
    >
      <summary
        className={`inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-2.5 py-0.5 font-medium whitespace-nowrap ${className}`}
      >
        <Icon className="h-3 w-3 shrink-0" aria-hidden="true" />
        {label}
      </summary>
      <div className="mt-2 space-y-1 text-ink-3">
        <p>{status.message}</p>
        {status.signer ? (
          <p>
            Penanda tangan: <span className="text-ink-2">{status.signer.name}</span>
          </p>
        ) : null}
        {status.signing_time ? <p>Waktu: {formatTimestamp(status.signing_time)}</p> : null}
        {reasons.length > 0 ? (
          <ul className="list-disc pl-4 text-amber-200">
            {reasons.map((reason) => (
              <li key={reason}>{reason}</li>
            ))}
          </ul>
        ) : null}
      </div>
    </details>
  )
}

/** Signature state of one PDF item (`GET /api/items/{id}/signature`). */
export function SignatureStatusChip({ itemId }: { itemId: string }) {
  const query = useQuery({
    queryKey: ['signing', 'signature', itemId],
    queryFn: ({ signal }) => signingApi.getItemSignature(itemId, signal),
  })

  if (query.isPending) {
    return (
      <p data-testid="signature-chip-loading" className="text-xs text-ink-3">
        Memeriksa tanda tangan...
      </p>
    )
  }
  if (query.isError) {
    return (
      <p data-testid="signature-chip-error" className="text-xs text-ink-3">
        Status tanda tangan tidak dapat dimuat.
      </p>
    )
  }
  return <SignatureStatusView status={query.data} />
}
