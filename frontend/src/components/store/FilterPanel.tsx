import { useState, type FocusEvent, type FormEvent, type ReactNode } from 'react'
import type { FilterGroup, FilterOption, FilterOptions } from '../../api/types'
import { useStoreFilters } from '../../hooks/useStoreFilters'
import { sortChoices } from '../../sorts'
import { ChevronIcon } from '../ui/icons'

const GROUPS: { group: FilterGroup; title: string }[] = [
  { group: 'type', title: 'Product type' },
  { group: 'platform', title: 'Platforms' },
  { group: 'genre', title: 'Genre' },
  { group: 'region', title: 'Regions' },
]

/** All filters. With "only", just that group: used by the round buttons on phones. */
export default function FilterPanel({ options, only }: { options: FilterOptions; only?: FilterGroup }) {
  const { selected } = useStoreFilters()

  return (
    <div className="divide-y-2 divide-brand bg-panel">
      {!only && <SortChoices />}
      {!only && <PriceFilter />}
      {GROUPS.filter(({ group }) => !only || group === only).map(({ group, title }) => (
        <Section key={group} title={title} chosenCount={selected(group).length}>
          <Choices group={group} options={options[group]} />
        </Section>
      ))}
    </div>
  )
}

type SectionProps = { title: string; chosenCount?: number; children: ReactNode }

/** <details> can be opened and closed without any code of ours. */
function Section({ title, chosenCount = 0, children }: SectionProps) {
  return (
    <details open className="group px-5 pt-[14px] pb-5">
      <summary className="flex cursor-pointer list-none items-center gap-2 leading-[22px] font-bold hover:text-accent">
        {title}
        {chosenCount > 0 && (
          <span className="ml-auto size-[18px] rounded-full bg-accent text-center text-[11px] leading-[18px] text-black">
            {chosenCount}
          </span>
        )}
        <ChevronIcon className={`size-[14px] group-open:rotate-180 ${chosenCount > 0 ? '' : 'ml-auto'}`} />
      </summary>
      <div className="mt-1">{children}</div>
    </details>
  )
}

function Choices({ group, options }: { group: FilterGroup; options: FilterOption[] }) {
  const { selected, toggle } = useStoreFilters()
  const [showAll, setShowAll] = useState(false)
  const chosen = selected(group)

  // Choices without products are hidden, unless they are ticked: then you must be able to untick them.
  const useful = options.filter((option) => option.count > 0 || chosen.includes(option.slug))
  const visible = showAll ? useful : useful.slice(0, 8)

  return (
    <>
      {useful.length === 0 && <p className="text-sm text-soft">Nothing to choose</p>}
      {visible.map((option) => (
        <label key={option.slug} className="group/choice flex cursor-pointer items-center gap-[15px] py-[7px] text-sm font-medium">
          <input
            type="checkbox"
            checked={chosen.includes(option.slug)}
            onChange={() => toggle(group, option.slug)}
            className="size-5 shrink-0 cursor-pointer appearance-none rounded-[3px] border-2 border-soft bg-center bg-no-repeat group-hover/choice:bg-[url(/check-hover.svg)] checked:border-accent checked:bg-accent checked:bg-[url(/check.svg)]!"
          />
          {option.name}
          <span className="ml-auto text-soft">{option.count}</span>
        </label>
      ))}
      {useful.length > 8 && (
        <button type="button" onClick={() => setShowAll(!showAll)} className="mt-2 flex items-center gap-1 text-sm font-bold text-accent">
          {showAll ? 'Show less' : `${useful.length - 8} more`}
          <ChevronIcon className={`size-3 ${showAll ? 'rotate-180' : ''}`} />
        </button>
      )}
    </>
  )
}

/** Sorting on phones. Large screens have the sort list above the products. */
function SortChoices() {
  const { params, setFilters } = useStoreFilters()

  return (
    <div className="lg:hidden">
      <Section title="Sort items">
        {sortChoices(params.has('q')).map((sort) => (
          <label key={sort.value} className="flex cursor-pointer items-center gap-[15px] py-[7px] text-sm font-medium">
            <input
              type="radio"
              name="sort"
              checked={(params.get('sort') ?? '') === sort.value}
              onChange={() => setFilters({ sort: sort.value })}
              className="size-5 shrink-0 cursor-pointer appearance-none rounded-full border-2 border-soft checked:border-accent checked:bg-accent checked:shadow-[inset_0_0_0_3px_var(--color-panel)]"
            />
            {sort.label}
          </label>
        ))}
      </Section>
    </div>
  )
}

/** People type euros, the address and the API use cents. */
function PriceFilter() {
  const { params, setFilters } = useStoreFilters()
  const min = params.get('min_price') ?? ''
  const max = params.get('max_price') ?? ''

  function apply(form: HTMLFormElement) {
    const values = new FormData(form)
    const next = { min_price: toCents(values.get('min')), max_price: toCents(values.get('max')) }

    if (next.min_price !== min || next.max_price !== max) {
      setFilters(next)
    }
  }

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    apply(event.currentTarget)
  }

  /** Applies the prices when you leave the form, but not when you go from one field to the other. */
  function leave(event: FocusEvent<HTMLFormElement>) {
    if (!event.currentTarget.contains(event.relatedTarget)) {
      apply(event.currentTarget)
    }
  }

  const fieldStyle = 'h-10 w-full min-w-0 bg-field px-3 font-medium shadow-[inset_0_1px_3px_var(--color-card)] focus:bg-[#3e1a8f]'

  return (
    <Section title="Price range (EUR)">
      <form key={`${min}-${max}`} onSubmit={submit} onBlur={leave} className="mt-[10px] flex items-center gap-[10px]">
        <input name="min" inputMode="decimal" defaultValue={toEuros(min)} aria-label="Lowest price" className={fieldStyle} />
        -
        <input name="max" inputMode="decimal" defaultValue={toEuros(max)} aria-label="Highest price" className={fieldStyle} />
        {/* A form with two fields needs a submit button, or Enter does nothing. */}
        <button type="submit" className="sr-only" tabIndex={-1}>
          Apply price
        </button>
      </form>
    </Section>
  )
}

/** "9,99" and "9.99" become "999". Anything that is not a price becomes "", which means no limit. */
function toCents(value: FormDataEntryValue | null): string {
  const text = String(value).trim().replace(',', '.')
  return /^\d{1,6}(\.\d{1,2})?$/.test(text) ? String(Math.round(Number(text) * 100)) : ''
}

function toEuros(cents: string): string {
  return cents && String(Number(cents) / 100)
}
