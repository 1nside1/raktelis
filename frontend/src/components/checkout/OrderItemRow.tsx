import type { OrderItemData } from '../../api/types'
import { formatPrice } from '../../format'
import ProductCover from '../product/ProductCover'

/** One bought product, with the name and price it had when the order was placed. */
export default function OrderItemRow({ item }: { item: OrderItemData }) {
  return (
    <div className="text-xs leading-[18px]">
      <p>
        <strong>Sold by {item.seller}</strong>
      </p>
      <div className="mt-[5px] flex gap-[10px]">
        <div className="h-[70px] w-[50px] shrink-0 overflow-hidden">
          <ProductCover size="tiny" title={item.product.title} url={item.product.cover_url} />
        </div>
        <div className="flex min-w-0 flex-1 flex-col">
          <h3 className="text-sm leading-[19px] font-bold">{item.name}</h3>
          <p className="mt-[3px] text-white/70">Digital product</p>
          <p className="mt-auto flex justify-between text-sm">
            <span>
              {item.quantity} × {formatPrice(item.unit_price_cents)}
            </span>
            <strong>{formatPrice(item.total_cents)}</strong>
          </p>
        </div>
      </div>
    </div>
  )
}
