import test from 'node:test'
import assert from 'node:assert/strict'
import { hasSetupContent, newSetup, normalizePlan, normalizeReview, planBody, reviewBody, setupSummary } from './analysis.js'

test('blank cards do not increase expected trades; zero profit is a provided value', () => {
  const blank = newSetup()
  assert.equal(hasSetupContent(blank), false)
  assert.deepEqual(setupSummary([blank, newSetup({ expected_profit: '0.00' })]), {
    expected_trades: 1, expected_profit: 0, profit_incomplete: false,
  })
})

test('manual profit totals count partial setups and flag missing profit', () => {
  const setups = [newSetup({ expected_profit: '500.10' }), newSetup({ expected_profit: '700.20' }), newSetup({ notes: 'Waiting for a trigger' })]
  assert.deepEqual(setupSummary(setups), { expected_trades: 3, expected_profit: 1200.3, profit_incomplete: true })
})

test('saved or pending chart images make a setup nonempty', () => {
  const saved = newSetup({ images: [{ id: 1, url: '/private.png' }] })
  const pending = newSetup()
  pending.pendingImages = [new File(['image'], 'chart.png', { type: 'image/png' })]
  assert.equal(hasSetupContent(saved), true)
  assert.equal(hasSetupContent(pending), true)
})

test('setup serialization retains identities and field indices while omitting saved image metadata', () => {
  const state = normalizePlan({ setups: [{ key: 'existing-key', side: 'Buy', images: [{ id: 1, url: '/private.png' }] }] })
  const file = new File(['image'], 'chart.png', { type: 'image/png' })
  state.setups.unshift(newSetup())
  state.setups[1].pendingImages = [file]
  const body = planBody(state)
  assert.equal(body.setups.length, 2)
  assert.equal(body.setups[1].key, 'existing-key')
  assert.equal(body.setups[1].images[0], file)
  assert.equal(body.setups[1].entry_price, null)
  assert.equal(body.setups[1].side, 'Buy')
})

test('review serialization preserves manual losses and zero without submitting saved images', () => {
  const review = normalizeReview({ activity: 'Traded', net_pnl: '-125.50', images: [{ id: 1 }] })
  assert.equal(reviewBody(review).net_pnl, '-125.50')
  assert.equal(reviewBody(review).rating, null)
  assert.equal('images' in reviewBody(review), false)
  review.net_pnl = 0
  assert.equal(reviewBody(review).net_pnl, 0)
})
