import { metalName } from '../lib/metals'
import { useState } from 'react'
import GoldPremarket from './GoldPremarket'
import GoldTradingPlan from './GoldTradingPlan'
import GoldPostmarket from './GoldPostmarket'
import './GoldPremarket.css'
import './AnalysisWorkspace.css'

const tabs = [['premarket', 'Pre-market'], ['trading-plan', 'Trading Plan'], ['postmarket', 'Post-market']]

function AnalysisWorkspace({ date, onDateChange, initialTab = 'premarket', onDirtyChange, onSavingChange }) {
  const [tab, setTab] = useState(initialTab)
  const [dirty, setDirty] = useState(false)
  const [saving, setSaving] = useState(false)

  function updateDirty(value) {
    setDirty(value)
    onDirtyChange(value)
  }
  function updateSaving(value) {
    setSaving(value)
    onSavingChange(value)
  }
  function allowNavigation() {
    if (saving) return false
    if (dirty && !window.confirm('Discard unsaved analysis changes before switching?')) return false
    updateDirty(false)
    return true
  }
  function changeDate(value) {
    if (value === date || !/^\d{4}-\d{2}-\d{2}$/.test(value) || !allowNavigation()) return
    onDateChange(value)
  }
  function changeTab(value) {
    if (value === tab || !allowNavigation()) return
    setTab(value)
    window.scrollTo({ top: 0 })
  }
  const props = { date, onDirtyChange: updateDirty, onSavingChange: updateSaving }
  return <section className="premarket-page" aria-labelledby="analysis-title">
    <div className="premarket-heading"><div><p className="section-kicker">{metalName().toUpperCase()} · DAILY WORKSPACE</p><h1 id="analysis-title">Analysis</h1><p>Prepare, plan, and review your trading day.</p></div><label className="premarket-date"><span>Trading date · IST</span><input type="date" value={date} disabled={saving} aria-label="Trading date in IST" onChange={(event) => changeDate(event.target.value)} /></label></div>
    <nav className="analysis-tabs" aria-label="Analysis sections">{tabs.map(([key, label]) => <button type="button" key={key} className={tab === key ? 'is-active' : ''} aria-pressed={tab === key} disabled={saving} onClick={() => changeTab(key)}>{label}</button>)}</nav>
    <div key={date + ':' + tab}>{tab === 'premarket' ? <GoldPremarket {...props} /> : tab === 'trading-plan' ? <GoldTradingPlan {...props} /> : <GoldPostmarket {...props} />}</div>
  </section>
}

export default AnalysisWorkspace
