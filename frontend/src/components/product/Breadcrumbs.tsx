import { Link } from 'react-router'
import type { ProductDetails } from '../../api/types'
import { ChevronIcon } from '../ui/icons'

/** The way from the store to this product. Phones leave it out, as in the design. */
export default function Breadcrumbs({ product }: { product: ProductDetails }) {
  const links = [
    { label: 'Store', to: '/store' },
    { label: product.type.name, to: `/store?type=${product.type.slug}` },
    { label: product.platform, to: `/store?type=${product.type.slug}&platform=${product.platform_slug}` },
  ]

  return (
    <nav aria-label="Breadcrumbs" className="mb-6 hidden text-sm leading-[17px] text-soft lg:block">
      <ol className="flex items-center gap-[7px]">
        {links.map((link) => (
          <li key={link.to} className="flex items-center gap-[7px]">
            <Link to={link.to} className="hover:text-accent">
              {link.label}
            </Link>
            <ChevronIcon className="size-[10px] -rotate-90" />
          </li>
        ))}
        <li aria-current="page">{product.title}</li>
      </ol>
    </nav>
  )
}
