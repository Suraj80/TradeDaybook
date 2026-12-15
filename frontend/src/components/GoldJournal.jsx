import { metalName, metalPriceUnit } from '../lib/metals'
import { useEffect, useId, useState } from 'react'
import { api } from '../lib/api'
import useAnalysisSection from '../lib/useAnalysisSection'
import { money, price } from '../lib/analysis'
import { currentIstDateTime, executionTime, normalizeTrade, retrospectiveSetup, tradeBody } from '../lib/journal'
import { AnalysisFeedback, AnalysisField, AnalysisImages } from './AnalysisFields'
import PlanImageGallery from './PlanImageGallery'
import GoldRiskChecks, { TradeLotRisk } from './GoldRiskChecks'
import { PlaybookRules } from './GoldPlaybook'
import DeleteRecordButton from './DeleteRecordButton'
import './GoldPremarket.css'
import './GoldJournal.css'

export function JournalTotals({ summary }) {
  if (!summary) return null
  return <section className="journal-totals" aria-label="Actual trade results">
    <div><span>Realized net P&amp;L</span><strong className={Number(summary.net_pnl) < 0 ? 'journal-loss' : 'journal-gain'}>{money(summary.net_pnl)}</strong><small>{summary.provisional ? 'Incomplete · closed trades missing net P&L' : 'Sum of manually entered net results'}</small></div>
    <div><span>Trades</span><strong>{summary.trade_count}</strong><small>{summary.closed_count} closed · {summary.open_count} open</small></div>
    <div><span>Win rate</span><strong>{summary.win_rate === null ? '—' : summary.win_rate + '%'}</strong><small>{summary.wins} wins · {summary.losses} losses · {summary.breakeven} breakeven</small></div>
  </section>
}

