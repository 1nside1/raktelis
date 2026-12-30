import type { ReactNode } from 'react'
import { Link } from 'react-router'
import Logo from '../layout/Logo'
import SmallFooter from '../layout/SmallFooter'
import { BackIcon, CheckIcon } from '../ui/icons'

const STEPS = ['Cart', 'Payment', 'Get your product']

type Props = {
  title: string
  step: 1 | 2 | 3
  children: ReactNode
}

/** The simple frame of the cart, payment and order pages: three steps instead of the menu and the search. */
export default function CheckoutFrame({ title, step, children }: Props) {
  return (
    <div className="flex min-h-screen flex-col bg-chip text-white lg:bg-brand">
      <title>{`${title} | Raktelis`}</title>
      <header className="bg-brand lg:bg-bar">
        <div className="mx-auto flex h-[55px] max-w-[1240px] items-center justify-between px-5 lg:h-[94px]">
          <div className={`flex items-center gap-4 lg:hidden ${step === 1 ? 'order-last' : ''}`}>
            {step === 2 && (
              <Link to="/cart" aria-label="Back to the cart" className="-ml-1 p-1 hover:text-accent">
                <BackIcon className="size-5" />
              </Link>
            )}
            <p className="font-bold">{STEPS[step - 1]}</p>
          </div>
          <Link to="/" aria-label="Raktelis, go to the homepage">
            <Logo />
          </Link>
          <Steps current={step} />
          <p className="text-sm font-medium max-lg:hidden">English | EUR</p>
        </div>
      </header>
      <main className="mx-auto flex w-full max-w-[1050px] flex-1 flex-col lg:px-5 lg:py-10">{children}</main>
      <SmallFooter className="bg-card py-[30px] text-soft" />
    </div>
  )
}

/** Finished steps get a tick, the current one is filled, and the ones to come are faded. */
function Steps({ current }: { current: number }) {
  return (
    <ol className="mr-[105px] ml-[40px] flex flex-1 items-center text-xs font-semibold max-lg:hidden">
      {STEPS.map((label, index) => {
        const number = index + 1
        const done = number < current
        const isCurrent = number === current
        const color = done ? 'text-white' : isCurrent ? 'text-region' : 'text-white/40'

        return (
          <li key={label} aria-current={isCurrent ? 'step' : undefined} className={`flex items-center ${color} ${number < 3 ? 'flex-1' : ''} ${number > current + 1 ? 'opacity-50' : ''}`}>
            {done ? (
              <CheckIcon className="size-6 text-region" />
            ) : (
              <span className={`flex size-6 items-center justify-center rounded-full font-bold ${isCurrent ? 'bg-region text-black' : 'bg-white/40 text-bar'}`}>{number}</span>
            )}
            <span className="ml-[10px]">{label}</span>
            {number < 3 && <span className={`mx-[10px] h-px flex-1 ${done ? 'bg-region' : 'bg-white/40'}`} />}
          </li>
        )
      })}
    </ol>
  )
}
