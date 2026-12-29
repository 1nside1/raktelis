import type { HomeBlockInfo, ProductCardData } from '../../api/types'
import { useApi } from '../../hooks/useApi'
import ProductCard from '../product/ProductCard'
import BlockError from './BlockError'
import BlockSection from './BlockSection'
import Carousel from './Carousel'

/** A row of product cards. Best sellers, deals and gift cards look the same and differ only in their data. */
export default function ProductsBlock({ block }: { block: HomeBlockInfo }) {
  const { data, failed, retry } = useApi<{ data: ProductCardData[] }>(`/home/blocks/${block.type}`)

  if (failed) return <BlockError title={block.title} onRetry={retry} />
  if (data?.data.length === 0) return null

  return (
    <BlockSection title={block.title} link={block.link}>
      <Carousel>
        {data
          ? data.data.map((product) => <ProductCard key={product.slug} product={product} />)
          : Array.from({ length: 6 }, (_, index) => (
              <div key={index} aria-hidden="true" className="h-[142px] animate-pulse bg-panel min-[410px]:h-[172px] md:h-[422px]" />
            ))}
      </Carousel>
    </BlockSection>
  )
}
