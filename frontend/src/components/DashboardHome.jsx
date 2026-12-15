import { useEffect, useState } from 'react'
import { api } from '../lib/api'
import { dashboardChart, dashboardMoney, dashboardPeriodLabel } from '../lib/dashboard'
import { resultTone } from '../lib/calendar'
import { executionTime } from '../lib/journal'
import { todayIst } from '../lib/premarket'
import './DashboardHome.css'

function PerformanceChart({ days, granularity }) {
  const chart = dashboardChart(days, granularity)
  if (!chart) return <div className="dashboard-data-empty"><strong>No closed trade results yet</strong><p>Your P&amp;L chart will appear when you record a closed trade’s net result.</p></div>
  const axisMoney = (value) => new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', notation: 'compact', maximumFractionDigits: 1 }).format(value)
  const label = (date) => new Intl.DateTimeFormat('en-IN', { ...(granularity === 'monthly' ? { month: 'short' } : { day: 'numeric' }), timeZone: 'UTC' }).format(new Date(date + 'T12:00:00Z'))
  return <figure className="dashboard-real-chart"><svg viewBox="0 0 570 180" role="img" aria-label={(granularity === 'monthly' ? 'Monthly' : 'Daily') + ' Journal net profit and loss for the selected period'}>
    {[{ value: chart.max, y: 12 }, { value: chart.min, y: 144 }].map(({ value, y }) => <g key={value}><line x1="55" x2="555" y1={y} y2={y} className="dashboard-chart-grid" /><text x="48" y={y + 4} textAnchor="end" className="dashboard-chart-axis">{axisMoney(value)}</text></g>)}
    <line x1="55" x2="555" y1={chart.baseline} y2={chart.baseline} className="dashboard-chart-zero" />
    {chart.days.map((day) => <g key={day.trading_date}>{day.y !== null && <rect x={day.x - day.width / 2} y={day.y} width={day.width} height={day.height} rx="3" className={'dashboard-chart-bar dashboard-chart-bar--' + resultTone(day.summary.net_pnl)}><title>{day.trading_date + ': ' + dashboardMoney(day.summary.net_pnl) + (day.summary.provisional ? ' · incomplete result' : '')}</title></rect>}<text x={day.x} y="168" textAnchor="middle" className="dashboard-chart-axis">{label(day.trading_date)}</text></g>)}
  </svg><details className="dashboard-chart-values"><summary>View {granularity === 'monthly' ? 'monthly' : 'daily'} values</summary><div>{chart.days.map((day) => <span key={day.trading_date}><span>{label(day.trading_date)}</span><strong className={'dashboard-tone--' + resultTone(day.summary.net_pnl)}>{dashboardMoney(day.summary.net_pnl)}</strong>{day.summary.provisional && <small>Incomplete</small>}</span>)}</div></details></figure>
}

