import type { ReactNode } from 'react'
import { Link } from 'react-router'
import { activationSteps } from '../../activation'
import type { ProductDetails } from '../../api/types'
import { formatDate } from '../../format'

/** Description, activation guide and the smaller details. */
export default function ProductInfo({ product }: { product: ProductDetails }) {
  // Gift cards have no developer, publisher or release date, so empty rows are left out.
  const details = [
    { label: 'Release date', value: product.release_date && formatDate(product.release_date) },
    { label: 'Publisher', value: product.publisher },
    { label: 'Developer', value: product.developer },
    { label: 'Platform', value: product.platform },
    { label: 'Region', value: product.region.name },
  ].filter((detail) => detail.value)

  return (
    <div className="grid gap-[35px]">
      <Part title="Product information">
        {product.genre && (
          <Link
            to={`/store?genre=${product.genre.slug}`}
            className="mb-[18px] inline-block rounded-full bg-bar px-[11px] py-[3px] text-sm font-medium text-soft hover:text-accent"
          >
            {product.genre.name}
          </Link>
        )}
        <Panel>
          <h3 className="mb-3 font-bold">{product.title}</h3>
          <p>{product.description}</p>
        </Panel>
      </Part>

      <Part title="Activation guide" id="activation">
        <Panel>
          <ol className="list-decimal space-y-1 pl-5">
            {activationSteps(product.platform_slug).map((step) => (
              <li key={step}>{step}</li>
            ))}
          </ol>
        </Panel>
      </Part>

      <Part title="Other information">
        <Panel>
          <dl className="grid grid-cols-[max-content_1fr] gap-x-5">
            {details.map((detail) => (
              <div key={detail.label} className="contents">
                <dt className="text-right text-muted">{detail.label}</dt>
                <dd>{detail.value}</dd>
              </div>
            ))}
          </dl>
        </Panel>
      </Part>
    </div>
  )
}

function Part({ title, id, children }: { title: string; id?: string; children: ReactNode }) {
  return (
    <section id={id} className="scroll-mt-20">
      <h2 className="mb-[18px] text-lg leading-[23px] font-bold">{title}</h2>
      {children}
    </section>
  )
}

function Panel({ children }: { children: ReactNode }) {
  return <div className="bg-bar p-5 text-sm leading-[22px] text-link max-lg:-mx-5">{children}</div>
}
