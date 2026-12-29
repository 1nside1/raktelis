/** The last line of the pages without the big footer. */
export default function SmallFooter({ className = '' }: { className?: string }) {
  return (
    <footer className={`flex flex-col items-center justify-center gap-x-[38px] gap-y-5 px-5 text-center text-sm md:flex-row ${className}`}>
      <p>English | EUR</p>
      <p className="text-[13px] font-medium">Student demo, not affiliated with Eneba</p>
    </footer>
  )
}