export default function DashboardHome({ metal, user, onOpenTrade, onOpenJournal, onOpenWeekly }) {
  const [selectedMonth, setSelectedMonth] = useState(() => todayIst().slice(0, 7))
  const date = selectedMonth + '-15'
  const [period, setPeriod] = useState('monthly')
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [attempt, setAttempt] = useState(0)
  useEffect(() => {
    const controller = new AbortController()
    api.get('/api/gold-dashboard/' + date, { params: { period, instrument: metal }, signal: controller.signal, timeout: 15000 }).then((response) => {
      const next = response.data.data
      if (!Array.isArray(next?.chart?.points) || next.period !== period) throw new Error('Dashboard period data is unavailable.')
      if (!controller.signal.aborted) setData(next)
    }).catch((failure) => { if (!controller.signal.aborted) setError(failure.response?.status === 401 ? 'Your session expired. Sign in again to view your Dashboard.' : 'Could not load your trading data. Retry to see your saved results.') }).finally(() => { if (!controller.signal.aborted) setLoading(false) })
    return () => controller.abort()
  }, [date, period, metal, attempt])
  function refresh() {
    setLoading(true)
    setError('')
    setAttempt(attempt + 1)
  }
  const summary = data?.summary
  const periodName = period === 'yearly' ? 'year' : 'month'
  function changePeriod(value) {
    if (period === value) return
    setLoading(true)
    setError('')
    setData(null)
    setPeriod(value)
  }
  function changeMonth(value) {
    if (!/^\d{4}-(0[1-9]|1[0-2])$/.test(value) || value === selectedMonth) return
    setLoading(true)
    setError('')
    setData(null)
    setSelectedMonth(value)
  }
  return <section className="live-dashboard" aria-labelledby="dashboard-title">
    <div className="page-title-row"><div><p className="section-kicker">YOUR TRADING JOURNAL</p><h1 id="dashboard-title">Welcome back, {user.name.trim().split(/\s+/)[0]}.</h1><p className="page-subtitle">{dashboardPeriodLabel(data?.period_start ?? date, period)} · IST</p></div><div className="dashboard-home-actions"><label className="dashboard-month-filter">Month / year <input type="month" value={selectedMonth} min="1000-01" max="9998-12" onChange={(event) => changeMonth(event.target.value)} aria-label="Dashboard month and year" /></label><div className="dashboard-period-switch" role="group" aria-label="Dashboard period">{[['monthly', 'Monthly'], ['yearly', 'Yearly']].map(([value, label]) => <button type="button" key={value} aria-pressed={period === value} onClick={() => changePeriod(value)}>{label}</button>)}</div><button type="button" className="premarket-button" disabled={loading} onClick={refresh}>Refresh</button></div></div>
    {loading ? <div className="dashboard-data-loading" role="status">Loading your trading results…</div> : error ? <div className="premarket-alert" role="alert">{error}<button type="button" className="premarket-button" onClick={refresh}>Retry</button></div> : data && <>
      <section className="metrics-grid" aria-label={"Selected " + periodName + " Journal metrics"}>{[
        ['Net P&L', dashboardMoney(summary.net_pnl), summary.provisional ? `${summary.pending_count} closed trades missing net P&L` : `${summary.known_count} known closed results · selected ${periodName}`, '₹', 'green', resultTone(summary.net_pnl)],
        ['Closed trades', summary.closed_count, `${summary.trade_count} total · ${summary.open_count} open`, '≋', 'blue'],
        ['Win rate', summary.win_rate === null ? '—' : summary.win_rate + '%', `${summary.wins} wins · ${summary.losses} losses · ${summary.breakeven} breakeven`, '◉', 'gold'],
        ['Plan adherence', data.adherence.rate === null ? '—' : data.adherence.rate + '%', `${data.adherence.counts.Followed} of ${data.adherence.rated_count} rated planned trades`, '✓', 'lavender'],
      ].map(([label, value, note, icon, color, tone]) => <article className="metric-card" key={label}><div className="metric-top"><span>{label}</span><span className={'metric-icon metric-icon--' + color}>{icon}</span></div><strong className={tone ? 'dashboard-tone--' + tone : ''}>{value}</strong><div className={'metric-foot ' + (label === 'Net P&L' && summary.provisional ? 'dashboard-incomplete' : '')}>{note}</div></article>)}</section>
      {summary.provisional && <p className="dashboard-incomplete-note" role="status">Period P&amp;L is incomplete: {summary.pending_count} closed trades still need their net result.</p>}
      <section className="dashboard-grid"><article className="panel performance-panel"><div className="panel-heading"><div><p className="panel-kicker">PERFORMANCE</p><h2>{period === 'yearly' ? 'Monthly' : 'Daily'} net P&amp;L</h2></div><button type="button" className="dashboard-text-link" onClick={() => onOpenWeekly(todayIst())}>Weekly Review ↗</button></div><div className="dashboard-real-chart-summary"><strong className={'dashboard-tone--' + resultTone(summary.net_pnl)}>{dashboardMoney(summary.net_pnl)}</strong><small>{data.comparison.delta !== null ? `${Number(data.comparison.delta) > 0 ? '+' : ''}${dashboardMoney(data.comparison.delta)} vs previous ${periodName}${data.comparison.provisional ? ' · incomplete comparison' : ''}` : 'No comparable prior-' + periodName + ' result'}</small></div><PerformanceChart days={data.chart.points} granularity={data.chart.granularity} /></article>
        <article className="panel instruments-panel"><div className="panel-heading"><div><p className="panel-kicker">BY INSTRUMENT</p><h2>Where you traded</h2></div><span className="period-pill">Selected {periodName}</span></div>{data.instruments.length ? data.instruments.map((instrument) => <div className="instrument-row" key={instrument.name}><span className="instrument-dot instrument-dot--gold" /><div className="instrument-info"><strong>{instrument.name}</strong><small>{instrument.summary.trade_count} trades · {instrument.summary.closed_count} closed</small></div><div className="instrument-result"><strong className={'dashboard-tone--' + resultTone(instrument.summary.net_pnl)}>{dashboardMoney(instrument.summary.net_pnl)}</strong><small>Known net P&amp;L</small></div></div>) : <div className="dashboard-data-empty"><p>No Journal trades recorded in the selected {periodName}.</p><button type="button" className="dashboard-text-link" onClick={() => onOpenJournal(todayIst())}>Open Journal ↗</button></div>}
          <dl className="dashboard-coverage"><div><dt>Daily reviews saved</dt><dd>{data.coverage.reviewed_days}</dd></div><div><dt>No-trade days</dt><dd>{data.coverage.no_trade_days}</dd></div><div><dt>Unplanned / unrated trades</dt><dd>{data.adherence.counts.Unplanned} / {data.adherence.counts.Unrated}</dd></div></dl><p className="instrument-footnote">Adherence uses fully followed ÷ rated trades with a linked daily plan.</p>
        </article>
        <article className="panel trades-panel"><div className="panel-heading"><div><p className="panel-kicker">LATEST ACTIVITY</p><h2>Recent trades</h2></div><button type="button" className="dashboard-text-link" onClick={() => onOpenJournal(todayIst())}>Open Journal ↗</button></div>{data.recent_trades.length ? <div className="trade-table-wrap"><table className="trade-table"><thead><tr><th>Trade</th><th>Setup</th><th>Entry · IST</th><th>Status</th><th className="align-right">Net P&amp;L</th></tr></thead><tbody>{data.recent_trades.map((trade) => <tr key={trade.key}><td><button type="button" className="dashboard-text-link" onClick={() => onOpenTrade(trade.trading_date, trade.key, trade.instrument)}>{trade.side} · {trade.contract} ↗</button><small>{trade.trade_type || 'Type not specified'} · {trade.instrument === 'silver100' ? 'Silver100' : 'Gold Petal'}</small></td><td className="dashboard-setup-cell">{trade.setup}</td><td>{executionTime(trade.entry_at)}</td><td>{trade.status}</td><td className={'align-right dashboard-tone--' + resultTone(trade.net_pnl)}>{trade.status === 'Open' ? 'Open position' : trade.net_pnl === null ? 'Pending result' : dashboardMoney(trade.net_pnl)}</td></tr>)}</tbody></table></div> : <div className="dashboard-data-empty"><p>No trades to show for the selected {periodName}. Add a trade in Journal to start tracking your results.</p></div>}</article>
      </section>
      <footer className="dashboard-footer"><span>Journal results · selected {periodName} · IST</span><span>Net amounts are entered after charges. Open trades and legacy manual daily totals are excluded from realized Journal results.</span></footer>
    </>}
  </section>
}
