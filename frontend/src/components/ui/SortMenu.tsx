import type { Sort } from '../../sorts'
import { ChevronIcon, SortIcon } from './icons'

type Props = { label: string; choices: Sort[]; value: string; onChange: (value: string) => void }

/** A list to choose the order from, for the store and for offers. index.css styles the open list. */
export default function SortMenu({ label, choices, value, onChange }: Props) {
  return (
    <div className="group relative flex items-center gap-2 font-bold hover:text-accent has-open:text-accent">
      <SortIcon className="size-5" />
      <select
        aria-label={label}
        value={value}
        onChange={(event) => onChange(event.target.value)}
        className="sort-select field-sizing-content cursor-pointer appearance-none border-0 p-0 pr-5 *:bg-chip"
      >
        {choices.map((sort) => (
          <option key={sort.value} value={sort.value}>
            {sort.label}
          </option>
        ))}
      </select>
      <ChevronIcon className="pointer-events-none absolute right-0 size-[14px] group-has-open:rotate-180" />
    </div>
  )
}
