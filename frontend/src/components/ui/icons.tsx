import type { ReactNode } from 'react'

type IconProps = { className?: string }

/** Shared frame of all icons. They are decoration, so screen readers skip them. */
export function Icon({ className = 'size-6', bold = false, children }: IconProps & { bold?: boolean; children: ReactNode }) {
  return (
    <svg
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={bold ? 3 : 1.8}
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
      className={`shrink-0 ${className}`}
    >
      {children}
    </svg>
  )
}

export function SearchIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <circle cx="10.5" cy="10.5" r="8" />
      <path d="m16.5 16.5 5 5" />
    </Icon>
  )
}

export function CloseIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <path d="M4 4l16 16M20 4 4 20" />
    </Icon>
  )
}

export function MenuIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <path d="M2 5h20M2 12h20M2 19h20" />
    </Icon>
  )
}

export function ChevronIcon(props: IconProps) {
  return (
    <Icon {...props} bold>
      <path d="m4 8 8 8 8-8" />
    </Icon>
  )
}

export function FilterIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <path d="M2 5h20M2 12h20M2 19h20M16 2.5v5M8 9.5v5M13 16.5v5" />
    </Icon>
  )
}

export function SortIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <path d="M5 3v17M2 17l3 3 3-3M12 5h10M12 10h8M12 15h5M12 20h2" />
    </Icon>
  )
}

export function SoldOutIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <rect x="2" y="2" width="20" height="20" rx="2.5" />
      <path d="M6.5 10h2M15.5 10h2M8 16.5c2-2.5 6-2.5 8 0" />
    </Icon>
  )
}

export function CheckIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <circle cx="12" cy="12" r="10.5" />
      <path d="m7 12.5 3.5 3.5L17 8.5" />
    </Icon>
  )
}

export function WarningIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <circle cx="12" cy="12" r="10.5" />
      <path d="M12 6.5v7M12 17v.5" />
    </Icon>
  )
}

export function InfoIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <circle cx="12" cy="12" r="10.5" />
      <path d="M12 11v6.5M12 7v.5" />
    </Icon>
  )
}

export function KeyIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <circle cx="16" cy="8" r="6" />
      <path d="M11.5 12.5 2.5 21.5M5.5 18.5l3 3" />
    </Icon>
  )
}

export function MonitorIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <rect x="2" y="3" width="20" height="14" rx="2" />
      <path d="M8 21.5h8M12 17v4.5" />
    </Icon>
  )
}

export function CartIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <path d="M2 3h2.5l2.5 13.5h11.5M5.2 6.5H22l-1.8 6.7H6.4" />
      <path fill="currentColor" d="M9 20.5a.6.6 0 1 0 0 .1M17 20.5a.6.6 0 1 0 0 .1" />
    </Icon>
  )
}

/** A plus and a cart, for the small "Add to cart" button. */
export function AddToCartIcon() {
  return (
    <span className="flex items-center">
      <svg viewBox="0 0 12 12" stroke="currentColor" strokeWidth="3.4" aria-hidden="true" className="size-3">
        <path d="M6 0v12M0 6h12" />
      </svg>
      <CartIcon className="size-[18px]" />
    </span>
  )
}

export function UserIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <circle cx="12" cy="7" r="5" />
      <path d="M2.5 22c0-5 4-8.5 9.5-8.5s9.5 3.5 9.5 8.5" />
    </Icon>
  )
}

export function TrashIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <path d="M2.5 6h19M8 6V2.5h8V6M5 6l1 15.5h12L19 6M10 10.5v6.5M14 10.5v6.5" />
    </Icon>
  )
}

export function StarIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <path fill="currentColor" d="m12 2.5 3 6.3 6.8.9-5 4.8 1.3 6.9-6.1-3.4-6.1 3.4 1.3-6.9-5-4.8 6.8-.9z" />
    </Icon>
  )
}

export function VerifiedIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <circle cx="12" cy="12" r="10" fill="currentColor" />
      <path stroke="white" strokeWidth="2.5" d="m7.5 12.5 3 3 6-6.5" />
    </Icon>
  )
}

export function BackIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <path d="M22 12H2M9 4.5 2 12l7 7.5" />
    </Icon>
  )
}

export function CardIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <rect x="1.5" y="4.5" width="21" height="15" rx="2" />
      <path d="M1.5 9.5h21M5 15.5h5" />
    </Icon>
  )
}

export function WalletIcon(props: IconProps) {
  return (
    <Icon {...props}>
      <path d="M19.5 7V4H4a2 2 0 0 0 0 4h18v12H4a2 2 0 0 1-2-2V6" />
      <path d="M22 11.5h-5a2.5 2.5 0 0 0 0 5h5" />
    </Icon>
  )
}
