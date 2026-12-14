export const setupFields = ['side', 'trigger', 'entry_price', 'stop_price', 'target_price', 'lots', 'expected_profit', 'notes']
export const reviewFields = ['activity', 'no_trade_reason', 'net_pnl', 'adherence', 'review_notes', 'next_improvement', 'rating']

export function newSetup(data = {}) {
  return { key: data.key || crypto.randomUUID(), ...Object.fromEntries(setupFields.map((key) => [key, data[key] ?? ''])), images: data.images ?? [], pendingImages: [] }
}

export function hasSetupContent(setup) {
  return setupFields.some((key) => String(setup[key] ?? '').trim() !== '') || setup.images.length > 0 || setup.pendingImages.length > 0
}

export function normalizePlan(record) {
  return { setups: record?.setups?.length ? record.setups.map(newSetup) : [newSetup()] }
}

export function planBody(data) {
  return { setups: data.setups.map((setup) => ({
    key: setup.key, ...Object.fromEntries(setupFields.map((key) => [key, setup[key] === '' ? null : setup[key]])),
    ...(setup.pendingImages.length ? { images: setup.pendingImages } : {}),
  })) }
}

export function normalizeReview(record) {
  return { ...Object.fromEntries(reviewFields.map((key) => [key, record?.[key] ?? ''])), images: record?.images ?? [], pendingImages: [] }
}

export function reviewBody(data) {
  return { ...Object.fromEntries(reviewFields.map((key) => [key, data[key] === '' ? null : data[key]])), ...(data.pendingImages.length ? { images: data.pendingImages } : {}) }
}

export function setupSummary(setups) {
  const active = setups.filter(hasSetupContent)
  const cents = active.reduce((sum, setup) => {
    const value = Number(setup.expected_profit)
    return sum + (Number.isFinite(value) ? Math.round(value * 100) : 0)
  }, 0)
  return { expected_trades: active.length, expected_profit: cents / 100, profit_incomplete: active.some((setup) => setup.expected_profit === '' || !Number.isFinite(Number(setup.expected_profit))) }
}

export function money(value) {
  if (value === '' || value === null || value === undefined) return 'Not set'
  return new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 2 }).format(Number(value))
}

export function price(value) {
  if (value === '' || value === null || value === undefined) return 'Not set'
  return new Intl.NumberFormat('en-IN', { maximumFractionDigits: 4 }).format(Number(value))
}
