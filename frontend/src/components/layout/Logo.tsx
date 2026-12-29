/** "Raktelis" means "little key". */
export default function Logo({ large = false }: { large?: boolean }) {
  return (
    <span className={`flex items-center gap-2 font-bold tracking-tight ${large ? 'h-[53px] text-[36px]' : 'text-xl lg:text-[28px]'}`}>
      <svg viewBox="0 0 32 24" fill="none" strokeWidth="4" strokeLinecap="round" aria-hidden="true" className={large ? 'h-11' : 'h-6 lg:h-9'}>
        <path d="M22 13v6" stroke="var(--color-mint)" />
        <circle cx="9" cy="12" r="6" stroke="var(--color-accent)" />
        <path d="M15 12h14" stroke="var(--color-accent)" />
      </svg>
      raktelis
    </span>
  )
}
