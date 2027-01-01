import { useState, type FormEvent, type ReactNode } from 'react'
import { Link, Navigate, useLocation } from 'react-router'
import { ApiError } from '../../api/client'
import { useAuth } from '../../context/auth'
import { returnPath } from '../../returnPath'
import Logo from '../layout/Logo'
import SmallFooter from '../layout/SmallFooter'

type Props = {
  title: string
  action: 'login' | 'register'
  button: string
  question: string
  other: { label: string; to: string }
  /** The input fields. They get the errors from the server. */
  children: (errors: Record<string, string[]>) => ReactNode
}

/** The frame, the form and the demo button that "Log in" and "Create account" share. */
export default function AuthPage({ title, action, button, question, other, children }: Props) {
  const { user, loading, signIn } = useAuth()
  const location = useLocation()
  const [busy, setBusy] = useState(false)
  const [message, setMessage] = useState('')
  const [errors, setErrors] = useState<Record<string, string[]>>({})

  // Also runs right after signing in, because then "user" changes.
  if (user) return <Navigate to={returnPath(location.state)} replace />

  // While "loading", the server is still telling who is signed in. That late answer would undo a sign-in made now.
  const disabled = busy || loading

  async function send(path: 'login' | 'register' | 'demo', form?: Record<string, string>) {
    setBusy(true)
    setMessage('')
    setErrors({})

    try {
      await signIn(path, form)
    } catch (error) {
      const status = error instanceof ApiError ? error.status : 0
      if (status === 422) setErrors((error as ApiError).fields)
      else if (status === 429) setMessage('Too many attempts. Wait a minute and try again.')
      else if (status === 503 && path === 'demo') setMessage('The demo account is not ready yet.')
      else setMessage('Something went wrong. Try again.')
    }

    setBusy(false)
  }

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    send(action, Object.fromEntries(new FormData(event.currentTarget)) as Record<string, string>)
  }

  return (
    <div className="flex min-h-screen flex-col bg-brand text-white lg:bg-card">
      <title>{`${title} | Raktelis`}</title>
      <Link to="/" aria-label="Raktelis, go to the homepage" className="m-[25px] self-start lg:mb-0">
        <Logo large />
      </Link>

      <main className="mx-auto flex w-full max-w-[1240px] flex-1 items-center justify-between lg:px-[25px] max-lg:mt-[5px] max-lg:flex-col max-lg:items-stretch">
        <p className="-mt-5 w-[8.64em] text-[min(88px,6.2vw)] leading-none font-bold tracking-[0.035em] max-lg:hidden">
          Hi!
          <br />
          It’s nice to see you!
        </p>

        <div className="bg-brand px-[25px] lg:w-[380px] lg:px-10 lg:pt-[30px] lg:pb-[30px]">
          <h1 className="text-[21px] leading-[21px] font-bold tracking-[0.05em]">{title}</h1>
          <p className="mt-[5px] text-xs leading-[18px] font-bold text-white/60">
            {question}{' '}
            <Link to={other.to} state={location.state} replace className="text-accent hover:underline">
              {other.label}
            </Link>
          </p>

          <form onSubmit={submit} className="mt-[25px]">
            <div className="grid gap-[10px]">{children(errors)}</div>
            {message && (
              <p role="alert" className="mt-[10px] text-sm text-error">
                {message}
              </p>
            )}
            <button type="submit" disabled={disabled} className="mt-[23px] h-9 w-full bg-accent text-[15px] font-bold text-black hover:brightness-110 disabled:opacity-60">
              {button}
            </button>
          </form>

          <div className="my-6 flex items-center gap-2 text-xs leading-3 text-white/60 before:flex-1 before:border-t before:border-white/20 after:flex-1 after:border-t after:border-white/20">
            or
          </div>

          <button type="button" disabled={disabled} onClick={() => send('demo')} className="h-[50px] w-full bg-white text-sm font-bold text-black hover:bg-link disabled:opacity-60 lg:h-10">
            Use demo account
          </button>
          <p className="mt-3 text-xs leading-[18px] text-soft">
            Everyone who uses this button shares one account. Do not enter anything private.
          </p>
        </div>
      </main>

      <SmallFooter className="py-[30px] lg:h-[57px] lg:py-0" />
    </div>
  )
}
