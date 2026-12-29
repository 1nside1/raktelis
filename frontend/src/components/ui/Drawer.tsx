import { useEffect, useRef, type ReactNode } from 'react'
import { CloseIcon } from './icons'

type DrawerProps = { title: ReactNode; label: string; onClose: () => void; children: ReactNode; className: string }

/**
 * A panel over the left side of the page. The browser's own <dialog> keeps the keyboard
 * inside the panel and closes it with Escape. "className" sets the width and colour.
 */
export default function Drawer({ title, label, onClose, children, className }: DrawerProps) {
  const dialog = useRef<HTMLDialogElement>(null)

  useEffect(() => dialog.current?.showModal(), [])

  return (
    <dialog
      ref={dialog}
      aria-label={label}
      onClose={onClose}
      // A click on the dialog itself, not on its content, is a click on the dark area around it.
      onClick={(event) => event.target === dialog.current && onClose()}
      className={`m-0 h-dvh max-h-none text-white backdrop:bg-ink/60 ${className}`}
    >
      <div className="min-h-full bg-inherit">
        <div className="sticky top-0 z-10 flex h-[55px] items-center justify-between border-b-2 border-brand bg-inherit px-5">
          {title}
          <button type="button" onClick={onClose} aria-label="Close" className="-mr-2 p-2">
            <CloseIcon className="size-5" />
          </button>
        </div>
        {children}
      </div>
    </dialog>
  )
}
