import type { ReactNode } from 'react'
import { Link } from 'react-router'
import type { ProductDetails } from '../../api/types'
import { worksHere } from '../../regions'
import { CheckIcon, InfoIcon, KeyIcon, MonitorIcon, WarningIcon } from '../ui/icons'

/** The four most important facts before buying. */
export default function ProductFacts({ product }: { product: ProductDetails }) {
  const activates = worksHere(product.region.slug)

  return (
    <ul className="grid gap-x-[15px] gap-y-6 md:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
      <Fact
        icon={activates ? <CheckIcon className="size-9 text-region" /> : <WarningIcon className="size-9 text-region-limited" />}
        title={product.region.name}
      >
        {activates ? 'Can' : 'Cannot'} be activated in <span className="text-white">Lithuania</span>
      </Fact>
      <Fact icon={<MonitorIcon className="size-9" />} title={product.platform}>
        Activate on {product.platform}
        <br />
        Check the{' '}
        <Link to="#activation" className="text-accent hover:underline">
          activation guide
        </Link>
      </Fact>
      <Fact icon={<KeyIcon className="size-9" />} title="Digital key">
        This is a digital code, not a box or a disc
      </Fact>
      <Fact icon={<InfoIcon className="size-9" />} title="Demo product">
        Keys here are made up and do not work in real stores
      </Fact>
    </ul>
  )
}

function Fact({ icon, title, children }: { icon: ReactNode; title: string; children: ReactNode }) {
  return (
    <li className="flex gap-[14px]">
      {icon}
      <div>
        <h2 className="leading-5 font-bold">{title}</h2>
        <p className="mt-[3px] text-xs leading-[17px] text-soft">{children}</p>
      </div>
    </li>
  )
}
