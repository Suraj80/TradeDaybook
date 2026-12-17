import { metalName } from '../lib/metals'
import { useEffect, useRef, useState } from 'react'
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
  const [resetOpen, setResetOpen] = useState(false)
  const resetDialog = useRef(null)

  useEffect(() => {
    const dialog = resetDialog.current
    if (!dialog || !resetOpen) return
    dialog.showModal()
    return () => { if (dialog.open) dialog.close() }
  }, [resetOpen])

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
    if (saving) return
    updateSaving(true)
    setResetError('')
    setResetMessage('')
    try {
      await initializeCsrfProtection()
      await api.delete('/api/gold-analysis/' + date, { timeout: 15000 })
      updateDirty(false)
      setResetVersion((value) => value + 1)
      setResetMessage(`${metalName()} analysis for ${date} was reset.`)
      setResetOpen(false)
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
    <div className="premarket-heading"><div><p className="section-kicker">{metalName().toUpperCase()} · DAILY WORKSPACE</p><h1 id="analysis-title">Analysis</h1><p>Prepare, plan, and review your trading day.</p></div><div className="analysis-date-actions"><label className="premarket-date"><span>Trading date · IST</span><input type="date" value={date} disabled={saving} aria-label="Trading date in IST" onChange={(event) => changeDate(event.target.value)} /></label><button type="button" className="premarket-button analysis-reset-button" disabled={saving} onClick={() => { setResetError(''); setResetOpen(true) }}>Reset this date</button></div></div>
    {resetMessage && <div className="analysis-reset-message" role="status">{resetMessage}</div>}
    <dialog ref={resetDialog} className="analysis-reset-dialog" aria-labelledby="analysis-reset-title" aria-describedby="analysis-reset-description" onCancel={(event) => { if (saving) event.preventDefault(); else setResetOpen(false) }}>
      <div className="analysis-reset-dialog-heading"><span className="analysis-reset-dialog-icon" aria-hidden="true">!</span><button type="button" className="analysis-reset-dialog-close" aria-label="Close reset confirmation" disabled={saving} onClick={() => setResetOpen(false)}>×</button></div>
      <h2 id="analysis-reset-title">Reset this date?</h2>
      <p id="analysis-reset-description">This will permanently delete the saved analysis for <strong>{metalName()}</strong> on <strong>{date}</strong>.</p>
      <ul><li>Pre-market plan and images</li><li>Trading plan, setups, and images</li><li>Post-market review and images</li></ul>
      <p className="analysis-reset-dialog-note">Journal trades and playbook setups stay. Shared DXY and US 10Y context stays if the other metal has records on this date.{dirty && ' Unsaved changes will be discarded.'}</p>
      {resetError && <p className="analysis-reset-dialog-error" role="alert">{resetError}</p>}
      <div className="analysis-reset-dialog-actions"><button type="button" className="premarket-button" disabled={saving} onClick={() => setResetOpen(false)}>Cancel</button><button type="button" className="premarket-button analysis-reset-confirm" disabled={saving} onClick={resetDay}>{saving ? 'Resetting…' : 'Delete analysis'}</button></div>
    </dialog>
    <nav className="analysis-tabs" aria-label="Analysis sections">{tabs.map(([key, label]) => <button type="button" key={key} className={tab === key ? 'is-active' : ''} aria-pressed={tab === key} disabled={saving} onClick={() => changeTab(key)}>{label}</button>)}</nav>
    <div key={date + ':' + tab + ':' + resetVersion}>{tab === 'premarket' ? <GoldPremarket {...props} /> : tab === 'trading-plan' ? <GoldTradingPlan {...props} /> : <GoldPostmarket {...props} />}</div>
  </section>
}

export default AnalysisWorkspace
