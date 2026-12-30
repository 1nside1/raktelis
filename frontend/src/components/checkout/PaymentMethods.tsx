import { CardIcon, WalletIcon, WarningIcon } from '../ui/icons'

/** The server knows the same three, in PaymentMethod.php. None of them asks for real payment details. */
const METHODS = [
  { value: 'demo_card', name: 'Demo card', text: 'The payment is always approved', Icon: CardIcon },
  { value: 'demo_wallet', name: 'Demo wallet', text: 'The payment is always approved', Icon: WalletIcon },
  { value: 'demo_declined_card', name: 'Demo card, always declined', text: 'Shows what happens when a bank says no', Icon: WarningIcon },
]

type Props = { chosen: string; onChoose: (method: string) => void; disabled: boolean }

/** Real radio buttons under our own look, so the arrow keys and screen readers work. */
export default function PaymentMethods({ chosen, onChoose, disabled }: Props) {
  return (
    <fieldset disabled={disabled} className="grid content-start lg:gap-[10px]">
      <legend className="sr-only">How do you want to pay?</legend>
      {METHODS.map(({ value, name, text, Icon }) => (
        <label
          key={value}
          className="flex h-20 cursor-pointer items-center bg-bar px-[15px] hover:bg-chip has-focus-visible:outline-2 has-focus-visible:outline-accent max-lg:border-b max-lg:border-brand lg:pl-5"
        >
          <input type="radio" name="method" value={value} checked={chosen === value} onChange={() => onChoose(value)} className="peer sr-only" />
          <span className="flex h-[50px] w-[110px] shrink-0 items-center justify-center rounded bg-white text-bar">
            <Icon className="size-8" />
          </span>
          <span className="ml-[15px] flex-1 pr-3 lg:ml-5">
            <span className="block text-sm leading-[15px] font-bold">{name}</span>
            <span className="mt-[5px] block text-xs leading-[14px] font-semibold text-white/70">{text}</span>
          </span>
          <span className="flex size-5 items-center justify-center rounded-full border-2 border-white/80 after:size-[10px] after:rounded-full peer-checked:border-accent peer-checked:after:bg-accent" />
        </label>
      ))}
    </fieldset>
  )
}
