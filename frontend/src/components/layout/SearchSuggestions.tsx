import { useEffect, type ReactNode } from 'react'
import { Link } from 'react-router'
import type { ProductCardData, Suggestions } from '../../api/types'
import { formatPrice } from '../../format'
import { suggestionLinks } from '../../links'
import ProductCover from '../product/ProductCover'
import { SearchIcon } from '../ui/icons'

type Props = {
  id: string
  suggestions: Suggestions & { text: string }
  active: number // the row marked with the arrow keys, or -1
  onChoose: () => void
}

/** The marked row is darker and has a yellow line on the left. */
const marked = 'hover:bg-bar aria-selected:bg-bar aria-selected:shadow-[inset_3px_0_0_var(--color-accent)]'

/** The list under the search box. The keyboard stays in the box, and "active" says which row is marked. */
export default function SearchSuggestions({ id, suggestions, active, onChoose }: Props) {
  const { match, titles, products, total, text } = suggestions
  const links = suggestionLinks(suggestions, text)

  useEffect(() => {
    document.getElementById(`${id}-${active}`)?.scrollIntoView({ block: 'nearest' })
  }, [id, active])

  /** One row. It is a real link, so a middle click opens a new tab. */
  function row(index: number, className: string, children: ReactNode) {
    return (
      <Link
        key={index}
        id={`${id}-${index}`}
        role="option"
        aria-selected={index === active}
        tabIndex={-1}
        to={links[index]}
        onClick={onChoose}
        className={className}
      >
        {children}
      </Link>
    )
  }

  return (
    <div
      // Pressing the mouse would move the focus out of the box, which closes the list before the click arrives.
      onMouseDown={(event) => event.preventDefault()}
      className="absolute inset-x-0 top-full max-h-[calc(100dvh-90px)] overflow-y-auto overscroll-contain bg-brand max-md:h-[calc(100dvh-55px)] max-md:max-h-none"
    >
      {match === 'none' && (
        <div className="px-5 py-10 text-center">
          <p className="mb-2 text-lg font-bold wrap-anywhere">Nothing found for “{text}”</p>
          <p className="text-sm">Check the spelling or try other words.</p>
        </div>
      )}

      {match === 'similar' && <p className="border-b border-white/10 px-5 py-3 text-sm text-soft">No exact matches. Did you mean:</p>}

      {total > 0 && (
        <div role="listbox" id={id} aria-label="Search suggestions">
          <div role="group" aria-label="Searches">
            {titles.map((title, index) =>
              row(index, `flex h-10 items-center gap-[15px] border-b border-white/10 px-5 text-sm lowercase ${marked}`, (
                <>
                  <SearchIcon className="size-4" />
                  <span className="truncate">{title}</span>
                </>
              )),
            )}
          </div>
          <div role="group" aria-label="Products" className="pt-[15px]">
            {products.map((product, index) =>
              row(titles.length + index, `flex h-28 gap-[15px] px-5 py-[5px] ${marked}`, <ProductRow product={product} />),
            )}
          </div>
          <div className="p-5">
            {row(links.length - 1, 'flex h-[35px] items-center justify-center border border-white text-[15px] font-bold hover:bg-white hover:text-black aria-selected:bg-white aria-selected:text-black', (
              total === 1 ? 'Show 1 result' : `Show all ${total} results`
            ))}
          </div>
        </div>
      )}
    </div>
  )
}

function ProductRow({ product }: { product: ProductCardData }) {
  const soldOut = product.price_cents === null

  return (
    <>
      {/* A drawn cover contains the title, which screen readers would read twice. */}
      <div aria-hidden="true" className={`h-[102px] w-[72px] shrink-0 overflow-hidden ${soldOut ? 'opacity-50' : ''}`}>
        <ProductCover key={product.cover_url} title={product.title} url={product.cover_url} size="small" />
      </div>
      <div className="min-w-0 flex-1">
        <p className="inline-block rounded-full border border-region px-2 text-xs leading-[18px] text-region">Digital product</p>
        <p className="mt-[8px] line-clamp-4 text-sm leading-[17px] font-bold">{product.name}</p>
      </div>
      <div className="shrink-0 pt-[29px] text-right font-bold">
        {product.price_cents === null ? (
          <p className="text-sm">Sold out</p>
        ) : (
          <>
            <p className="text-xs leading-4 text-white/65">
              From {product.list_price_cents !== null && <s>{formatPrice(product.list_price_cents)}</s>}
            </p>
            <p className="mt-1 text-lg leading-[23px]">{formatPrice(product.price_cents)}</p>
          </>
        )}
      </div>
    </>
  )
}
