import test from 'node:test'
import assert from 'node:assert/strict'
import { adjacentMonth, dayResultNote, monthCells, monthTitle, resultTone } from './calendar.js'

test('calendar starts on Monday and includes every day once with complete weeks', () => {
  const cells = monthCells('2026-12')
  assert.equal(cells[0], null)
  assert.equal(cells[1], '2026-12-01')
  assert.equal(cells.filter(Boolean).length, 31)
  assert.equal(cells.length, 35)
  assert.equal(cells[31], '2026-12-31')
  assert.equal(new Set(cells.filter(Boolean)).size, 31)
})

test('calendar handles leap years and months needing six weeks', () => {
  assert.equal(monthCells('2028-02').filter(Boolean).at(-1), '2028-02-29')
  assert.equal(monthCells('2027-02').filter(Boolean).length, 28)
  assert.equal(monthCells('2026-03').length, 42)
  assert.equal(monthCells('2026-06')[0], '2026-06-01')
})

test('month navigation crosses years and stays in the supported date range', () => {
  assert.equal(adjacentMonth('2026-12', 1), '2027-01')
  assert.equal(adjacentMonth('2027-01', -1), '2026-12')
  assert.equal(adjacentMonth('1000-01', -1), null)
  assert.equal(adjacentMonth('9999-12', 1), null)
  assert.equal(monthTitle('2026-12'), 'December 2026')
})

test('missing results and breakeven remain neutral', () => {
  assert.equal(resultTone(null), 'neutral')
  assert.equal(resultTone('0.00'), 'neutral')
  assert.equal(resultTone('-25.00'), 'negative')
  assert.equal(resultTone('25.00'), 'positive')
})

test('day notes distinguish incomplete, manual, open and closed results', () => {
  assert.equal(dayResultNote({ provisional: true, pnl_source: 'journal', open_count: 1 }), 'Incomplete result')
  assert.equal(dayResultNote({ pnl_source: 'manual', trade_count: 0 }), 'Manual daily result')
  assert.equal(dayResultNote({ open_count: 2, trade_count: 3 }), '2 open')
  assert.equal(dayResultNote({ open_count: 0, trade_count: 2, closed_count: 2 }), '2 closed')
  assert.equal(dayResultNote({ trade_count: 0 }), '')
})
