import { useId, useRef, useState, type FocusEvent, type FormEvent, type KeyboardEvent } from 'react'
import { useNavigate, useSearchParams } from 'react-router'
import { useSuggestions } from '../../hooks/useSuggestions'
import { searchLink, suggestionLinks } from '../../links'
import { BackIcon, CloseIcon, SearchIcon } from '../ui/icons'
import SearchSuggestions from './SearchSuggestions'

/** "onClose" is only for phones, where the box covers the header until you close it or choose something. */
type Props = { onClose?: (chosen: boolean) => void }

/** Searches by name, with suggestions while you type. Enter opens the store with the text in its address. */
export default function SearchBox({ onClose }: Props) {
  const [params] = useSearchParams()
  const current = params.get('q') ?? ''

  // A new key makes React build a new form, so the box always starts with the text from the address.
  return <SearchForm key={current} current={current} onClose={onClose} />
}

function SearchForm({ current, onClose }: Props & { current: string }) {
  const navigate = useNavigate()
  const listId = useId()
  const input = useRef<HTMLInputElement>(null)
  const [text, setText] = useState(current)
  const [open, setOpen] = useState(false)
  const [active, setActive] = useState(-1) // the row marked with the arrow keys. -1 means none

  const suggestions = useSuggestions(open ? text.trim() : '')
  const links = suggestions ? suggestionLinks(suggestions, suggestions.text) : []

  function closeList() {
    setOpen(false)
    setActive(-1)
  }

  /** After something was chosen: back to the text of this page, because the next page brings its own. */
  function finish() {
    closeList()
    setText(current)
    onClose?.(true)
  }

  function submit(event: FormEvent) {
    event.preventDefault()
    finish()
    navigate(text.trim() ? searchLink(text.trim()) : '/store')
  }

  function change(value: string) {
    setText(value)
    setOpen(true)
    setActive(-1)
  }

  function clear() {
    setText('')
    closeList()
    input.current?.focus()
    if (current) navigate('/store')
  }

  function pressKey(event: KeyboardEvent) {
    // While writing Japanese, for example, Enter and the arrows belong to the browser's own list of characters.
    if (event.nativeEvent.isComposing) return

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault() // otherwise the cursor jumps to the start or end of the text
      setOpen(true)
      // The places are -1 (the box itself) to the last row. After the last one it starts again.
      const step = event.key === 'ArrowDown' ? 1 : -1
      const places = links.length + 1
      setActive(((active + 1 + step + places) % places) - 1)
    } else if (event.key === 'Enter' && links[active]) {
      event.preventDefault()
      finish()
      navigate(links[active])
    } else if (event.key === 'Escape') {
      if (suggestions) closeList()
      else onClose?.(false)
    } else if (event.key === 'Tab') {
      closeList()
    }
  }

  /** Closes the list when the focus goes somewhere else on the page. */
  function leave(event: FocusEvent) {
    if (!event.currentTarget.contains(event.relatedTarget)) closeList()
  }

  return (
    <>
      {suggestions && <div aria-hidden="true" onClick={closeList} className="fixed inset-0 bg-black/55" />}

      <div onBlur={leave} className="relative">
        <form
          role="search"
          onSubmit={submit}
          className={`flex items-center gap-2 bg-brand ${
            onClose ? 'h-[55px] border-b border-card px-3' : 'h-12 border border-white pr-4 pl-2 focus-within:bg-card lg:h-[57px]'
          }`}
        >
          {onClose ? (
            <button type="button" onClick={() => onClose(false)} aria-label="Close search" className="p-2">
              <BackIcon className="size-5" />
            </button>
          ) : (
            <button type="submit" aria-label="Search" className="p-2">
              <SearchIcon className="size-6" />
            </button>
          )}
          <input
            ref={input}
            role="combobox"
            aria-label="Search by name"
            aria-autocomplete="list"
            aria-expanded={links.length > 0}
            aria-controls={links.length > 0 ? listId : undefined}
            aria-activedescendant={links[active] ? `${listId}-${active}` : undefined}
            value={text}
            onChange={(event) => change(event.target.value)}
            onClick={() => setOpen(true)}
            onKeyDown={pressKey}
            autoFocus={onClose !== undefined}
            maxLength={100}
            autoComplete="off"
            enterKeyHint="search" // the label of the Enter key on phones
            placeholder="Search for games, top-ups and more"
            className="min-w-0 flex-1 font-bold outline-none placeholder:text-soft/90 lg:text-[19px]"
          />
          {text && (
            <button type="button" onClick={clear} aria-label="Clear search" className="p-1">
              <CloseIcon className="size-5" />
            </button>
          )}
        </form>

        {suggestions && <SearchSuggestions id={listId} suggestions={suggestions} active={active} onChoose={finish} />}

        {/* Read out by screen readers when it changes. It must exist before that, so it is always here. */}
        <p role="status" className="sr-only">
          {suggestions?.upToDate && (suggestions.total > 0 ? `${suggestions.total} products found. Use the arrow keys to choose.` : 'Nothing found.')}
        </p>
      </div>
    </>
  )
}
