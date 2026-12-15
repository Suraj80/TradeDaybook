export function lotRiskStatus(lots, limit) {
  if (limit === null || limit === undefined || limit === '') return 'Limit not set'
  const size = Number(lots)
  if (lots === '' || lots === null || lots === undefined || !Number.isInteger(size) || size < 1) return 'Not checked'
  return size > Number(limit) ? 'Limit exceeded' : 'Within limits'
}

export function riskTone(status) {
  if (status === 'Limit exceeded' || status === 'Limit reached' || status === 'Incomplete result') return 'warning'
  return status === 'Within limits' ? 'positive' : 'neutral'
}
