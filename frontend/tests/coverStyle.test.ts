import assert from 'node:assert/strict'
import { test } from 'node:test'
import { coverStyle } from '../src/coverStyle.ts'

test('the value of a gift card is separated from its name', () => {
  const style = coverStyle('Steam Gift Card 20 EUR')

  assert.equal(style.name, 'Steam Gift Card')
  assert.equal(style.amount, '20 EUR')
  assert.equal(coverStyle('Fortnite 2800 V-Bucks').amount, '2800 V-Bucks')
})

test('a number in the title of a game is not a value', () => {
  for (const title of ['PAYDAY 2', 'Farming Simulator 25', 'Cyberpunk 2077', 'The Witcher 3: Wild Hunt', 'Persona 5 Royal']) {
    assert.equal(coverStyle(title).amount, null, title)
    assert.equal(coverStyle(title).name, title)
  }
})

test('related products share a colour and a shape', () => {
  const [small, large] = [coverStyle('Steam Gift Card 10 EUR'), coverStyle('Steam Gift Card 50 EUR')]

  assert.equal(small.color, large.color)
  assert.equal(small.shape, large.shape)
  assert.notEqual(small.color, coverStyle('PlayStation Store Card 20 USD').color)
})
