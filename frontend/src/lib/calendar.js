export function monthCells(month) {
  const first = new Date(month + '-01T12:00:00Z')
  const offset = (first.getUTCDay() + 6) % 7
  const count = new Date(Date.UTC(first.getUTCFullYear(), first.getUTCMonth() + 1, 0)).getUTCDate()
  const length = Math.ceil((offset + count) / 7) * 7
  return Array.from({ length }, (_, index) => {
    const day = index - offset + 1
    return day < 1 || day > count ? null : month + '-' + String(day).padStart(2, '0')
  })
}

export function adjacentMonth(month, direction) {
  const date = new Date(month + '-01T12:00:00Z')
  date.setUTCMonth(date.getUTCMonth() + direction)
  const year = date.getUTCFullYear()
  return year < 1000 || year > 9999 ? null : String(year).padStart(4, '0') + '-' + String(date.getUTCMonth() + 1).padStart(2, '0')
}

export function monthTitle(month) {
  return new Intl.DateTimeFormat('en-IN', { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(new Date(month + '-01T12:00:00Z'))
}

export function resultTone(value) {
  return value === null || value === undefined || Number(value) === 0 ? 'neutral' : Number(value) > 0 ? 'positive' : 'negative'
}

export function dayResultNote(day) {
  if (day.provisional) return 'Incomplete result'
  if (day.pnl_source === 'manual') return 'Manual daily result'
  if (day.open_count > 0) return day.open_count + ' open'
  return day.trade_count > 0 ? day.closed_count + ' closed' : ''
}
