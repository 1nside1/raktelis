import assert from 'node:assert/strict'
import { test } from 'node:test'
import { usefulOptions } from '../src/filterGroups.ts'

const rpg = { slug: 'rpg', name: 'RPG', count: 3 }
const racing = { slug: 'racing', name: 'Racing', count: 0 }

test('a choice without products is hidden, unless it is ticked', () => {
  assert.deepEqual(usefulOptions([rpg, racing], []), [rpg])
  assert.deepEqual(usefulOptions([rpg, racing], ['racing']), [rpg, racing])
  assert.deepEqual(usefulOptions([racing], []), [])
})
