import type { ComponentType } from 'react'
import type { HomeBlockInfo } from '../../api/types'
import ErrorBoundary from '../ui/ErrorBoundary'
import BannerBlock from './BannerBlock'
import BlockError from './BlockError'
import CategoriesBlock from './CategoriesBlock'
import ProductsBlock from './ProductsBlock'

/** Which component draws which type of block. The database decides which ones are used, and in what order. */
const COMPONENTS: Record<string, ComponentType<{ block: HomeBlockInfo }> | undefined> = {
  banner: BannerBlock,
  best_sellers: ProductsBlock,
  deals: ProductsBlock,
  gift_cards: ProductsBlock,
  categories: CategoriesBlock,
}

export default function HomeBlock({ block }: { block: HomeBlockInfo }) {
  const Block = COMPONENTS[block.type]

  if (!Block) {
    console.warn(`Unknown homepage block: ${block.type}`)
    return null
  }

  return (
    <ErrorBoundary fallback={<BlockError title={block.title} />}>
      <Block block={block} />
    </ErrorBoundary>
  )
}
