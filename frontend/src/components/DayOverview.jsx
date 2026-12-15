import { metalName, metalPriceUnit, selectedMetal } from '../lib/metals'
import { useEffect, useState } from 'react'
import { api } from '../lib/api'
import { money, price } from '../lib/analysis'
import { dayHeadline, dayStatus, fullTradingDate } from '../lib/dayOverview'
import PlanImageGallery from './PlanImageGallery'
import './GoldPremarket.css'
import './DayOverview.css'
import { effectiveActivity, effectiveResult } from '../lib/journal'
import { JournalTotals, JournalTradeCards } from './GoldJournal'

const sections = [
  { key: 'premarket', label: 'Pre-market', number: '01', endpoint: 'gold-premarket' },
  { key: 'trading-plan', label: 'Trading Plan', number: '02', endpoint: 'gold-trading-plan' },
  { key: 'postmarket', label: 'Post-market', number: '03', endpoint: 'gold-postmarket' },
]

function DayOverview({ date, onDateChange, onOpenAnalysis }) {
  function changeDate(value) {
    if (/^\d{4}-\d{2}-\d{2}$/.test(value)) onDateChange(value)
  }
  return <section className="day-overview" aria-labelledby="day-overview-title">
    <div className="premarket-heading"><div><p className="section-kicker">{metalName().toUpperCase()} · THE FULL TRADING DAY</p><h1 id="day-overview-title">Day Overview</h1><p>Preparation, planned trades, and your review—together in one place.</p></div><label className="premarket-date"><span>Trading date · IST</span><input type="date" value={date} aria-label="Overview trading date in IST" onChange={(event) => changeDate(event.target.value)} /></label></div>
    <DayOverviewContent key={date} date={date} onOpenAnalysis={onOpenAnalysis} />
  </section>
}

