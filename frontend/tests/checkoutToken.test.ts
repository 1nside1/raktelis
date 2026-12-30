import assert from 'node:assert/strict'
import { beforeEach, test } from 'node:test'
import { forgetToken, savedToken, tokenFor } from '../src/checkoutToken.ts'

// Node has no browser storage, so this small object plays its part. "blocked" is a browser that refuses it.
let storage: Record<string, string> = {}
let blocked = false

Object.defineProperty(globalThis, 'localStorage', {
  value: {
    getItem: (key: string) => storage[key] ?? null,
    setItem: (key: string, value: string) => {
      if (blocked) throw new Error('Storage is blocked')
      storage[key] = value
    },
  },
})

const portal = { offerId: 1, quantity: 1, price: 500 }
const doom = { offerId: 2, quantity: 2, price: 700 }

beforeEach(() => {
  storage = {}
  blocked = false
})

test('a double click, a retry and a second tab send the same token', () => {
  const token = tokenFor([portal, doom])

  assert.match(token, /^[0-9a-f-]{36}$/)
  assert.equal(tokenFor([portal, doom]), token)
  assert.equal(tokenFor([doom, portal]), token) // the same cart in another order
  assert.equal(savedToken([portal, doom]), token)
})

test('looking at the cart makes no token', () => {
  assert.equal(savedToken([portal]), null)
  assert.deepEqual(storage, {})
})

test('a changed cart gets a new token', () => {
  const token = tokenFor([portal])

  assert.equal(savedToken([portal, doom]), null)
  assert.equal(savedToken([{ ...portal, quantity: 2 }]), null)
  assert.notEqual(tokenFor([{ ...portal, quantity: 2 }]), token)
})

for (const end of ['declined', 'cancelled', 'expired', 'paid']) {
  test(`after a ${end} order the same cart gets a new token`, () => {
    const token = tokenFor([portal])

    assert.equal(forgetToken(token), true)
    assert.equal(savedToken([portal]), null)
    assert.notEqual(tokenFor([portal]), token)
  })
}

test('looking at an old order does not end the current checkout', () => {
  const token = tokenFor([portal])

  assert.equal(forgetToken(crypto.randomUUID()), false)
  assert.equal(savedToken([portal]), token)
})

test('broken storage does no harm', () => {
  for (const text of ['{', '5', '[]', '{"cart":1,"token":2}']) {
    storage = { 'raktelis-checkout': text }
    assert.equal(savedToken([portal]), null)
  }
})

test('a retry sends the same token even when the browser blocks storage', () => {
  blocked = true
  const token = tokenFor([portal])

  assert.equal(tokenFor([portal]), token)
  assert.equal(forgetToken(token), true)
  assert.notEqual(tokenFor([portal]), token)
})
