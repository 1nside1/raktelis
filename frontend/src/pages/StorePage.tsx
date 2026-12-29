import { useState, type ReactNode } from 'react'
import { Link } from 'react-router'
import type { FilterGroup, FilterOptions, ProductPage } from '../api/types'
import Container from '../components/layout/Container'
import ProductCard from '../components/product/ProductCard'
import ActiveFilters from '../components/store/ActiveFilters'
import FilterPanel from '../components/store/FilterPanel'
import Pagination from '../components/store/Pagination'
import SortSelect from '../components/store/SortSelect'
import Drawer from '../components/ui/Drawer'
import { ChevronIcon, FilterIcon } from '../components/ui/icons'
import { useApi } from '../hooks/useApi'
import { useStoreFilters } from '../hooks/useStoreFilters'

const PHONE_BUTTONS: { group: FilterGroup; title: string }[] = [
  { group: 'type', title: 'Type' },
  { group: 'platform', title: 'Platform' },
  { group: 'genre', title: 'Genre' },
  { group: 'region', title: 'Region' },
]

export default function StorePage() {
  const { params, selected } = useStoreFilters()
  // The address has the same names as the API, so it can be passed on as it is.
  const products = useApi<ProductPage>(`/products?${params}`)
  const filters = useApi<FilterOptions>(`/filters?${params}`)
  // Which filters are open on a phone: all of them, one group, or none.
  const [openPanel, setOpenPanel] = useState<FilterGroup | 'all' | null>(null)

  const total = products.data?.meta.total
  const chosenCount =
    PHONE_BUTTONS.reduce((sum, { group }) => sum + selected(group).length, 0) +
    ['min_price', 'max_price', 'sort'].filter((name) => params.has(name)).length

  const pill = 'flex h-[38px] shrink-0 items-center gap-2 rounded-full bg-chip px-[15px] text-sm font-medium hover:text-accent'

  return (
    <Container>
      <h1 className="mb-[27px] text-2xl leading-[30px] font-bold lg:mb-[30px] lg:text-[30px] lg:leading-[38px]">
        Games, Gift Cards & Top-Ups | Best Deals
      </h1>

      <div className="flex items-start gap-5">
        <aside aria-label="Filters" className="hidden w-[220px] shrink-0 lg:block">
          {filters.data && <FilterPanel options={filters.data} />}
        </aside>

        <section aria-label="Products" className="min-w-0 flex-1">
          <ActiveFilters options={filters.data} />

          <div className="mb-[18px] flex h-6 items-center justify-between text-sm text-soft lg:mb-[34px] lg:h-4 lg:font-medium lg:text-white">
            <p role="status">
              {total !== undefined && (
                <>
                  Results found: <span className="lg:font-bold">{total}</span>
                </>
              )}
            </p>
            <div className="hidden lg:block lg:text-base">
              <SortSelect />
            </div>
          </div>

          <div className="-mx-5 mb-5 flex items-center gap-3 overflow-x-auto px-5 [scrollbar-width:none] lg:hidden">
            <button type="button" onClick={() => setOpenPanel('all')} className={pill}>
              <FilterIcon className="size-[18px]" />
              Sort and filter{chosenCount > 0 && ` (${chosenCount})`}
            </button>
            <span className="h-7 border-l border-white" />
            {PHONE_BUTTONS.map(({ group, title }) => (
              <button key={group} type="button" onClick={() => setOpenPanel(group)} className={pill}>
                {title}
                {selected(group).length > 0 && ` (${selected(group).length})`}
                <ChevronIcon className="size-4" />
              </button>
            ))}
          </div>

          <ProductGrid {...products} />
        </section>
      </div>

      {openPanel && (
        <Drawer
          title={<h2 className="font-bold">Sort and filter</h2>}
          label="Sort and filter"
          onClose={() => setOpenPanel(null)}
          className="w-[300px] bg-panel"
        >
          {filters.data && <FilterPanel options={filters.data} only={openPanel === 'all' ? undefined : openPanel} />}
          <div className="sticky bottom-0 border-t-2 border-brand bg-panel p-5">
            <button type="button" onClick={() => setOpenPanel(null)} className="w-full bg-accent py-3 font-semibold text-black">
              Show {total ?? ''} results
            </button>
          </div>
        </Drawer>
      )}
    </Container>
  )
}

type ProductGridProps = { data: ProductPage | null; failed: boolean; loading: boolean }

/** The products, or a message when there are none. */
function ProductGrid({ data, failed, loading }: ProductGridProps) {
  const grid = 'grid gap-[15px] md:grid-cols-3 md:gap-5 xl:grid-cols-4'

  if (failed) {
    return (
      <Message title="The products could not be loaded">
        <button type="button" onClick={() => window.location.reload()} className="text-accent underline">
          Try again
        </button>{' '}
        or <ResetLink />.
      </Message>
    )
  }

  if (!data) {
    return (
      <div aria-hidden="true" className={grid}>
        {Array.from({ length: 8 }, (_, index) => (
          <div key={index} className="h-[142px] animate-pulse min-[410px]:h-[172px] bg-panel md:h-[435px]" />
        ))}
      </div>
    )
  }

  if (data.data.length === 0) {
    return (
      <Message title="No products found">
        Try other words or fewer filters, or <ResetLink />.
      </Message>
    )
  }

  return (
    <div className={loading ? 'opacity-60' : ''}>
      <div className={grid}>
        {data.data.map((product) => (
          <ProductCard key={product.slug} product={product} />
        ))}
      </div>
      <Pagination current={data.meta.current_page} last={data.meta.last_page} />
    </div>
  )
}

function Message({ title, children }: { title: string; children: ReactNode }) {
  return (
    <div className="bg-bar px-5 py-14 text-center">
      <h2 className="mb-2 text-xl font-bold">{title}</h2>
      <p className="text-soft">{children}</p>
    </div>
  )
}

function ResetLink() {
  return (
    <Link to="/store" className="text-accent underline">
      show all products
    </Link>
  )
}
