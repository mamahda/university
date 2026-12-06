import { PAGE_TITLE } from '@/components/ui/tokens'
import { TeamSubmissionSection } from '@/pages/participant/sections/TeamSubmissionSection'

export function TeamSubmissionPage() {
  return (
    <div className="space-y-6">
      <header className="rounded-2xl border border-edge bg-panel p-6">
        <h1 className={PAGE_TITLE}>Submission Tim</h1>
        <p className="mt-1.5 text-sm text-ink-2">
          Proposal, repositori, dan video demo tim, lalu submit final sebelum tenggat pengumpulan.
        </p>
      </header>
      <TeamSubmissionSection />
    </div>
  )
}
