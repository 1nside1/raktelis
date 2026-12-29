const euros = new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR' })

/** 1174 becomes "€11.74". */
export function formatPrice(cents: number): string {
  return euros.format(cents / 100)
}
