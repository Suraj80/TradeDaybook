import test from 'node:test'
import assert from 'node:assert/strict'
import { currentIstDateTime, effectiveActivity, effectiveResult, normalizeTrade, retrospectiveSetup, tradeBody } from './journal.js'
import { dayHeadline } from './dayOverview.js'

test('trade form restores zero results and does not submit server-owned snapshots', () => {
  const form = normalizeTrade({ trading_date: '2026-12-15', net_pnl: '0.00', charges: '0.00', revision: 3, planned_setup: { trigger: 'Original' } })
  assert.equal(form.entry_at, '2026-12-15T09:00')
  const body = tradeBody(form)
  assert.equal(body.net_pnl, '0.00')
  assert.equal(body.charges, '0.00')
  assert.equal(body.revision, 3)
  assert.equal(body.setup_key, null)
  assert.equal('planned_setup' in body, false)
})

test('empty trade fields remain missing and pending attachments are submitted', () => {
  const form = normalizeTrade(null)
  form.pendingImages = ['pending attachment']
  const body = tradeBody(form)
  assert.equal(body.net_pnl, null)
  assert.equal(body.exit_at, null)
  assert.deepEqual(body.images, ['pending attachment'])
})

test('trade types restore and serialize without assigning a type to older trades', () => {
  assert.equal(normalizeTrade({}).trade_type, '')
  assert.equal(tradeBody(normalizeTrade({})).trade_type, null)
  for (const type of ['Intraday', 'Swing']) assert.equal(tradeBody(normalizeTrade({ trade_type: type })).trade_type, type)
})

test('retrospective associations compare setup save time with IST entry', () => {
  assert.equal(retrospectiveSetup({ saved_at: '2026-12-15T04:29:00Z' }, '2026-12-15T10:00'), false)
  assert.equal(retrospectiveSetup({ saved_at: '2026-12-15T04:31:00Z' }, '2026-12-15T10:00'), true)
  assert.equal(retrospectiveSetup(null, '2026-12-15T10:00'), false)
})

test('journal results replace daily manual values even when no result is known', () => {
  assert.equal(effectiveResult({ pnl_source: 'journal', effective_net_pnl: null, net_pnl: '500.00' }), null)
  assert.equal(effectiveResult({ pnl_source: 'journal', effective_net_pnl: '0.00', net_pnl: '500.00' }), '0.00')
  assert.equal(effectiveResult({ net_pnl: '500.00' }), '500.00')
  assert.equal(effectiveActivity({ effective_activity: 'Traded', activity: 'No trade' }), 'Traded')
})

test('overview distinguishes logged trades from a completed daily review', () => {
  assert.equal(dayHeadline(null, null, { journal: { trade_count: 1 } }), 'Trades recorded · post-market review not saved')
  assert.equal(dayHeadline(null, null, { saved_at: '2026-12-15', effective_activity: 'Traded', activity: 'No trade' }), 'Traded · review saved')
})

test('exit-time limit uses IST with minute precision across date boundaries', () => {
  assert.equal(currentIstDateTime(new Date('2026-12-15T18:29:59Z')), '2026-12-15T23:59')
  assert.equal(currentIstDateTime(new Date('2026-12-15T18:30:00Z')), '2026-12-16T00:00')
  assert.equal(currentIstDateTime(new Date('2026-12-15T09:30:00Z')), '2026-12-15T15:00')
})