function DayOverviewContent({ date, onOpenAnalysis }) {
  const [records, setRecords] = useState({})
  const [errors, setErrors] = useState({})
  const [loading, setLoading] = useState(true)
  const [attempt, setAttempt] = useState(0)

  useEffect(() => {
    const controller = new AbortController()
    Promise.allSettled(sections.map((section) => api.get('/api/' + section.endpoint + '/' + date, { signal: controller.signal, timeout: 15000 })))
      .then((results) => {
        if (controller.signal.aborted) return
        const nextRecords = {}
        const nextErrors = {}
        results.forEach((result, index) => {
          const key = sections[index].key
          if (result.status === 'fulfilled') nextRecords[key] = result.value.data.data
          else nextErrors[key] = result.reason.response?.status === 401 ? 'Your session expired. Sign in again to view this section.' : 'This section could not be loaded. Retry to see its saved data.'
        })
        setRecords(nextRecords)
        setErrors(nextErrors)
        setLoading(false)
      })
    return () => controller.abort()
  }, [date, attempt])

  function retry() {
    setLoading(true)
    setAttempt((value) => value + 1)
  }
  if (loading) return <div className="overview-loading" role="status"><div className="overview-loading-bar" /><h2>Opening your trading day…</h2><p>Loading preparation, planned setups, and the review.</p><div className="overview-loading-grid"><div /><div /><div /></div></div>

  const pre = records.premarket
  const plan = records['trading-plan']
  const post = records.postmarket
  const summary = plan?.saved_at ? plan.summary : null
  const hasErrors = Object.keys(errors).length > 0
  const actualResult = effectiveResult(post)
  const knownResult = actualResult !== null && actualResult !== undefined && actualResult !== ''
  const resultTone = knownResult ? (Number(actualResult) > 0 ? 'positive' : Number(actualResult) < 0 ? 'negative' : 'neutral') : 'neutral'
  const stats = [
    ['Pre-market decision', errors.premarket ? 'Unavailable' : pre?.decision || 'Not recorded', pre?.bias ? pre.bias + ' bias' : 'Bias not recorded'],
    ['Expected trades', errors['trading-plan'] ? 'Unavailable' : summary ? summary.expected_trades : 'Not planned', 'One per nonempty setup'],
    ['Expected profit', errors['trading-plan'] ? 'Unavailable' : summary ? money(summary.expected_profit) : 'Not planned', summary?.profit_incomplete ? 'Incomplete · some amounts missing' : 'Planned · before charges'],
    ['Actual net P&L', errors.postmarket ? 'Unavailable' : knownResult ? money(actualResult) : 'Not recorded', post?.pnl_source === 'journal' ? `${post.journal.trade_count} trades · ${post.journal.provisional ? 'Incomplete results' : post.journal.open_count + ' open'}` : effectiveActivity(post) || 'Activity not recorded', resultTone],
    ['Plan adherence', errors.postmarket ? 'Unavailable' : post?.adherence || 'Not rated', post?.rating ? 'Self-rating ' + post.rating + '/10' : 'Self-rating not recorded'],
  ]

  return <>
    {hasErrors && <div className="premarket-alert" role="alert"><span>Some saved sections are unavailable. Other sections are shown below.</span><button className="premarket-button" type="button" onClick={retry}>Retry loading</button></div>}
    <section className="overview-context" aria-label="Day at a glance">
      <div className="overview-context-heading"><div><span className="overview-date-label">{fullTradingDate(date)} · IST</span><h2>{dayHeadline(pre, plan, post, hasErrors)}</h2></div><span className="overview-instrument">{metalName().toUpperCase()}</span></div>
      <nav className="overview-progress" aria-label="Saved sections">{sections.map((section) => {
        const status = dayStatus(records[section.key], errors[section.key])
        return <a href={'#overview-' + section.key} key={section.key} className={'overview-stage ' + (status === 'Saved' ? 'is-saved' : status === 'Could not load' ? 'has-error' : '')}><span className="overview-stage-number">{section.number}</span><span><strong>{section.label}</strong><small>{status}</small></span><span className="overview-stage-mark" aria-hidden="true">{status === 'Saved' ? '✓' : status === 'Could not load' ? '!' : '—'}</span></a>
      })}</nav>
      <div className="overview-stats">{stats.map(([label, value, note, tone]) => <div key={label} className={'overview-stat ' + (tone ? 'overview-stat--' + tone : '')}><span>{label}</span><strong>{value}</strong><small>{note}</small></div>)}</div>
    </section>

    <div className="overview-sections">
      {sections.map((section) => {
        const record = records[section.key]
        const saved = Boolean(record?.saved_at)
        const status = dayStatus(record, errors[section.key])
        return <section className={'overview-column overview-column--' + section.key} id={'overview-' + section.key} aria-labelledby={'overview-title-' + section.key} key={section.key}>
          <header className="overview-column-heading"><div><span>{section.number}</span><h2 id={'overview-title-' + section.key}>{section.label}</h2></div><span className={'overview-status ' + (saved && !errors[section.key] ? 'is-saved' : '')}>{status}</span></header>
          {errors[section.key] ? <div className="overview-empty"><p>{errors[section.key]}</p><button type="button" className="premarket-button" onClick={retry}>Retry</button></div>
            : !saved && !(section.key === 'postmarket' && record?.journal?.trade_count > 0) ? <div className="overview-empty"><span aria-hidden="true">◇</span><h3>{section.label} not saved yet</h3><p>{section.key === 'premarket' ? 'Record the market context, key levels, and risk limits for this day.' : section.key === 'trading-plan' ? 'Add the setups you are considering and their expected profit.' : 'Record what happened, the actual result, and your next improvement.'}</p></div>
              : section.key === 'premarket' ? <PremarketOverview data={record} /> : section.key === 'trading-plan' ? <TradingOverview data={record} /> : <PostmarketOverview data={record} />}
          <button className="premarket-button overview-section-action" type="button" onClick={() => onOpenAnalysis(section.key)}>{saved || errors[section.key] ? 'Open' : 'Add'} {section.label.toLowerCase()} ↗</button>
        </section>
      })}
    </div>
    <p className="overview-footnote">Expected profit is the sum of planned amounts. Actual net P&amp;L comes from recorded closed Journal trades, or the manually entered daily result when there are no Journal trades.</p>
  </>
}

function OverviewValues({ values }) {
  return <dl className="overview-values">{values.map(([label, value]) => <div key={label}><dt>{label}</dt><dd>{value ?? 'Not recorded'}</dd></div>)}</dl>
}

