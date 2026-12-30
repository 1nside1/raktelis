import type { OrderStatus } from './api/types'

/** The words for each state of an order. */
export const STATUS_LABELS: Record<OrderStatus, string> = {
  pending: 'Waiting for payment',
  paid: 'Paid',
  failed: 'Payment declined',
  cancelled: 'Cancelled',
  expired: 'Expired',
}
