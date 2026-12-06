import { PAGE_TITLE } from '@/components/ui/tokens'
import { TeamSection } from '@/pages/participant/sections/TeamSection'

export function TeamPage() {
  return (
    <div className="space-y-6">
      <header className="rounded-2xl border border-edge bg-panel p-6">
        <h1 className={PAGE_TITLE}>Tim</h1>
        <p className="mt-1.5 text-sm text-ink-2">
          Anggota tim Anda, status verifikasi tiap anggota, dan kelengkapan berkas mereka.
        </p>
      </header>
      <TeamSection />
    </div>
  )
}
