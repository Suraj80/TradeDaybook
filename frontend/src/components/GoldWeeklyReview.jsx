import { metalName } from '../lib/metals'
import { useEffect, useState } from 'react'
import { api } from '../lib/api'
import useAnalysisSection from '../lib/useAnalysisSection'
import { money } from '../lib/analysis'
import { executionTime } from '../lib/journal'
import { resultTone } from '../lib/calendar'
import { todayIst } from '../lib/premarket'
import { normalizeWeekly, shiftWeek, weekLabel, weekStart, weeklyBody } from '../lib/weekly'
import { AnalysisFeedback, AnalysisField } from './AnalysisFields'
import AiWeeklyReview from './AiWeeklyReview'
import './GoldPremarket.css'
import './GoldWeeklyReview.css'

const resultMoney = (value) => value === null || value === undefined ? '—' : money(value)

function Breakdown({ title, rows, onSelect }) {
  return <section className="weekly-panel"><h2>{title}</h2>{rows.length ? <div className="weekly-table-wrap"><table className="weekly-table"><thead><tr><th>Group</th><th>Trades</th><th>Net P&amp;L</th></tr></thead><tbody>{rows.map((row) => <tr key={row.id || row.label}><th scope="row"><button type="button" className="weekly-text-link" onClick={() => onSelect(row)}>{row.label}</button></th><td>{row.summary.trade_count}<small>{row.summary.known_count} known results{row.summary.open_count > 0 ? ` · ${row.summary.open_count} open` : ''}</small></td><td className={'weekly-result--' + resultTone(row.summary.net_pnl)}>{resultMoney(row.summary.net_pnl)}{row.summary.provisional && <small className="weekly-warning">Incomplete</small>}</td></tr>)}</tbody></table></div> : <p className="analysis-help">No matching trades.</p>}</section>
}

