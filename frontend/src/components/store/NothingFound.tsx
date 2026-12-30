import { Link } from 'react-router'
import type { ProductCardData } from '../../api/types'
import { useApi } from '../../hooks/useApi'
import ProductCard from '../product/ProductCard'

/** For a search text that matches no product at all. Best sellers give the visitor somewhere to go. */
export default function NothingFound({ text }: { text: string }) {
  const popular = useApi<{ data: ProductCardData[] }>('/home/blocks/best_sellers')

  return (
    <>
      <div className="px-5 py-14 text-center">
        <h2 className="mb-2 text-xl font-bold wrap-anywhere">Nothing found for “{text}”</h2>
        <p className="mb-6 text-soft">Check the spelling, or try fewer or other words.</p>
        <Link to="/store" className="inline-block bg-accent px-5 text-[15px] leading-[35px] font-bold text-black hover:brightness-110">
          Show all products
        </Link>
      </div>

      {popular.data && popular.data.data.length > 0 && (
        <section aria-labelledby="popular">
          <h2 id="popular" className="mb-5 text-2xl font-bold">
            Popular right now
          </h2>
          <div className="grid gap-[15px] md:grid-cols-3 md:gap-5 xl:grid-cols-4">
            {popular.data.data.slice(0, 4).map((product) => (
              <ProductCard key={product.slug} product={product} />
            ))}
          </div>
        </section>
      )}
    </>
  )
}
