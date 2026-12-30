import { Link } from 'react-router'
import type { ProductCardData } from '../../api/types'
import { formatPrice } from '../../format'
import type { ApiResult } from '../../hooks/useApi'
import { worksHere } from '../../regions'

type Props = {
  count: number // comes with the product, so the right space is free before the versions arrive
  versions: ApiResult<{ data: ProductCardData[] }>
}

/** The same game on other platforms and in other regions. Many products have none, and then nothing is shown. */
export default function ProductVersions({ count, versions }: Props) {
  if (count === 0) return null

  // Only this part is missing. The rest of the page has its own requests.
  if (versions.failed) {
    return (
      <p role="alert" className="text-sm text-soft">
        Other versions could not be loaded.{' '}
        <button type="button" onClick={versions.retry} className="text-accent underline">
          Try again
        </button>
      </p>
    )
  }

  return (
    <section aria-labelledby="versions">
      <h2 id="versions" className="mb-[10px] text-sm leading-[18px] font-bold">
        Other versions
      </h2>
      {/* The same columns as the facts below. Every row is 56px high, loaded or not. */}
      <ul className="grid gap-[10px] md:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
        {!versions.data &&
          Array.from({ length: count }, (_, index) => <li key={index} aria-hidden="true" className="h-14 animate-pulse bg-bar" />)}
        {versions.data?.data.map((version) => (
          <li key={version.slug}>
            <Link to={`/products/${version.slug}`} className="flex h-14 items-center justify-between gap-5 border border-white/40 bg-bar px-[15px] hover:border-accent">
              <span>
                <span className="block text-sm leading-[18px] font-bold">{version.platform}</span>
                <span className={`block text-xs leading-[18px] font-bold uppercase ${worksHere(version.region.slug) ? 'text-region' : 'text-region-limited'}`}>
                  {version.region.name}
                </span>
              </span>
              {version.price_cents === null ? (
                <span className="text-sm text-soft">Sold out</span>
              ) : (
                <span className="font-bold">{formatPrice(version.price_cents)}</span>
              )}
            </Link>
          </li>
        ))}
      </ul>
    </section>
  )
}