function WeeklyReport({ metal, week, onOpenTrade, onOpenCalendar }) {
  const [filters, setFilters] = useState({ session: '', adherence: '', setup: '' })
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [attempt, setAttempt] = useState(0)
  useEffect(() => {
    const controller = new AbortController()
    api.get('/api/gold-weekly-review/' + week + '/report', { params: { instrument: metal, session: filters.session, adherence: filters.adherence, setup: filters.setup }, signal: controller.signal, timeout: 15000 }).then((response) => {
      if (!controller.signal.aborted) { setData(response.data.data); setError('') }
    }).catch(() => { if (!controller.signal.aborted) setError('Could not load weekly results. Retry to see your saved trades.') }).finally(() => { if (!controller.signal.aborted) setLoading(false) })
    return () => controller.abort()
  }, [week, metal, filters.session, filters.adherence, filters.setup, attempt])
  function filter(field, value) {
    if (filters[field] === value) return
    setLoading(true)
    setFilters((current) => ({ ...current, [field]: value }))
  }
  function reset() {
    setLoading(true)
    setFilters({ session: '', adherence: '', setup: '' })
    setAttempt(attempt + 1)
  }
  return <div className="weekly-report" aria-busy={loading}>
    <div className="weekly-filters"><AnalysisField name="weekly-session" label="Session" emptyLabel="All sessions" value={filters.session} options={['Morning', 'Europe open', 'US open', 'Unspecified']} onChange={(value) => filter('session', value)} disabled={loading} /><AnalysisField name="weekly-adherence" label="Adherence" emptyLabel="All adherence ratings" value={filters.adherence} options={['Followed', 'Partially followed', 'Broke plan', 'Unplanned', 'Unrated']} onChange={(value) => filter('adherence', value)} disabled={loading} /><div className="premarket-field"><label htmlFor="weekly-setup-filter">Setup</label><select id="weekly-setup-filter" disabled={loading} value={filters.setup} onChange={(event) => filter('setup', event.target.value)}><option value="">All setups</option>{data?.setup_options.map((option) => <option key={option.id} value={option.id}>{option.label}</option>)}</select></div><button type="button" className="premarket-button" onClick={reset} disabled={loading}>Reset filters</button></div>
    {loading ? <p className="weekly-loading" role="status">Loading weekly results…</p> : error ? <div className="premarket-alert" role="alert">{error}<button type="button" className="premarket-button" onClick={() => { setLoading(true); setAttempt(attempt + 1) }}>Retry</button></div> : data && <>
      <div className="weekly-coverage"><span>{data.coverage.reviewed_days} reviewed days</span><span>{data.coverage.no_trade_days} no-trade days</span><small>Whole-week coverage · unaffected by trade filters</small></div>
      <div className="weekly-metrics">{[
        ['Weekly net P&L', resultMoney(data.summary.net_pnl), data.summary.provisional ? `${data.summary.pending_count} closed trades missing net P&L` : `${data.summary.known_count} known closed results`, resultTone(data.summary.net_pnl)],
        ['Recorded trades', data.summary.trade_count, `${data.summary.closed_count} closed · ${data.summary.open_count} open`],
        ['Win rate', data.summary.win_rate === null ? '—' : data.summary.win_rate + '%', `${data.summary.wins} wins · ${data.summary.losses} losses · ${data.summary.breakeven} breakeven`],
        ['Plan adherence', data.adherence.rate === null ? '—' : data.adherence.rate + '%', `${data.adherence.counts.Followed} followed / ${data.adherence.rated_count} rated planned trades`],
      ].map(([label, value, note, tone]) => <div key={label}><span>{label}</span><strong className={tone ? 'weekly-result--' + tone : ''}>{value}</strong><small className={label === 'Weekly net P&L' && data.summary.provisional ? 'weekly-warning' : ''}>{note}</small></div>)}</div>
      <p className="weekly-explanation">Results use manually entered Journal net P&amp;L after charges. Open trades are excluded from realized results. Breakeven stays in the win-rate denominator. Filters apply to all trade figures below.</p>
      <section className="weekly-panel"><h2>Daily breakdown</h2><p className="analysis-help">Monday–Friday trading days. Open a date in Calendar to view its day. Counts and Journal results follow the selected filters.</p><div className="weekly-table-wrap"><table className="weekly-table"><thead><tr><th>Day · IST</th><th>Status</th><th>Trades</th><th>Journal net P&amp;L</th></tr></thead><tbody>{data.days.slice(0, 5).map((day) => <tr key={day.trading_date}><th scope="row"><button type="button" className="weekly-text-link" onClick={() => onOpenCalendar(day.trading_date)} title="Open in Calendar">{new Intl.DateTimeFormat('en-IN', { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'UTC' }).format(new Date(day.trading_date + 'T12:00:00Z'))} ↗</button></th><td>{day.status}</td><td>{day.summary.trade_count}<small>{day.summary.open_count ? `${day.summary.open_count} open` : `${day.summary.closed_count} closed`}</small></td><td className={'weekly-result--' + resultTone(day.summary.net_pnl)}>{resultMoney(day.summary.net_pnl)}{day.summary.provisional && <small className="weekly-warning">Incomplete</small>}{day.manual_daily_pnl !== null && <small>Legacy daily result {money(day.manual_daily_pnl)} · excluded from Journal totals</small>}</td></tr>)}</tbody></table></div></section>
      <div className="weekly-breakdowns"><Breakdown title="By session" rows={data.sessions} onSelect={(row) => filter('session', row.label)} /><Breakdown title="By setup" rows={data.setups} onSelect={(row) => filter('setup', row.id)} /><Breakdown title="By adherence" rows={data.adherence_results} onSelect={(row) => filter('adherence', row.label)} /></div>
      <section className="weekly-panel"><h2>Plan adherence counts</h2><div className="weekly-adherence-counts">{Object.entries(data.adherence.counts).map(([label, count]) => <button type="button" key={label} onClick={() => filter('adherence', label)}><strong>{count}</strong><span>{label}</span></button>)}</div><p className="analysis-help">Adherence rate = fully followed ÷ rated trades with a linked daily plan. Unplanned and unrated trades are separate. A playbook link alone does not establish a daily plan.</p></section>
      <section className="weekly-panel"><div className="analysis-card-heading"><h2>Underlying trades</h2><span>{data.trades.length} matching trades</span></div>{data.trades.length ? <div className="weekly-underlying">{data.trades.map((trade) => <button type="button" key={trade.key} className="weekly-trade-row" onClick={() => onOpenTrade(trade.trading_date, trade.key, trade.instrument)}><span><strong>{trade.side} · {trade.contract}</strong><small>{executionTime(trade.entry_at)} · {trade.session}</small><small>{trade.setup} · {trade.adherence}</small></span><span className={'weekly-result--' + resultTone(trade.net_pnl)}><strong>{trade.status === 'Open' ? 'Open' : resultMoney(trade.net_pnl)}</strong><small>Open in Journal ↗</small></span></button>)}</div> : <p className="analysis-help">No trades match this week and the selected filters.</p>}</section>
    </>}
  </div>
}

