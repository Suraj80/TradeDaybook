export const tradeFields = ['contract', 'side', 'trade_type', 'entry_at', 'exit_at', 'entry_price', 'exit_price', 'actual_stop', 'lots', 'charges', 'net_pnl', 'session', 'adherence', 'notes', 'setup_key', 'playbook_key']

export function normalizeTrade(record) {
  return { ...Object.fromEntries(tradeFields.map((field) => [field, record?.[field] ?? ''])), entry_at: record?.entry_at || (record?.trading_date ? record.trading_date + 'T09:00' : ''), revision: record?.revision ?? 0, images: record?.images ?? [], pendingImages: [] }
}

export function tradeBody(data) {
  return { ...Object.fromEntries(tradeFields.map((field) => [field, data[field] === '' ? null : data[field]])), revision: data.revision, ...(data.pendingImages.length ? { images: data.pendingImages } : {}) }
}

export function executionTime(value) {
  return value ? value.replace('T', ' · ') + ' IST' : 'Not recorded'
}

export function currentIstDateTime(now = new Date()) {
  const parts = Object.fromEntries(new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Kolkata', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(now).map(({ type, value }) => [type, value]))
  return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`
}

export function retrospectiveSetup(snapshot, entryAt) {
  return Boolean(snapshot?.saved_at && entryAt && new Date(snapshot.saved_at) > new Date(entryAt + '+05:30'))
}

export function effectiveResult(record) {
  return record?.pnl_source === 'journal' ? record.effective_net_pnl : record?.net_pnl
}

export function effectiveActivity(record) {
  return record?.effective_activity ?? record?.activity
}
