export function dayHeadline(premarket, tradingPlan, postmarket, hasErrors = false) {
  if (hasErrors) return 'Some sections could not be loaded. Retry to see the complete day.'
  if (postmarket?.saved_at) {
    if ((postmarket.effective_activity ?? postmarket.activity) === 'No trade') return 'No-trade day · review saved'
    if ((postmarket.effective_activity ?? postmarket.activity) === 'Traded') return 'Traded · review saved'
    return 'Review saved · activity not recorded'
  }
  if (postmarket?.journal?.trade_count > 0) return 'Trades recorded · post-market review not saved'
  if (tradingPlan?.saved_at) return 'Trading plan saved · post-market review not saved'
  if (premarket?.saved_at) return 'Pre-market preparation saved · trading plan not saved'
  return 'No analysis saved for this date yet'
}

export function dayStatus(record, error) {
  return error ? 'Could not load' : record?.saved_at ? 'Saved' : 'Not saved'
}

export function fullTradingDate(date) {
  return new Intl.DateTimeFormat('en-IN', { timeZone: 'Asia/Kolkata', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(date + 'T00:00:00+05:30'))
}
