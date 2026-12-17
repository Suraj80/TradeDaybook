import { useEffect, useState } from 'react'
import { api } from '../lib/api'
import { money } from '../lib/analysis'
import { executionTime } from '../lib/journal'
import { metalName } from '../lib/metals'
import { resultTone } from '../lib/calendar'
import './GoldPremarket.css'
import './TradeHistory.css'

const initialFilters = { from: '', to: '', trade_type: '', session: '', adherence: '', setup: '', search: '' }

export default function TradeHistory({ metal, onOpenTrade }) {
  const [filters, setFilters] = useState(initialFilters)
  const [page, setPage] = useState(1)
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [attempt, setAttempt] = useState(0)

  useEffect(() => {
    const controller = new AbortController()
    api.get('/api/gold-trade-history', { params: { instrument: metal, ...filters, page }, signal: controller.signal, timeout: 15000 }).then((response) => {
      if (!controller.signal.aborted) { setData(response.data.data); setError('') }
    }).catch(() => {
      if (!controller.signal.aborted) setError('Could not load trade history. Please retry.')
    }).finally(() => {
      if (!controller.signal.aborted) setLoading(false)
    })
    return () => controller.abort()
  }, [metal, filters, page, attempt])

  function update(field, value) {
    setFilters((current) => ({ ...current, [field]: value }))
    setPage(1)
    setLoading(true)
  }

  function reset() {
    setFilters(initialFilters)
    setPage(1)
    setLoading(true)
    setAttempt((value) => value + 1)
  }

  return <section className="trade-history" aria-labelledby="trade-history-title">
    <div className="premarket-heading"><div><p className="section-kicker">PRECIOUS METALS · JOURNAL</p><h1 id="trade-history-title">Trade History</h1><p>Find past trades and open the original Journal entry.</p></div></div>
    <div className="trade-history-filters" aria-label="Trade filters">
      <label><span>Search contract or notes</span><input type="search" value={filters.search} onChange={(event) => update('search', event.target.value)} placeholder="Search trades" /></label>
      <label><span>From</span><input type="date" value={filters.from} max={filters.to || undefined} onChange={(event) => update('from', event.target.value)} /></label>
      <label><span>To</span><input type="date" value={filters.to} min={filters.from || undefined} onChange={(event) => update('to', event.target.value)} /></label>
      <label><span>Trade type</span><select value={filters.trade_type} onChange={(event) => update('trade_type', event.target.value)}><option value="">All types</option><option>Intraday</option><option>Swing</option></select></label>
      <label><span>Session</span><select value={filters.session} onChange={(event) => update('session', event.target.value)}><option value="">All sessions</option>{['Morning', 'Europe open', 'US open', 'Unspecified'].map((value) => <option key={value}>{value}</option>)}</select></label>
      <label><span>Plan adherence</span><select value={filters.adherence} onChange={(event) => update('adherence', event.target.value)}><option value="">All ratings</option>{['Followed', 'Partially followed', 'Broke plan', 'Unplanned', 'Unrated'].map((value) => <option key={value}>{value}</option>)}</select></label>
      <label><span>Setup</span><select value={filters.setup} onChange={(event) => update('setup', event.target.value)}><option value="">All setups</option>{data?.setup_options.map((option) => <option key={option.id} value={option.id}>{option.label}</option>)}</select></label>
      <button type="button" className="premarket-button" onClick={reset}>Reset filters</button>
    </div>
    {error && <div className="premarket-alert" role="alert">{error}<button type="button" className="premarket-button" onClick={() => { setLoading(true); setAttempt((value) => value + 1) }}>Retry</button></div>}
    <div className="trade-history-results" aria-busy={loading}>
      <div className="analysis-card-heading"><h2>Trades</h2><span role="status">{loading ? 'Loading…' : data ? `${data.pagination.total} matching trades` : ''}</span></div>
      {!loading && !error && data && (data.trades.length ? <div className="trade-history-list">{data.trades.map((trade) => <button key={`${trade.instrument}:${trade.key}`} type="button" className="trade-history-row" onClick={() => onOpenTrade(trade.trading_date, trade.key, trade.instrument)}>
        <span className="trade-history-main"><strong>{trade.side} · {trade.contract}</strong><small>{trade.trading_date} · {metalName(trade.instrument)} · {trade.trade_type || 'Type unspecified'}</small><small>{executionTime(trade.entry_at)} IST · {trade.session} · {trade.setup}</small></span>
        <span className="trade-history-detail"><span>{trade.adherence}</span><strong className={'trade-history-result--' + resultTone(trade.net_pnl)}>{trade.status === 'Open' ? 'Open' : trade.net_pnl === null ? 'Result missing' : money(trade.net_pnl)}</strong><small>Open in Journal →</small></span>
      </button>)}</div> : <p className="trade-history-empty">No trades match these filters.</p>)}
      {!loading && !error && data && data.pagination.last_page > 1 && <div className="trade-history-pagination"><button type="button" className="premarket-button" disabled={page <= 1} onClick={() => { setPage((value) => value - 1); setLoading(true) }}>← Previous</button><span>Page {data.pagination.page} of {data.pagination.last_page}</span><button type="button" className="premarket-button" disabled={page >= data.pagination.last_page} onClick={() => { setPage((value) => value + 1); setLoading(true) }}>Next →</button></div>}
    </div>
  </section>
}
