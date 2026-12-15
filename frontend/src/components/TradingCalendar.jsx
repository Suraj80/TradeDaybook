import { metalName } from '../lib/metals'
import { useEffect, useState } from 'react'
import { api } from '../lib/api'
import { money } from '../lib/analysis'
import { adjacentMonth, dayResultNote, monthCells, monthTitle, resultTone } from '../lib/calendar'
import { fullTradingDate } from '../lib/dayOverview'
import { todayIst } from '../lib/premarket'
import './TradingCalendar.css'

const statusClass = (status) => status.toLowerCase().replace(' ', '-')

function StatusMark({ status }) {
  const paths = { Planned: 'm12 3 9 9-9 9-9-9 9-9', Traded: 'M8 20V4m-4 4 4-4 4 4m4-4v16m-4-4 4 4 4-4', Reviewed: 'm5 12 4 4L19 6', 'No trade': 'M6 12h12' }
  return <span className={'calendar-status-mark calendar-status-mark--' + statusClass(status)} title={status} aria-hidden="true"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d={paths[status]} /></svg></span>
}

function DayStatuses({ statuses, compact = false }) {
  if (compact) return <span className="calendar-statuses calendar-statuses--compact" role="img" aria-label={statuses.join(', ')}>{statuses.map((status) => <StatusMark key={status} status={status} />)}</span>
  return <span className="calendar-statuses">{statuses.map((status) => <span key={status} className={'calendar-status calendar-status--' + statusClass(status)}>{status}</span>)}</span>
}

