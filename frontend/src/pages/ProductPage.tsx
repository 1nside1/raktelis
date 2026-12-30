import { useEffect } from 'react'
import { useLocation, useParams } from 'react-router'
import type { OfferData, ProductCardData, ProductDetails } from '../api/types'
import Container from '../components/layout/Container'
import Breadcrumbs from '../components/product/Breadcrumbs'
import OfferList from '../components/product/OfferList'
import PriceBox from '../components/product/PriceBox'
import ProductCover from '../components/product/ProductCover'
import ProductFacts from '../components/product/ProductFacts'
import ProductInfo from '../components/product/ProductInfo'
import ProductSkeleton from '../components/product/ProductSkeleton'
import ProductVersions from '../components/product/ProductVersions'
import { useApi } from '../hooks/useApi'
import NotFoundPage from './NotFoundPage'

export default function ProductPage() {
  const { slug = '' } = useParams()

  // A new key makes React start again, so one product never shows the details of another.
  return <ProductContent key={slug} slug={slug} />
}

function ProductContent({ slug }: { slug: string }) {
  const path = `/products/${encodeURIComponent(slug)}`
  const details = useApi<{ data: ProductDetails }>(path)
  const offers = useApi<{ data: OfferData[] }>(`${path}/offers`)
  const versions = useApi<{ data: ProductCardData[] }>(`${path}/versions`)

  // "View offers" on a card leads to #offers, but that part exists only after the product has loaded.
  const loaded = details.data !== null
  const { hash } = useLocation()
  useEffect(() => {
    if (loaded && hash === '#offers') document.getElementById('offers')?.scrollIntoView()
  }, [loaded, hash])

  if (details.notFound) return <NotFoundPage />

  if (details.failed) {
    return (
      <Container>
        <div role="alert" className="py-16 text-center">
          <h1 className="mb-3 text-2xl font-bold">The product could not be loaded</h1>
          <button type="button" onClick={details.retry} className="text-accent underline">
            Try again
          </button>
        </div>
      </Container>
    )
  }

  const frame = 'mx-auto w-full max-w-[1400px] px-5 pt-5 pb-10 lg:pt-[25px]'

  if (!details.data) {
    return (
      <div className={frame}>
        <ProductSkeleton />
      </div>
    )
  }

  const product = details.data.data

  return (
    <div className={frame}>
      <title>{`${product.name} | Raktelis`}</title>
      <Breadcrumbs product={product} />

      {/* .product-layout in index.css places these parts, differently on phones and on large screens. */}
      <div className="product-layout">
        <div className={`h-[108px] overflow-hidden [grid-area:cover] lg:h-[338px] ${product.price_cents === null ? 'opacity-50' : ''}`}>
          <ProductCover title={product.title} url={product.cover_url} />
        </div>
        <h1 className="font-bold [grid-area:title] max-lg:leading-6 lg:text-[26px] lg:leading-[33px]">{product.name}</h1>
        <div className="[grid-area:price] max-lg:-mx-5">
          <PriceBox product={product} offerCount={offers.data?.data.length} />
        </div>
        <div className="grid gap-[30px] [grid-area:facts] lg:self-center">
          <ProductVersions count={product.versions_count} versions={versions} />
          <ProductFacts product={product} />
        </div>
        <div id="offers" className="scroll-mt-20 [grid-area:offers] max-lg:-mx-5">
          <OfferList offers={offers} />
        </div>
        <div className="[grid-area:info]">
          <ProductInfo product={product} />
        </div>
      </div>
    </div>
  )
}
