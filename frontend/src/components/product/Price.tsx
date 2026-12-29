import { formatPrice } from '../../format'

type Props = { price: number; listPrice: number | null; discount: number | null; large?: boolean }

/** A price, with the crossed-out list price above it when there is a discount. */
export default function Price({ price, listPrice, discount, large = false }: Props) {
  return (
    <>
      {listPrice !== null && (
        <p className="text-xs leading-[18px] font-bold text-muted">
          <s>{formatPrice(listPrice)}</s> <span className="text-discount">-{discount}%</span>
        </p>
      )}
      <p className={`font-bold ${large ? 'text-[28px] leading-[34px]' : 'text-xl leading-7'}`}>{formatPrice(price)}</p>
    </>
  )
}
