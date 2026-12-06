import { useMutation } from '@tanstack/react-query'
import { Download, FileCheck2 } from 'lucide-react'
import { useState, type ChangeEvent, type FormEvent } from 'react'
import { CA_CERT_PATH, isApiClientError, signingApi } from '@/api'
import { SignatureStatusView } from '@/components/ui/SignatureStatusChip'
import {
  BTN_PRIMARY,
  BTN_SECONDARY,
  CARD,
  INPUT,
  LABEL,
  PAGE_TITLE,
  SECTION_HEADING,
} from '@/components/ui/tokens'
import { buildApiUrl } from '@/config/env'
import { formatBytes, PROPOSAL_MAX_BYTES } from '@/lib/fileValidation'
import { ErrorNote } from '@/pages/sharing/shared'

function validatePdf(file: File): string | null {
  if (!file.name.toLowerCase().endsWith('.pdf')) {
    return 'Pilih file dengan ekstensi .pdf.'
  }
  if (file.size === 0) {
    return 'File tidak boleh kosong.'
  }
  if (file.size > PROPOSAL_MAX_BYTES) {
    return `Ukuran PDF melebihi batas ${formatBytes(PROPOSAL_MAX_BYTES)}.`
  }
  return null
}

/** Checks the signature of any PDF; the file is analysed by the server and never stored. */
export function VerifyPdfPage() {
  const [file, setFile] = useState<File | null>(null)
  const [fileError, setFileError] = useState<string | null>(null)

  const verifyMutation = useMutation({
    mutationFn: (pdf: File) => signingApi.verifyPdf(pdf),
  })

  function handleFileChange(event: ChangeEvent<HTMLInputElement>) {
    const chosen = event.target.files?.[0] ?? null
    verifyMutation.reset()
    setFile(chosen)
    setFileError(chosen ? validatePdf(chosen) : null)
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (file && !fileError) {
      verifyMutation.mutate(file)
    }
  }

  const verifyError = verifyMutation.isError
    ? isApiClientError(verifyMutation.error)
      ? verifyMutation.error.message
      : 'Gagal memverifikasi PDF.'
    : null

  return (
    <div data-testid="verify-pdf-page" className="space-y-6">
      <header>
        <h1 className={PAGE_TITLE}>Verifikasi PDF</h1>
        <p className="mt-1.5 max-w-prose text-sm text-ink-3">
          Unggah PDF untuk memeriksa tanda tangannya. File hanya dianalisis dan tidak disimpan.
        </p>
      </header>

      <section className={`${CARD} p-6`} aria-labelledby="verify-heading">
        <h2 id="verify-heading" className={SECTION_HEADING}>
          Periksa tanda tangan
        </h2>
        <form onSubmit={handleSubmit} className="mt-3 space-y-3" noValidate>
          <div>
            <label htmlFor="verify-pdf-file" className={LABEL}>
              File PDF
            </label>
            <input
              id="verify-pdf-file"
              data-testid="verify-pdf-input"
              type="file"
              accept="application/pdf,.pdf"
              onChange={handleFileChange}
              className={`mt-1 ${INPUT}`}
            />
          </div>
          <button
            type="submit"
            data-testid="verify-pdf-btn"
            disabled={!file || Boolean(fileError) || verifyMutation.isPending}
            className={BTN_PRIMARY}
          >
            <FileCheck2 className="h-4 w-4" aria-hidden="true" />
            {verifyMutation.isPending ? 'Memeriksa...' : 'Verifikasi'}
          </button>
          {fileError ? <ErrorNote message={fileError} testId="verify-pdf-file-error" /> : null}
          {verifyError ? <ErrorNote message={verifyError} testId="verify-pdf-error" /> : null}
        </form>

        {verifyMutation.data ? (
          <div data-testid="verify-pdf-result" className="mt-4">
            <SignatureStatusView status={verifyMutation.data} defaultOpen />
          </div>
        ) : null}
      </section>

      <section className={`${CARD} p-6`} aria-labelledby="verify-ca-heading">
        <h2 id="verify-ca-heading" className={SECTION_HEADING}>
          Verifikasi di Adobe Acrobat Reader
        </h2>
        <p className="mt-2 text-sm text-ink-3">
          Sertifikat penanda tangan diterbitkan CA panitia. Impor sertifikat CA agar Adobe
          menandai tanda tangan sebagai valid.
        </p>
        <a
          data-testid="verify-ca-link"
          href={buildApiUrl(CA_CERT_PATH)}
          download="schematics-nic-root-ca.crt"
          className={`mt-3 ${BTN_SECONDARY}`}
        >
          <Download className="h-4 w-4" aria-hidden="true" />
          Unduh sertifikat CA
        </a>
        <ol className="mt-4 list-decimal space-y-1 pl-5 text-sm text-ink-2">
          <li>Buka Adobe Acrobat Reader, lalu Edit, Preferences, Signatures.</li>
          <li>Pada Identities &amp; Trusted Certificates, pilih More.</li>
          <li>Pilih Trusted Certificates, lalu Import dan pilih file sertifikat CA.</li>
          <li>Centang &quot;Use this certificate as a trusted root&quot;, lalu OK.</li>
          <li>Buka ulang PDF bertanda tangan: statusnya berubah dari UNKNOWN menjadi valid.</li>
        </ol>
      </section>
    </div>
  )
}
