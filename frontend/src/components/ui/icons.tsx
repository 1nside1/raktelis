import type { ReactNode } from 'react'

type IconProps = { className?: string }

/** Shared frame of all icons. They are decoration, so screen readers skip them. */
function Icon({ className = 'size-6', bold = false, children }: IconProps & { bold?: boolean; children: ReactNode }) {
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
