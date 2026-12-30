import { useState, type ReactNode } from 'react'
import { Link, useSearchParams } from 'react-router'
import type { FilterGroup, FilterOptions, ProductPage } from '../api/types'
import Container from '../components/layout/Container'
import ProductCard from '../components/product/ProductCard'
import ActiveFilters from '../components/store/ActiveFilters'
import FilterPanel from '../components/store/FilterPanel'
import NothingFound from '../components/store/NothingFound'
import Pagination from '../components/store/Pagination'
import SortSelect from '../components/store/SortSelect'
import Drawer from '../components/ui/Drawer'
import { ChevronIcon, FilterIcon } from '../components/ui/icons'
import { FILTER_GROUPS, usefulOptions } from '../filterGroups'
import { useApi } from '../hooks/useApi'
import { useStoreFilters } from '../hooks/useStoreFilters'
import { searchLink } from '../links'

export default function StorePage() {
  const { params, selected } = useStoreFilters()
  // The address has the same names as the API, so it can be passed on as it is.
  const products = useApi<ProductPage>(`/products?${params}`)
  const filters = useApi<FilterOptions>(`/filters?${params}`)
  // Which filters are open on a phone: all of them, one group, or none.
  const [openPanel, setOpenPanel] = useState<FilterGroup | 'all' | null>(null)

  const text = params.get('q') ?? ''
  const total = products.data?.meta.total
  // When the search text matches nothing at all, there is nothing to filter or sort.
  const nothingFound = products.data?.meta.match === 'none' && !products.loading
  const chosenCount =
    FILTER_GROUPS.reduce((sum, { group }) => sum + selected(group).length, 0) +
    ['min_price', 'max_price', 'sort'].filter((name) => params.has(name)).length

  const pill = 'flex h-[38px] shrink-0 items-center gap-2 rounded-full bg-chip px-[15px] text-sm font-medium hover:text-accent'

  return (
    <Container>
      <title>{`${text ? `Search: ${text}` : 'Store'} | Raktelis`}</title>
      <h1 className="mb-[27px] text-2xl leading-[30px] font-bold lg:mb-[30px] lg:text-[30px] lg:leading-[38px]">
        Games, Gift Cards & Top-Ups | Best Deals
      </h1>

      <div className="flex items-start gap-5">
        {!nothingFound && (
          <aside aria-label="Filters" className="hidden w-[220px] shrink-0 lg:block">
            {filters.data && <FilterPanel options={filters.data} />}
          </aside>
        )}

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
            {!nothingFound && (
              <div className="hidden lg:block lg:text-base">
                <SortSelect />
              </div>
            )}
          </div>

          {!nothingFound && (
            <div className="-mx-5 mb-5 flex items-center gap-3 overflow-x-auto px-5 [scrollbar-width:none] lg:hidden">
              <button type="button" onClick={() => setOpenPanel('all')} className={pill}>
                <FilterIcon className="size-[18px]" />
                Sort and filter{chosenCount > 0 && ` (${chosenCount})`}
              </button>
              <span className="h-7 border-l border-white" />
              {FILTER_GROUPS.filter(({ group }) => !filters.data || usefulOptions(filters.data[group], selected(group)).length > 0).map(({ group, label }) => (
                <button key={group} type="button" onClick={() => setOpenPanel(group)} className={pill}>
                  {label}
                  {selected(group).length > 0 && ` (${selected(group).length})`}
                  <ChevronIcon className="size-4" />
                </button>
              ))}
            </div>
          )}

          <ProductGrid {...products} text={text} />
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

type ProductGridProps = { data: ProductPage | null; failed: boolean; loading: boolean; text: string }

/** The products, or a message when there are none. */
function ProductGrid({ data, failed, loading, text }: ProductGridProps) {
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

  // An empty answer belongs to the previous search, so it says nothing about the one that is loading.
  if (!data || (loading && data.data.length === 0)) {
    return (
      <div aria-hidden="true" className={grid}>
        {Array.from({ length: 8 }, (_, index) => (
          <div key={index} className="h-[142px] animate-pulse min-[410px]:h-[172px] bg-panel md:h-[435px]" />
        ))}
      </div>
    )
  }

  if (data.meta.match === 'none') return <NothingFound text={text} />

  // An address such as ?page=999, typed by hand or from an old link.
  if (data.data.length === 0 && data.meta.total > 0) {
    return (
      <Message title="This page does not exist">
        The list has {data.meta.last_page} {data.meta.last_page === 1 ? 'page' : 'pages'}. <FirstPageLink />.
      </Message>
    )
  }

  if (data.data.length === 0 && text) {
    return (
      <Message title="No products match these filters">
        There are products for “{text}”, but not with these filters.{' '}
        <Link to={searchLink(text)} className="text-accent underline">
          Clear the filters and keep the search
        </Link>
        .
      </Message>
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
      {data.meta.match === 'similar' && !loading && (
        <p className="mb-5 bg-bar px-5 py-3 wrap-anywhere">No exact matches for “{text}”. Showing similar products.</p>
      )}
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

/** Page 1 of the same list: the search, the filters and the sorting stay. */
function FirstPageLink() {
  const [params] = useSearchParams()
  const next = new URLSearchParams(params)
  next.delete('page')

  return (
    <Link to={`/store?${next}`} className="text-accent underline">
      Go to page 1
    </Link>
  )
}

function ResetLink() {
  return (
    <Link to="/store" className="text-accent underline">
      show all products
    </Link>
  )
}
