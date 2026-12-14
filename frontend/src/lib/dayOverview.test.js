import test from 'node:test'
import assert from 'node:assert/strict'
import { dayHeadline, dayStatus, fullTradingDate } from './dayOverview.js'

const saved = { saved_at: '2026-12-15T04:30:00.000000Z' }

test('missing and unavailable sections are distinguishable from saved records', () => {
  assert.equal(dayStatus(null, false), 'Not saved')
  assert.equal(dayStatus({ saved_at: null }, false), 'Not saved')
  assert.equal(dayStatus(saved, false), 'Saved')
  assert.equal(dayStatus(null, true), 'Could not load')
  assert.equal(dayStatus(saved, true), 'Could not load')
})

test('the day headline describes preparation, planning and review without inventing completion', () => {
  assert.equal(dayHeadline(null, null, null), 'No analysis saved for this date yet')
  assert.equal(dayHeadline(saved, null, null), 'Pre-market preparation saved · trading plan not saved')
  assert.equal(dayHeadline(saved, saved, null), 'Trading plan saved · post-market review not saved')
  assert.equal(dayHeadline(saved, saved, saved), 'Review saved · activity not recorded')
  assert.equal(dayHeadline(saved, saved, { ...saved, activity: 'Traded' }), 'Traded · review saved')
  assert.equal(dayHeadline(null, null, { ...saved, activity: 'No trade' }), 'No-trade day · review saved')
})

test('a failed fetch cannot appear as a day with no saved data', () => {
  assert.equal(dayHeadline(null, null, null, true), 'Some sections could not be loaded. Retry to see the complete day.')
})

test('the day heading uses the explicit IST trading date', () => {
  assert.equal(fullTradingDate('2026-12-15'), 'Tuesday, 15 December 2026')
})
