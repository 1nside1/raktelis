import { useState } from 'react'

/** One bought key with a button that copies it. */
export default function KeyRow({ code, name }: { code: string; name: string }) {
  const [message, setMessage] = useState('')

  async function copy() {
    try {
      await navigator.clipboard.writeText(code)
      setMessage('Copied')
    } catch {
      setMessage('Select the key and copy it') // the browser does not allow it
    }
    setTimeout(() => setMessage(''), 2000)
  }

  return (
    <li className="flex items-center gap-3 bg-card py-2 pr-2 pl-[15px]">
      <code className="min-w-0 flex-1 text-[15px] font-bold break-all select-all">{code}</code>
      <span role="status" className="text-right text-xs font-medium text-region">
        {message}
      </span>
      <button type="button" onClick={copy} aria-label={`Copy the key for ${name}`} className="h-[35px] shrink-0 bg-accent px-5 text-[15px] font-bold text-black hover:brightness-110">
        Copy
      </button>
    </li>
  )
}
