import test from 'node:test'
import assert from 'node:assert/strict'
import { dashboardChart, dashboardMoney, dashboardPeriodLabel } from './dashboard.js'

const day = (date, net, count = 1) => ({ trading_date: date, summary: { net_pnl: net, trade_count: count } })

test('chart has no invented points for missing results or empty weekends', () => {
  assert.equal(dashboardChart([day('2026-12-14', null)]), null)
  const chart = dashboardChart([day('2026-12-14', '10.00'), day('2026-12-15', null), day('2026-12-19', null, 0), day('2026-12-20', null, 0)])
  assert.equal(chart.days.length, 2)
  assert.equal(chart.days[1].y, null)
  assert.equal(chart.days[1].height, null)
})

test('chart scales losses and zero correctly and retains actual weekend entries', () => {
  const chart = dashboardChart([day('2026-12-14', '-20.00'), day('2026-12-15', '10.00'), day('2026-12-19', '0.00')])
  assert.equal(chart.min, -20)
  assert.equal(chart.max, 10)
  assert.equal(chart.days.length, 3)
  assert.ok(chart.days[0].y >= chart.baseline)
  assert.ok(chart.days[1].y < chart.baseline)
  assert.equal(chart.days[2].height, 2)
  const flat = dashboardChart([day('2026-12-14', '0.00')])
  assert.ok(Number.isFinite(flat.baseline))
})

test('unknown dashboard results remain distinct from known breakeven', () => {
  assert.equal(dashboardMoney(null), '—')
  assert.equal(dashboardMoney(undefined), '—')
  assert.notEqual(dashboardMoney('0.00'), '—')
})

test('period headings handle missing and invalid dates without throwing', () => {
  assert.equal(dashboardPeriodLabel(undefined, 'monthly'), 'Monthly Journal results')
  assert.equal(dashboardPeriodLabel('not-a-date', 'yearly'), 'Yearly Journal results')
  assert.equal(dashboardPeriodLabel('2026-12-01', 'monthly'), 'December 2026')
  assert.equal(dashboardPeriodLabel('2026-01-01', 'yearly'), '2026')
})

test('yearly charts retain all months even when their first day falls on a weekend', () => {
  const months = Array.from({ length: 12 }, (_, index) => day('2026-' + String(index + 1).padStart(2, '0') + '-01', index === 0 ? '10.00' : null, index === 0 ? 1 : 0))
  const chart = dashboardChart(months, 'monthly')
  assert.equal(chart.days.length, 12)
  assert.equal(chart.days[7].trading_date, '2026-08-01')
  assert.equal(chart.days[7].height, null)
})
