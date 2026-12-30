const euros = new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR' })

/** 1174 becomes "€11.74". */
export function formatPrice(cents: number): string {
  return euros.format(cents / 100)
}

const dates = new Intl.DateTimeFormat('en-GB', { dateStyle: 'long', timeZone: 'UTC' })

/** "2015-04-14" becomes "14 April 2015". */
export function formatDate(date: string): string {
  return dates.format(new Date(date))
}

const datesWithTime = new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium', timeStyle: 'short' })

/** "2026-12-30T10:00:00Z" becomes "30 Dec 2026, 12:00", in the visitor's own time zone. */
export function formatDateTime(date: string): string {
  return datesWithTime.format(new Date(date))
}