export function PlanActual({ trade }) {
  const setup = trade.planned_setup
  if (!setup) return <p className="analysis-help">No daily trading-plan setup linked.</p>
  return <section className="journal-comparison"><h4>Plan vs. Actual</h4>
    <p className="analysis-help">{retrospectiveSetup(setup, trade.entry_at) ? 'Retrospective association · this setup was saved after entry.' : 'Original setup preserved when linked.'} Setup saved {new Intl.DateTimeFormat('en-IN', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Kolkata' }).format(new Date(setup.saved_at))} IST.</p>
    <p className="journal-trigger"><strong>Planned trigger</strong>{setup.trigger || 'Not recorded'}</p>
    <div className="journal-table-wrap"><table className="journal-comparison-table"><thead><tr><th>Detail</th><th>Planned</th><th>Actual</th></tr></thead><tbody>{[
      ['Side', setup.side, trade.side], ['Entry · ' + metalPriceUnit(), price(setup.entry_price), price(trade.entry_price)], ['Stop · ' + metalPriceUnit(), price(setup.stop_price), price(trade.actual_stop)], ['Target / Exit · ' + metalPriceUnit(), price(setup.target_price), price(trade.exit_price)], ['Lots', price(setup.lots), price(trade.lots)], ['Expected / Net profit', money(setup.expected_profit), money(trade.net_pnl)],
    ].map(([label, planned, actual]) => <tr key={label}><th scope="row">{label}</th><td>{planned || 'Not recorded'}</td><td>{actual || 'Not recorded'}</td></tr>)}</tbody></table></div>
    {setup.notes && <p className="analysis-help">Plan notes: {setup.notes}</p>}
  </section>
}

export function JournalTradeCards({ trades = [], onEdit, collapsible = false, maxLots, onDeleted, onDeletingChange, disabled = false }) {
  return <div className="journal-trades">{trades.map((trade, index) => <JournalTradeCard key={trade.key} trade={trade} index={index} onEdit={onEdit} collapsible={collapsible} maxLots={maxLots} onDeleted={onDeleted} onDeletingChange={onDeletingChange} disabled={disabled} />)}</div>
}

function TradePlaybook({ setup, preserved = true }) {
  if (!setup) return null
  return <section className="playbook-trade-reference"><h4>Playbook · {setup.name}</h4><p className="analysis-help">{preserved ? 'Original setup rules recorded with this trade.' : 'A copy of these rules will be recorded when you save the trade.'}</p><PlaybookRules setup={setup} /></section>
}

function JournalTradeCard({ trade, index, onEdit, collapsible, maxLots, onDeleted, onDeletingChange, disabled }) {
  const [expanded, setExpanded] = useState(!collapsible)
  const detailsId = useId()
  return <article className="premarket-card journal-trade">
    <div className="analysis-card-heading"><div><p className="section-kicker">TRADE {index + 1} · {trade.status.toUpperCase()}{trade.trade_type ? ' · ' + trade.trade_type.toUpperCase() : ''}</p><h3>{trade.side} · {trade.contract}</h3></div><div className="journal-trade-actions">{collapsible && <button type="button" className="journal-trade-toggle" aria-label={expanded ? 'Collapse trade' : 'Expand trade'} title={expanded ? 'Collapse trade' : 'Expand trade'} aria-expanded={expanded} aria-controls={detailsId} onClick={() => setExpanded(!expanded)}><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d={expanded ? 'm6 15 6-6 6 6' : 'm6 9 6 6 6-6'} /></svg></button>}{onEdit && <button type="button" className="premarket-button" disabled={disabled} onClick={() => onEdit(trade.key)}>View / edit</button>}</div></div>
    {onDeleted && <DeleteRecordButton endpoint={'/api/gold-journal/' + trade.trading_date + '/trades/' + trade.key} record={trade} label="Delete trade" confirmation={'Delete this ' + trade.contract + ' trade? It will be removed from Journal and trade totals.'} disabled={disabled} onDeletingChange={onDeletingChange} onDeleted={onDeleted} />}
    {collapsible && !expanded && <dl className="analysis-review-values">{[['Net P&L', trade.status === 'Open' ? 'Open position' : money(trade.net_pnl)], ['Entry · IST', executionTime(trade.entry_at)], ['Lots', trade.lots], ['Adherence', trade.adherence || 'Not rated']].map(([label, value]) => <div key={label}><dt>{label}</dt><dd>{value}</dd></div>)}</dl>}
    {maxLots !== null && maxLots !== undefined && trade.lots > maxLots && <TradeLotRisk lots={trade.lots} limit={maxLots} />}
    <div id={detailsId} hidden={!expanded}>
    <dl className="analysis-review-values">{[['Net P&L', trade.status === 'Open' ? 'Open position' : money(trade.net_pnl)], ['Trade type', trade.trade_type || 'Not specified'], ['Entry · IST', executionTime(trade.entry_at)], ['Exit · IST', executionTime(trade.exit_at)], ['Lots', trade.lots], ['Session', trade.session || 'Not recorded'], ['Adherence', trade.adherence || 'Not rated'], ['Charges · included in net', money(trade.charges)]].map(([label, value]) => <div key={label}><dt>{label}</dt><dd>{value}</dd></div>)}</dl>
    {!trade.planned_setup && <p className="analysis-help">Entry {price(trade.entry_price)} · Exit {price(trade.exit_price)} · Actual stop {price(trade.actual_stop)} {metalPriceUnit()}</p>}
    <PlanActual trade={trade} />
    <TradePlaybook setup={trade.playbook_setup} />
    {trade.notes && <div className="analysis-note"><h4>Entry reason / review</h4><p>{trade.notes}</p></div>}
    {trade.images?.length > 0 && <PlanImageGallery images={trade.images} />}
    </div>
  </article>
}

function JournalList({ date, onSelect, onSavingChange }) {
  const [record, setRecord] = useState(null)
  const [error, setError] = useState('')
  const [attempt, setAttempt] = useState(0)
  const [deleting, setDeleting] = useState(false)
  useEffect(() => {
    const controller = new AbortController()
    api.get('/api/gold-journal/' + date, { signal: controller.signal, timeout: 15000 }).then((response) => {
      if (!controller.signal.aborted) { setRecord(response.data.data); setError('') }
    }).catch(() => { if (!controller.signal.aborted) setError('Could not load your trades. Retry to see saved results.') })
    return () => controller.abort()
  }, [date, attempt])
  return <>
    {error ? <div className="premarket-alert" role="alert">{error}<button type="button" className="premarket-button" onClick={() => setAttempt(attempt + 1)}>Retry</button></div> : !record ? <p role="status">Loading trades…</p> : <>
      <JournalTotals summary={record.summary} />
      <GoldRiskChecks risk={record.risk} />
      <div className="analysis-card-heading journal-list-heading"><div><h2>Executed trades</h2><p className="analysis-help">Record one entry and one exit per trade. Open positions can be closed later.</p></div><button type="button" className="premarket-button premarket-button--primary" disabled={deleting} onClick={() => onSelect(crypto.randomUUID())}>+ Add trade</button></div>
      {record.trades.length ? <JournalTradeCards trades={record.trades} onEdit={(key) => { if (!deleting) onSelect(key) }} collapsible maxLots={record.risk?.max_lots} disabled={deleting} onDeletingChange={(value) => { setDeleting(value); onSavingChange(value) }} onDeleted={() => { setRecord(null); setAttempt((value) => value + 1) }} /> : <div className="premarket-card journal-empty"><span aria-hidden="true">≋</span><h3>No trades recorded</h3><p>Add your first {metalName()} trade, or review a no-trade day in Analysis.</p></div>}
    </>}
  </>
}

function TradeEditor({ date, tradeKey, onDirtyChange, onSavingChange, onBack, onDeleted }) {
  const [deleting, setDeleting] = useState(false)
  const [latestExitTime, setLatestExitTime] = useState(currentIstDateTime)
  useEffect(() => {
    const timer = window.setInterval(() => setLatestExitTime(currentIstDateTime()), 1000)
    return () => window.clearInterval(timer)
  }, [])
  const state = useAnalysisSection({ endpoint: '/api/gold-journal/' + date + '/trades/' + tradeKey, normalize: normalizeTrade, encode: tradeBody, onDirtyChange, onSavingChange })
  const change = (field, value) => state.update({ ...state.data, [field]: value })
  const setups = state.reference?.setups ?? []
  const selected = state.data.setup_key === state.record?.setup_key ? state.record?.planned_setup : setups.find((setup) => setup.key === state.data.setup_key)
  const originalPlaybook = state.data.playbook_key === state.record?.playbook_key && state.record?.playbook_setup
  const selectedPlaybook = originalPlaybook || state.playbook.find((setup) => setup.key === state.data.playbook_key)
  const fields = [
    ['contract', 'Contract / expiry *', { required: true, maxLength: 100, placeholder: 'e.g. ' + metalName() + ' Dec 2026' }],
    ['side', 'Side *', { options: ['Buy', 'Sell'], required: true }],
    ['trade_type', 'Trade type', { options: ['Intraday', 'Swing'], emptyLabel: 'Select trade type' }],
    ['entry_at', 'Entry time · IST * (9:00 am–11:30 pm)', { type: 'datetime-local', required: true, min: date + 'T09:00', max: date + 'T23:30' }],
    ['entry_price', 'Entry price · ' + metalPriceUnit() + ' *', { type: 'number', required: true, min: '0.0001', max: '9999999999.9999', step: '0.0001' }],
    ['lots', 'Executed lots *', { type: 'number', required: true, min: 1, max: 100000, step: 1 }],
    ['session', 'Session', { options: ['Morning', 'Europe open', 'US open'] }],
    ['exit_at', 'Exit time · IST (up to now)', { type: 'datetime-local', min: state.data.entry_at || undefined, max: latestExitTime, required: Boolean(state.data.exit_price) }],
    ['exit_price', 'Exit price · ' + metalPriceUnit(), { type: 'number', min: '0.0001', max: '9999999999.9999', step: '0.0001', required: Boolean(state.data.exit_at) }],
    ['actual_stop', 'Actual stop · ' + metalPriceUnit(), { type: 'number', min: 0, max: '9999999999.9999', step: '0.0001' }],
    ['charges', 'Charges · ₹ (already included in net)', { type: 'number', min: 0, max: '9999999999.99', step: '0.01' }],
    ['net_pnl', 'Realized net P&L · ₹ (enter manually)', { type: 'number', min: '-9999999999.99', max: '9999999999.99', step: '0.01', disabled: !state.data.exit_at, placeholder: state.data.exit_at ? 'Negative for loss, 0 for breakeven' : 'Close the trade first' }],
    ['adherence', 'Plan adherence', { options: ['Followed', 'Partially followed', 'Broke plan', 'No plan'] }],
    ['notes', 'Entry reason / review notes', { type: 'textarea', placeholder: 'Why did you enter? Was the trigger respected? Note any stop changes or mistakes.' }],
  ]
  return <>
    <div className="record-editor-actions"><button className="premarket-button" type="button" disabled={state.saving || deleting} onClick={onBack}>← All trades</button>{state.record?.saved_at && <DeleteRecordButton endpoint={'/api/gold-journal/' + date + '/trades/' + tradeKey} record={state.record} label="Delete trade" confirmation="Delete this trade? It will be removed from Journal and trade totals. Any unsaved edits will be discarded." disabled={state.saving || deleting} onDeletingChange={(value) => { setDeleting(value); onSavingChange(value) }} onDeleted={onDeleted} />}</div>
    <AnalysisFeedback state={state} />
    {!state.loading && state.loaded && <GoldRiskChecks risk={state.risk} editing={state.editing} />}
    {!state.loading && state.loaded && (!state.editing ? <><JournalTradeCards trades={[state.record]} maxLots={state.risk?.max_lots} /><button className="premarket-button premarket-button--primary" type="button" disabled={deleting} onClick={state.edit}>Edit trade</button></> : <form onSubmit={state.save}><fieldset className="premarket-form" disabled={state.saving || deleting}>
      <section className="premarket-card"><h2>{state.record?.saved_at ? 'Edit trade' : 'New trade'}</h2><p className="analysis-help">Required fields use *. Leave both exit fields empty for an open position. Enter net P&amp;L after all charges; charges are recorded for reference and are not subtracted again.</p>
        <div className="premarket-field"><label htmlFor="journal-setup">Daily planned setup</label><select id="journal-setup" value={state.data.setup_key} onChange={(event) => change('setup_key', event.target.value)}><option value="">Unplanned / no daily plan link</option>{setups.map((setup, index) => <option key={setup.key} value={setup.key}>Setup {index + 1} · {setup.side || 'Direction not set'} · {setup.trigger?.slice(0, 70) || 'No trigger'}</option>)}{state.record?.setup_key && !setups.some((setup) => setup.key === state.record.setup_key) && <option value={state.record.setup_key}>Original saved setup · removed from plan</option>}</select>{state.errors.setup_key && <small className="premarket-field-error">{state.errors.setup_key[0]}</small>}</div>
        <p className="analysis-help">Linking a setup keeps a copy of its values. Changing this selection replaces that copy when you save.</p>
        <div className="premarket-field"><label htmlFor="journal-playbook">Playbook setup · optional</label><select id="journal-playbook" value={state.data.playbook_key} onChange={(event) => change('playbook_key', event.target.value)}><option value="">No playbook setup</option>{state.playbook.map((setup) => <option key={setup.key} value={setup.key}>{setup.name}</option>)}{state.record?.playbook_key && !state.playbook.some((setup) => setup.key === state.record.playbook_key) && <option value={state.record.playbook_key}>{state.record.playbook_setup?.name || 'Original playbook setup'} · saved copy</option>}</select>{state.errors.playbook_key && <small className="premarket-field-error">{state.errors.playbook_key[0]}</small>}</div>
        <p className="analysis-help">Choose the reusable setup you followed. Add setups from the Setup Playbook page. Leaving this blank never blocks recording a trade.</p>
        <div className="analysis-form-grid">{fields.map(([field, label, props]) => <div key={field} className={props.type === 'textarea' ? 'analysis-field-wide' : ''}><AnalysisField name={field} label={label} value={state.data[field]} onChange={(value) => {
          if (field === 'exit_at' && !value) state.update({ ...state.data, exit_at: '', exit_price: '', net_pnl: '' })
          else change(field, value)
        }} error={state.errors[field]?.[0]} {...props} />{field === 'lots' && <TradeLotRisk lots={state.data.lots} limit={state.risk?.max_lots} />}</div>)}</div>
      </section>
      {selected && <section className="premarket-card"><PlanActual trade={{ ...state.data, planned_setup: selected.saved_at ? selected : { ...selected, saved_at: state.reference.saved_at } }} /></section>}
      {selectedPlaybook && <section className="premarket-card"><TradePlaybook setup={selectedPlaybook} preserved={Boolean(originalPlaybook)} /></section>}
      <section className="premarket-card"><h3>Trade chart images</h3><AnalysisImages images={state.data.images} pending={state.data.pendingImages} onChange={(files) => change('pendingImages', files)} /></section>
      <div className="premarket-save-bar"><span role="status">{state.saving ? 'Saving…' : state.dirty ? 'Unsaved changes' : 'Execution details'}</span><div className="premarket-save-actions"><button type="button" className="premarket-button" onClick={state.record?.saved_at ? state.cancel : onBack}>Cancel</button><button type="submit" className="premarket-button premarket-button--primary">{state.saving ? 'Saving…' : 'Save trade'}</button></div></div>
    </fieldset></form>)}
  </>
}

export default function GoldJournal({ date, initialTradeKey = null, onDateChange, onDirtyChange, onSavingChange }) {
  const [tradeKey, setTradeKey] = useState(initialTradeKey)
  const [dirty, setDirty] = useState(false)
  const [saving, setSaving] = useState(false)
  function guard(action) {
    if (saving || (dirty && !window.confirm('Discard unsaved trade changes?'))) return
    setDirty(false)
    onDirtyChange(false)
    action()
  }
  return <section className="gold-journal" aria-labelledby="journal-title"><div className="premarket-heading"><div><p className="section-kicker">{metalName().toUpperCase()} · EXECUTION & REVIEW</p><h1 id="journal-title">Journal</h1><p>Your actual trades, their results, and how they followed the plan.</p></div><label className="premarket-date"><span>Trading date · IST</span><input type="date" value={date} disabled={saving} onChange={(event) => {
    const value = event.target.value
    if (/^\d{4}-\d{2}-\d{2}$/.test(value)) guard(() => { setTradeKey(null); onDateChange(value) })
  }} /></label></div>{tradeKey ? <TradeEditor key={date + tradeKey} date={date} tradeKey={tradeKey} onDirtyChange={(value) => { setDirty(value); onDirtyChange(value) }} onSavingChange={(value) => { setSaving(value); onSavingChange(value) }} onBack={() => guard(() => setTradeKey(null))} onDeleted={() => { setDirty(false); onDirtyChange(false); setTradeKey(null) }} /> : <JournalList key={date} date={date} onSelect={(key) => { if (!saving) setTradeKey(key) }} onSavingChange={(value) => { setSaving(value); onSavingChange(value) }} />}</section>
}
