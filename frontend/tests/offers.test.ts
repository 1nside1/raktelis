import assert from 'node:assert/strict'
import { test } from 'node:test'
import type { OfferData } from '../src/api/types.ts'
import { bestOfferId, offersLabel, sortOffers } from '../src/offers.ts'

function offer(id: number, price: number, rating: number, sales: number): OfferData {
  const seller = { name: `Seller ${id}`, rating, sales_count: sales, is_verified: true }
  return { id, price_cents: price, list_price_cents: null, discount_percent: null, stock: 1, seller }
}

const ids = (offers: OfferData[]) => offers.map(({ id }) => id)
const offers = [offer(1, 700, 9.9, 10), offer(2, 500, 9.1, 30), offer(3, 600, 9.5, 20)]

test('offers can be sorted by price, rating and sales', () => {
  assert.deepEqual(ids(sortOffers(offers, '')), [2, 3, 1])
  assert.deepEqual(ids(sortOffers(offers, 'rating')), [1, 3, 2])
  assert.deepEqual(ids(sortOffers(offers, 'sales')), [2, 3, 1])
})

test('sorting makes a copy and leaves the original list alone', () => {
  sortOffers(offers, '')
  assert.deepEqual(ids(offers), [1, 2, 3])
})

test('equal ratings and sales are settled by the price, and equal prices by the id', () => {
  const equal = [offer(3, 500, 9.5, 10), offer(2, 500, 9.5, 10), offer(1, 900, 9.5, 10)]

  for (const sort of ['', 'rating', 'sales']) {
    assert.deepEqual(ids(sortOffers(equal, sort)), [2, 3, 1])
    assert.deepEqual(ids(sortOffers(equal.toReversed(), sort)), [2, 3, 1])
  }
})

test('the best price stays on the same offer in every order, also when two are equally cheap', () => {
  const tie = [offer(8, 500, 9.9, 90), offer(5, 500, 9.1, 10), offer(9, 800, 9.8, 50)]

  for (const sort of ['', 'rating', 'sales']) {
    assert.equal(bestOfferId(sortOffers(offers, sort)), 2)
    assert.equal(bestOfferId(sortOffers(tie, sort)), 5)
  }
})

test('one offer or none has no best price', () => {
  assert.equal(bestOfferId([offers[0]]), null)
  assert.equal(bestOfferId([]), null)
})

test('the link to the offers says how many there are, once that is known', () => {
  assert.equal(offersLabel(undefined), 'See all offers')
  assert.equal(offersLabel(0), 'See all offers')
  assert.equal(offersLabel(1), 'See the offer')
  assert.equal(offersLabel(4), 'See all 4 offers')
})
