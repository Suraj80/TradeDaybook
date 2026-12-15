export const weeklyFields = ['went_well', 'to_improve', 'next_action']

export function weekStart(date) {
  const value = new Date(date + 'T12:00:00Z')
  value.setUTCDate(value.getUTCDate() - (value.getUTCDay() + 6) % 7)
  return value.toISOString().slice(0, 10)
}

export function shiftWeek(week, amount) {
  const value = new Date(week + 'T12:00:00Z')
  value.setUTCDate(value.getUTCDate() + amount * 7)
  return value.getUTCFullYear() < 1000 || value.getUTCFullYear() > 9998 ? null : value.toISOString().slice(0, 10)
}

export function weekLabel(week) {
  const end = new Date(week + 'T12:00:00Z')
  end.setUTCDate(end.getUTCDate() + 6)
  const format = new Intl.DateTimeFormat('en-IN', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' })
  return format.format(new Date(week + 'T12:00:00Z')) + ' – ' + format.format(end)
}

export function normalizeWeekly(record) {
  return { ...Object.fromEntries(weeklyFields.map((field) => [field, record?.[field] ?? ''])), revision: record?.revision ?? 0 }
}

export function weeklyBody(data) {
  return { ...Object.fromEntries(weeklyFields.map((field) => [field, data[field] === '' ? null : data[field]])), revision: data.revision }
}
