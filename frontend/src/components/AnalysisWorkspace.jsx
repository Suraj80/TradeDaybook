import { metalName } from '../lib/metals'
import { useState } from 'react'
import { api, initializeCsrfProtection } from '../lib/api'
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
  const [resetVersion, setResetVersion] = useState(0)
  const [resetError, setResetError] = useState('')
  const [resetMessage, setResetMessage] = useState('')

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
    setResetError('')
    setResetMessage('')
    onDateChange(value)
  }
  async function resetDay() {
    if (saving || !window.confirm(`Delete all saved pre-market, trading plan, and post-market analysis for ${metalName()} on ${date}? Their uploaded images will also be deleted. Journal trades and playbook setups will remain. Shared DXY and US 10Y context stays if the other metal has records on this date. ${dirty ? 'Unsaved changes will be discarded. ' : ''}This cannot be undone.`)) return
    updateSaving(true)
    setResetError('')
    setResetMessage('')
    try {
      await initializeCsrfProtection()
      await api.delete('/api/gold-analysis/' + date, { timeout: 15000 })
      updateDirty(false)
      setResetVersion((value) => value + 1)
      setResetMessage(`${metalName()} analysis for ${date} was reset.`)
    } catch (failure) {
      setResetError(failure.response?.data?.message || 'Could not reset this date. Please try again.')
    } finally {
      updateSaving(false)
    }
  }
  function changeTab(value) {
    if (value === tab || !allowNavigation()) return
    setTab(value)
    window.scrollTo({ top: 0 })
  }
  const props = { date, onDirtyChange: updateDirty, onSavingChange: updateSaving }
  return <section className="premarket-page" aria-labelledby="analysis-title">
    <div className="premarket-heading"><div><p className="section-kicker">{metalName().toUpperCase()} · DAILY WORKSPACE</p><h1 id="analysis-title">Analysis</h1><p>Prepare, plan, and review your trading day.</p></div><div className="analysis-date-actions"><label className="premarket-date"><span>Trading date · IST</span><input type="date" value={date} disabled={saving} aria-label="Trading date in IST" onChange={(event) => changeDate(event.target.value)} /></label><button type="button" className="premarket-button analysis-reset-button" disabled={saving} onClick={resetDay}>{saving ? 'Resetting…' : 'Reset this date'}</button></div></div>
    {resetError && <div className="premarket-alert" role="alert">{resetError}</div>}
    {resetMessage && <div className="analysis-reset-message" role="status">{resetMessage}</div>}
    <nav className="analysis-tabs" aria-label="Analysis sections">{tabs.map(([key, label]) => <button type="button" key={key} className={tab === key ? 'is-active' : ''} aria-pressed={tab === key} disabled={saving} onClick={() => changeTab(key)}>{label}</button>)}</nav>
    <div key={date + ':' + tab + ':' + resetVersion}>{tab === 'premarket' ? <GoldPremarket {...props} /> : tab === 'trading-plan' ? <GoldTradingPlan {...props} /> : <GoldPostmarket {...props} />}</div>
  </section>
}

export default AnalysisWorkspace
