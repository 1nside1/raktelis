import assert from 'node:assert/strict'
import { test } from 'node:test'
import { forget, recall, remember } from '../src/catalogMemory.ts'

test('public catalog answers are remembered, each under its own address', () => {
  for (const path of ['/home/blocks', '/home/blocks/deals', '/products?platform=steam', '/products/portal/offers', '/filters?']) {
    remember(path, { path })
    assert.deepEqual(recall(path), { path })
  }
  assert.equal(recall('/products?platform=gog'), null)
})

test('orders, sign-in and the cart are never remembered', () => {
  for (const path of ['/orders', '/orders?page=1', '/orders/1', '/orders/by-token/1', '/auth/me', '/cart/quote', '/productsx']) {
    remember(path, { secret: true })
    assert.equal(recall(path), null, path)
  }
})

test('a new answer replaces the old one, and a failed request removes it', () => {
  remember('/products/portal', { price_cents: 500 })
  remember('/products/portal', { price_cents: 700 })
  assert.deepEqual(recall('/products/portal'), { price_cents: 700 })

  forget('/products/portal')
  assert.equal(recall('/products/portal'), null)
})
