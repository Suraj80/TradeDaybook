let activeMetal = 'gold_petal'
try { if (localStorage.getItem('tradedaybook-metal') === 'silver100') activeMetal = 'silver100' } catch { /* Storage may be unavailable. */ }

export function selectedMetal() { return activeMetal }

export function saveSelectedMetal(value) {
  if (!['gold_petal', 'silver100'].includes(value)) return
  activeMetal = value
  try { localStorage.setItem('tradedaybook-metal', value) } catch { /* Storage may be unavailable. */ }
}

export function metalName(value = selectedMetal()) {
  return value === 'silver100' ? 'Silver100' : 'Gold Petal'
}

export function metalPriceUnit(value = selectedMetal()) {
  return value === 'silver100' ? '₹/10 g' : '₹/g'
}
