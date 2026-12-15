import test from 'node:test'
import assert from 'node:assert/strict'
import { normalizeWeekly, shiftWeek, weekLabel, weekStart, weeklyBody } from './weekly.js'

test('review weeks run Monday to Sunday across month and year boundaries', () => {
  assert.equal(weekStart('2026-12-14'), '2026-12-14')
  assert.equal(weekStart('2026-12-20'), '2026-12-14')
  assert.equal(weekStart('2027-01-01'), '2026-12-28')
  assert.equal(shiftWeek('2026-12-28', 1), '2027-01-04')
  assert.equal(shiftWeek('2027-01-04', -1), '2026-12-28')
  assert.equal(weekLabel('2026-12-28'), '28 Dec 2026 – 3 Jan 2027')
})

test('weekly reflection serialization retains revision and allows partial notes', () => {
  const data = normalizeWeekly({ next_action: 'Wait for the candle close', revision: 2 })
  assert.deepEqual(weeklyBody(data), { went_well: null, to_improve: null, next_action: 'Wait for the candle close', revision: 2 })
  assert.deepEqual(weeklyBody(normalizeWeekly(null)), { went_well: null, to_improve: null, next_action: null, revision: 0 })
})