function WeeklyReflection({ week, onDirtyChange, onSavingChange }) {
  const state = useAnalysisSection({ endpoint: '/api/gold-weekly-review/' + week, normalize: normalizeWeekly, encode: weeklyBody, onDirtyChange, onSavingChange })
  const labels = [['went_well', 'What went well'], ['to_improve', 'What to improve'], ['next_action', 'One action for next week']]
  return <section className="weekly-panel weekly-reflection" aria-label="Weekly reflection"><div className="analysis-card-heading"><h2>Weekly reflection</h2>{state.loaded && !state.editing && <button type="button" className="premarket-button" onClick={state.edit}>Edit reflection</button>}</div><AnalysisFeedback state={state} />{!state.loading && state.loaded && (state.editing ? <form onSubmit={state.save}><fieldset className="premarket-form" disabled={state.saving}>{labels.map(([field, label]) => <AnalysisField key={field} name={'weekly-' + field} label={label} type="textarea" value={state.data[field]} onChange={(value) => state.update({ ...state.data, [field]: value })} error={state.errors[field]?.[0]} placeholder={field === 'next_action' ? 'Choose one specific action to practise next week.' : undefined} />)}<div className="premarket-save-bar"><span role="status">{state.saving ? 'Saving…' : state.dirty ? 'Unsaved changes' : 'Partial reflections can be saved'}</span><div className="premarket-save-actions">{state.record?.saved_at && <button type="button" className="premarket-button" onClick={state.cancel}>Cancel</button>}<button type="submit" className="premarket-button premarket-button--primary">{state.saving ? 'Saving…' : 'Save weekly reflection'}</button></div></div></fieldset></form> : <div className="weekly-saved-reflection">{labels.map(([field, label]) => <div className={'analysis-note ' + (field === 'next_action' ? 'weekly-next-action' : '')} key={field}><h3>{label}</h3><p>{state.record[field] || 'Not recorded'}</p></div>)}</div>)}</section>
}

export default function GoldWeeklyReview({ metal, date, onDateChange, onDirtyChange, onSavingChange, onOpenTrade, onOpenCalendar }) {
  const [week, setWeek] = useState(() => weekStart(date))
  const [dirty, setDirty] = useState(false)
  const [saving, setSaving] = useState(false)
  function changeWeek(next) {
    if (!next || next === week || saving || (dirty && !window.confirm('Discard unsaved reflection changes before switching weeks?'))) return
    setDirty(false)
    onDirtyChange(false)
    setWeek(next)
    onDateChange(next)
  }
  return <section className="gold-weekly-review" aria-labelledby="weekly-title"><div className="premarket-heading"><div><p className="section-kicker">{metal === 'all' ? 'ALL METALS' : metalName(metal).toUpperCase()} · REFLECT & IMPROVE</p><h1 id="weekly-title">Weekly Review</h1><p>{weekLabel(week)} · Monday–Sunday, IST</p></div><div className="weekly-navigation"><button type="button" className="premarket-button" disabled={saving} onClick={() => changeWeek(weekStart(todayIst()))}>This week</button><button type="button" className="premarket-button" aria-label="Previous week" disabled={saving || !shiftWeek(week, -1)} onClick={() => changeWeek(shiftWeek(week, -1))}>‹</button><label className="premarket-date"><span>Week starting · IST</span><input type="date" min="1000-01-06" max="9998-12-20" value={week} disabled={saving} onChange={(event) => { if (/^[1-9]\d{3}-\d{2}-\d{2}$/.test(event.target.value)) changeWeek(weekStart(event.target.value)) }} /></label><button type="button" className="premarket-button" aria-label="Next week" disabled={saving || !shiftWeek(week, 1)} onClick={() => changeWeek(shiftWeek(week, 1))}>›</button></div></div>
    <WeeklyReport key={'report-' + week + metal} metal={metal} week={week} onOpenTrade={onOpenTrade} onOpenCalendar={onOpenCalendar} />
    <AiWeeklyReview key={'ai-' + week + metal} week={week} metal={metal} onOpenTrade={onOpenTrade} onOpenCalendar={onOpenCalendar} />
    {metal !== 'all' && <WeeklyReflection key={'reflection-' + week} week={week} onDirtyChange={(value) => { setDirty(value); onDirtyChange(value) }} onSavingChange={(value) => { setSaving(value); onSavingChange(value) }} />}
  </section>
}
