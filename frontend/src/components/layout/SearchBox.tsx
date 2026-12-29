import type { FormEvent } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router'
import { CloseIcon, SearchIcon } from '../ui/icons'

/** Searches by name. Enter opens the store with the text in its address. */
export default function SearchBox() {
  const navigate = useNavigate()
  const [params] = useSearchParams()
  const current = params.get('q') ?? ''

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const text = String(new FormData(event.currentTarget).get('q')).trim()
    navigate(text ? `/store?q=${encodeURIComponent(text)}` : '/store')
  }

  return (
    <form
      role="search"
      onSubmit={submit}
      className="flex h-12 items-center gap-2 border border-white bg-brand pr-4 pl-2 focus-within:bg-card lg:h-[57px]"
    >
      <button type="submit" aria-label="Search" className="p-2">
        <SearchIcon className="size-6" />
      </button>
      <input
        // A new key makes React build a new input, so it always shows the text from the address.
        key={current}
        name="q"
        defaultValue={current}
        maxLength={100}
        autoComplete="off"
        aria-label="Search by name"
        placeholder="Search for games, top-ups and more"
        className="min-w-0 flex-1 font-bold outline-none placeholder:text-soft/70 lg:text-[19px]"
      />
      {current && (
        <Link to="/store" aria-label="Clear search" className="p-1">
          <CloseIcon className="size-5" />
        </Link>
      )}
    </form>
  )
}
