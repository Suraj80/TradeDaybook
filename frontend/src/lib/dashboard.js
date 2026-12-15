export function dashboardChart(days) {
  const visible = days.filter((day) => {
    const weekday = new Date(day.trading_date + 'T12:00:00Z').getUTCDay()
    return (weekday !== 0 && weekday !== 6) || day.summary.trade_count > 0
  })
  const values = visible.filter((day) => day.summary.net_pnl !== null).map((day) => Number(day.summary.net_pnl))
  if (!values.length) return null
  let min = Math.min(0, ...values)
  let max = Math.max(0, ...values)
  if (min === max) { min = -1; max = 1 }
  const y = (value) => 12 + (max - value) / (max - min) * 132
  const slot = 500 / visible.length
  const baseline = y(0)
  return { min, max, baseline, days: visible.map((day, index) => {
    const value = day.summary.net_pnl === null ? null : Number(day.summary.net_pnl)
    return { ...day, x: 55 + slot * (index + 0.5), y: value === null ? null : Math.min(y(value), baseline), height: value === null ? null : Math.max(Math.abs(y(value) - baseline), 2), width: Math.min(32, slot * 0.5) }
  }) }
}

export function dashboardMoney(value) {
  if (value === null || value === undefined) return '—'
  return new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 2 }).format(Number(value))
}