function OverviewNote({ title, children, fallback = 'Not recorded' }) {
  return <section className="overview-note"><h3>{title}</h3><p>{children || fallback}</p></section>
}

function OverviewImages({ images = [], title = 'Chart images' }) {
  return images.length > 0 ? <section className="overview-note overview-images"><h3>{title} <span>{images.length}</span></h3><PlanImageGallery images={images} /></section> : null
}

function PremarketOverview({ data }) {
  const directions = [['DXY', data.dxy_direction], ['US 10-year Treasury yield', data.treasury_direction], selectedMetal() === 'silver100' ? ['XAGUSD', data.xagusd_direction] : ['XAUUSD', data.xauusd_direction]]
  return <div className="overview-column-content">
    <div className="overview-direction-list">{directions.map(([label, direction]) => <div key={label}><span>{label}</span><strong><i aria-hidden="true">{direction === 'Up' ? '↗' : direction === 'Down' ? '↘' : direction === 'Sideways' ? '↔' : '—'}</i>{direction || 'Not recorded'}</strong></div>)}</div>
    <OverviewValues values={[[ 'Decision', data.decision || 'Not recorded'], ['Bias', data.bias || 'Not recorded'], ['Support · ' + metalPriceUnit(), price(data.support_price)], ['Resistance · ' + metalPriceUnit(), price(data.resistance_price)], ['Daily loss limit', money(data.max_daily_loss)], ['Maximum lots', price(data.max_lots)]]} />
    <OverviewNote title="Preparation notes">{data.plan_notes}</OverviewNote>
    <OverviewNote title="Events / notes · IST">{data.events_notes}</OverviewNote>
    <OverviewImages images={data.images} title="Preparation charts" />
  </div>
}

function TradingOverview({ data }) {
  return <div className="overview-column-content">
    <div className="overview-plan-total"><span>{data.summary.expected_trades} expected trades</span><strong>{money(data.summary.expected_profit)}</strong><small>{data.summary.profit_incomplete ? 'Incomplete expected total' : 'Total expected profit'}</small></div>
    {data.setups.length ? data.setups.map((setup, index) => <article className="overview-setup" key={setup.key}>
      <div className="overview-setup-heading"><h3>Setup {index + 1}</h3><span>{setup.side || 'Direction not set'}</span></div>
      <OverviewNote title="Entry trigger">{setup.trigger}</OverviewNote>
      <OverviewValues values={[[ 'Entry · ' + metalPriceUnit(), price(setup.entry_price)], ['Stop-loss · ' + metalPriceUnit(), price(setup.stop_price)], ['Target · ' + metalPriceUnit(), price(setup.target_price)], ['Lots', price(setup.lots)]]} />
      <div className="overview-setup-profit"><span>Expected profit</span><strong>{money(setup.expected_profit)}</strong></div>
      <OverviewNote title="Setup notes">{setup.notes}</OverviewNote>
      <OverviewImages images={setup.images} title="Setup charts" />
    </article>) : <p className="overview-help">No setups planned for this date.</p>}
  </div>
}

function PostmarketOverview({ data }) {
  return <div className="overview-column-content">
    <div className="overview-review-activity"><span>Activity</span><strong>{effectiveActivity(data) || 'Not recorded'}</strong></div>
    {data.pnl_source === 'journal' && <><JournalTotals summary={data.journal} /><details><summary>Actual trades · {data.trades.length}</summary><JournalTradeCards trades={data.trades} /></details></>}
    <OverviewValues values={[[ 'Actual net P&L', money(effectiveResult(data))], ['Plan adherence', data.adherence || 'Not rated'], ['Self-rating', data.rating ? data.rating + '/10' : 'Not rated']]} />
    {effectiveActivity(data) === 'No trade' && <OverviewNote title="No-trade reason">{data.no_trade_reason}</OverviewNote>}
    <OverviewNote title="Daily review">{data.review_notes}</OverviewNote>
    <div className="overview-improvement"><OverviewNote title="One improvement for tomorrow">{data.next_improvement}</OverviewNote></div>
    <OverviewImages images={data.images} title="Review charts" />
  </div>
}

export default DayOverview