function CalendarMonth({ metal, month, selectedDate, today, onOpenDay }) {
  const [data, setData] = useState(null)
  const [error, setError] = useState('')
  const [attempt, setAttempt] = useState(0)
  useEffect(() => {
    const controller = new AbortController()
    api.get('/api/gold-calendar/' + month, { params: { instrument: metal }, signal: controller.signal, timeout: 15000 }).then((response) => {
      if (controller.signal.aborted) return
      setData(response.data.data)
      setError('')
    }).catch((failure) => {
      if (!controller.signal.aborted) setError(failure.response?.status === 401 ? 'Your session expired. Sign in again to view your calendar.' : 'Could not load this month. Retry to see your saved trading days.')
    })
    return () => controller.abort()
  }, [month, metal, attempt])

  if (error) return <div className="premarket-alert" role="alert">{error}<button type="button" className="premarket-button" onClick={() => setAttempt(attempt + 1)}>Retry</button></div>
  if (!data) return <div className="calendar-loading" role="status">Loading your trading month…</div>
  const days = Object.fromEntries(data.days.map((day) => [day.trading_date, day]))
  const summary = data.summary
  return <>
    <div className="calendar-metrics" aria-label="Monthly trading summary">
      <div><span>Recorded net P&amp;L</span><strong className={'calendar-result--' + resultTone(summary.net_pnl)}>{summary.net_pnl === null ? '—' : money(summary.net_pnl)}</strong><small>{summary.incomplete_days ? summary.incomplete_days + ' days with incomplete results' : summary.result_days + ' days with known results'}</small></div>
      <div><span>Recorded trades</span><strong>{summary.recorded_trades}</strong><small>{summary.open_trades} currently open</small></div>
      <div><span>Reviewed days</span><strong>{summary.reviewed_days}</strong><small>Post-market review saved</small></div>
      <div><span>No-trade days</span><strong>{summary.no_trade_days}</strong><small>Explicitly recorded in your review</small></div>
    </div>
    <section className="calendar-board" aria-label={monthTitle(month) + ' trading calendar'}>
      <div className="calendar-board-heading"><h2>{monthTitle(month)}</h2><span>Click a day to open Day Overview <span aria-hidden="true">↗</span></span></div>
      <div className="calendar-status-legend" aria-label="Calendar status legend">{['Planned', 'Traded', 'Reviewed', 'No trade'].map((status) => <span key={status}><StatusMark status={status} />{status}</span>)}</div>
      <p className="calendar-swipe-hint">Swipe across to view the full calendar.</p>
      <div className="calendar-scroll"><div className="calendar-grid">
        {['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map((day) => <div key={day} className="calendar-weekday">{day}</div>)}
        {monthCells(month).map((date, index) => {
          if (!date) return <div className="calendar-blank" key={'blank-' + index} aria-hidden="true" />
          const day = days[date]
          const isToday = date === today
          const isSelected = date === selectedDate
          const result = day?.net_pnl
          const label = [fullTradingDate(date), isToday ? 'Today' : '', day?.statuses.join(', ') || 'No entries', day ? day.trade_count + ' recorded trades' : '', result !== null && result !== undefined ? money(result) : '', day ? dayResultNote(day) : '', 'Open Day Overview'].filter(Boolean).join('. ')
          return <button key={date} type="button" className={'calendar-day' + (isToday ? ' is-today' : '') + (isSelected ? ' is-selected' : '') + (day ? ' has-entries' : '')} onClick={() => onOpenDay(date)} aria-label={label} aria-current={isToday ? 'date' : undefined}>
            <span className="calendar-day-top"><span className="calendar-day-number">{Number(date.slice(-2))}</span>{isToday && <span className="calendar-today-label">Today</span>}</span>
            {day ? <><strong className={'calendar-day-result calendar-result--' + resultTone(result)}>{result === null ? '—' : money(result)}</strong><span className="calendar-trade-count">{day.trade_count} trades{day.open_count ? ' · ' + day.open_count + ' open' : ''}</span><DayStatuses statuses={day.statuses} compact /><small className={day.provisional ? 'calendar-incomplete' : 'calendar-day-note'}>{dayResultNote(day)}</small></> : <span className="calendar-no-entry">No entries</span>}
          </button>
        })}
      </div></div>
    </section>
    <p className="calendar-help">Net P&amp;L includes known closed Journal results. Open trades are excluded; missing closed results are marked incomplete. Older manual daily results are included when no Journal trades exist, with no inferred trade count.</p>
    <section className="calendar-history" aria-labelledby="calendar-history-title"><div className="calendar-board-heading"><h2 id="calendar-history-title">Trading history</h2><span>{data.days.length} saved days this month</span></div>
      {data.days.length ? <div className="calendar-history-list">{[...data.days].reverse().map((day) => <button type="button" key={day.trading_date} className="calendar-history-row" onClick={() => onOpenDay(day.trading_date)} aria-label={'Open Day Overview for ' + fullTradingDate(day.trading_date)}>
        <span className="calendar-history-date"><strong>{fullTradingDate(day.trading_date)}</strong><small>{day.trade_count} recorded trades{dayResultNote(day) ? ' · ' + dayResultNote(day) : ''}</small></span><DayStatuses statuses={day.statuses} /><strong className={'calendar-history-result calendar-result--' + resultTone(day.net_pnl)}>{day.net_pnl === null ? '—' : money(day.net_pnl)}<span aria-hidden="true">↗</span></strong>
      </button>)}</div> : <div className="calendar-empty"><span aria-hidden="true">▦</span><h3>A fresh month</h3><p>No saved trading days here yet. Choose a date above to start preparing or reviewing.</p></div>}
    </section>
  </>
}

export default function TradingCalendar({ metal, date, onDateChange, onOpenDay }) {
  const [month, setMonth] = useState(() => date.slice(0, 7))
  const today = todayIst()
  const previous = adjacentMonth(month, -1)
  const next = adjacentMonth(month, 1)
  return <section className="trading-calendar" aria-labelledby="calendar-title">
    <div className="premarket-heading"><div><p className="section-kicker">{metal === 'all' ? 'ALL METALS' : metalName(metal).toUpperCase()} · YOUR TRADING HISTORY</p><h1 id="calendar-title">Calendar</h1><p>See your process and results, one trading day at a time.</p></div><div className="calendar-navigation"><button type="button" className="premarket-button" onClick={() => { setMonth(today.slice(0, 7)); onDateChange(today) }}>Today</button><div className="calendar-month-picker"><button type="button" className="calendar-month-arrow" aria-label="Previous month" disabled={!previous} onClick={() => setMonth(previous)}>‹</button><input type="month" aria-label="Trading calendar month" min="1000-01" max="9999-12" value={month} onChange={(event) => { if (/^[1-9]\d{3}-(0[1-9]|1[0-2])$/.test(event.target.value)) setMonth(event.target.value) }} /><button type="button" className="calendar-month-arrow" aria-label="Next month" disabled={!next} onClick={() => setMonth(next)}>›</button></div></div></div>
    <CalendarMonth key={month + metal} metal={metal} month={month} selectedDate={date} today={today} onOpenDay={onOpenDay} />
  </section>
}
