import { metalName } from '../lib/metals'
import { useEffect, useState } from 'react'
import { api } from '../lib/api'
import useAnalysisSection from '../lib/useAnalysisSection'
import { filterPlaybook, normalizePlaybook, playbookBody } from '../lib/playbook'
import { AnalysisFeedback, AnalysisField, AnalysisImages } from './AnalysisFields'
import PlanImageGallery from './PlanImageGallery'
import DeleteRecordButton from './DeleteRecordButton'
import './GoldPremarket.css'
import './GoldPlaybook.css'

export function PlaybookRules({ setup, showImages = true }) {
  return <div className="playbook-rules"><dl>{[['Entry conditions', setup.entry_rules], ['Stop-loss / invalidation', setup.invalidation], ['Target / exit approach', setup.exit_plan]].map(([label, value]) => <div key={label}><dt>{label}</dt><dd>{value || 'Not added yet'}</dd></div>)}</dl>{showImages && setup.images?.length > 0 && <PlanImageGallery images={setup.images} />}</div>
}

function PlaybookList({ onSelect, onSavingChange }) {
  const [setups, setSetups] = useState(null)
  const [query, setQuery] = useState('')
  const [error, setError] = useState('')
  const [attempt, setAttempt] = useState(0)
  const [deleting, setDeleting] = useState(false)
  useEffect(() => {
    const controller = new AbortController()
    api.get('/api/gold-playbook', { signal: controller.signal, timeout: 15000 }).then((response) => {
      if (!controller.signal.aborted) { setSetups(response.data.data); setError('') }
    }).catch(() => { if (!controller.signal.aborted) setError('Could not load your playbook. Retry to see your saved setups.') })
    return () => controller.abort()
  }, [attempt])
  if (error) return <div className="premarket-alert" role="alert">{error}<button type="button" className="premarket-button" onClick={() => setAttempt(attempt + 1)}>Retry</button></div>
  if (!setups) return <p className="premarket-loading" role="status">Loading your playbook…</p>
  const visible = filterPlaybook(setups, query)
  return <>
    <div className="playbook-toolbar"><label className="playbook-search"><span>Find a setup</span><input type="search" value={query} placeholder="Search names or rules…" onChange={(event) => setQuery(event.target.value)} /></label><span className="playbook-count" role="status">{visible.length} of {setups.length} setups</span><button type="button" className="premarket-button premarket-button--primary" disabled={deleting} onClick={() => onSelect(crypto.randomUUID())}>+ Add setup</button></div>
    {visible.length ? <div className="playbook-grid">{visible.map((setup) => <article className="playbook-card" key={setup.key}>
      {setup.images.length > 0 ? <div className="playbook-cover"><img src={setup.images[0].url} alt={'Example chart for ' + setup.name} loading="lazy" /></div> : <div className="playbook-cover playbook-cover--empty" aria-hidden="true"><span>◇</span></div>}
      <div className="playbook-card-body"><h2>{setup.name}</h2><div className="playbook-card-actions"><button type="button" className="premarket-button" disabled={deleting} onClick={() => onSelect(setup.key)}>View / edit setup <span aria-hidden="true">↗</span></button><DeleteRecordButton endpoint={'/api/gold-playbook/' + setup.key} record={setup} label="Delete" confirmation={'Delete "' + setup.name + '" from the playbook? Existing linked trades will retain their saved rules and examples.'} disabled={deleting} onDeletingChange={(value) => { setDeleting(value); onSavingChange(value) }} onDeleted={() => { setSetups(null); setAttempt((value) => value + 1) }} /></div></div>
    </article>)}</div> : <div className="premarket-card playbook-empty"><span aria-hidden="true">◇</span><h2>{setups.length ? 'No matching setups' : 'Your setups, written clearly'}</h2><p>{setups.length ? 'Try a different name or keyword.' : 'Save your entry conditions, invalidation rule, and exit approach. Select a setup later when you log a Journal trade.'}</p>{setups.length > 0 && <button type="button" className="premarket-button" onClick={() => setQuery('')}>Clear search</button>}</div>}
  </>
}

function PlaybookEditor({ setupKey, onDirtyChange, onSavingChange, onBack, onDeleted }) {
  const [deleting, setDeleting] = useState(false)
  const state = useAnalysisSection({ endpoint: '/api/gold-playbook/' + setupKey, normalize: normalizePlaybook, encode: playbookBody, onDirtyChange, onSavingChange })
  const change = (field, value) => state.update({ ...state.data, [field]: value })
  return <>
    <div className="record-editor-actions"><button type="button" className="premarket-button" onClick={onBack} disabled={state.saving || deleting}>← All setups</button>{state.record?.saved_at && <DeleteRecordButton endpoint={'/api/gold-playbook/' + setupKey} record={state.record} label="Delete setup" confirmation="Delete this setup from the playbook? Existing linked trades will retain their saved rules and examples. Unsaved edits will be discarded." disabled={state.saving || deleting} onDeletingChange={(value) => { setDeleting(value); onSavingChange(value) }} onDeleted={onDeleted} />}</div>
    <AnalysisFeedback state={state} />
    {!state.loading && state.loaded && (!state.editing ? <section className="premarket-card playbook-detail"><div className="analysis-card-heading"><div><p className="section-kicker">{metalName().toUpperCase()}</p><h2>{state.record.name}</h2></div><button type="button" className="premarket-button" disabled={deleting} onClick={state.edit}>Edit setup</button></div><PlaybookRules setup={state.record} /><p className="analysis-help">This setup is available in Journal when recording a trade.</p></section> : <form onSubmit={state.save}><fieldset className="premarket-form" disabled={state.saving || deleting}>
      <section className="premarket-card playbook-detail"><h2>{state.record?.saved_at ? 'Edit setup' : 'Create a setup'}</h2><p className="analysis-help">Start with a name and add the rules you want to repeat. You can complete or refine them later.</p>
        <AnalysisField name="playbook-name" label="Setup name *" required maxLength={120} placeholder="e.g. Breakout retest" value={state.data.name} onChange={(value) => change('name', value)} error={state.errors.name?.[0]} />
        {[
          ['entry_rules', 'Entry conditions', 'What must happen before you enter?'],
          ['invalidation', 'Stop-loss / invalidation', 'What price level or condition makes the setup invalid?'],
          ['exit_plan', 'Target / exit approach', 'Where or under what conditions will you take profit or exit?'],
        ].map(([field, label, placeholder]) => <AnalysisField key={field} name={'playbook-' + field} type="textarea" rows={4} label={label} placeholder={placeholder} value={state.data[field]} onChange={(value) => change(field, value)} error={state.errors[field]?.[0]} />)}
      </section>
      <section className="premarket-card"><h3>Example chart images</h3><AnalysisImages images={state.data.images} pending={state.data.pendingImages} onChange={(files) => change('pendingImages', files)} /></section>
      <div className="premarket-save-bar"><span role="status">{state.saving ? 'Saving…' : state.dirty ? 'Unsaved changes' : 'Setup details'}</span><div className="premarket-save-actions"><button type="button" className="premarket-button" onClick={state.record?.saved_at ? state.cancel : onBack}>Cancel</button><button type="submit" className="premarket-button premarket-button--primary">{state.saving ? 'Saving…' : 'Save setup'}</button></div></div>
    </fieldset></form>)}
  </>
}

export default function GoldPlaybook({ onDirtyChange, onSavingChange }) {
  const [setupKey, setSetupKey] = useState(null)
  const [dirty, setDirty] = useState(false)
  const [saving, setSaving] = useState(false)
  function back() {
    if (saving || (dirty && !window.confirm('Discard unsaved setup changes?'))) return
    setDirty(false)
    onDirtyChange(false)
    setSetupKey(null)
    window.scrollTo({ top: 0 })
  }
  return <section className="gold-playbook" aria-labelledby="playbook-title"><div className="premarket-heading"><div><p className="section-kicker">{metalName().toUpperCase()} · YOUR SETUP LIBRARY</p><h1 id="playbook-title">Setup Playbook</h1><p>Build a library of repeatable setups and use them in your Journal.</p></div><span className="playbook-heading-note">Entry · Invalidation · Exit</span></div>{setupKey ? <PlaybookEditor key={setupKey} setupKey={setupKey} onDirtyChange={(value) => { setDirty(value); onDirtyChange(value) }} onSavingChange={(value) => { setSaving(value); onSavingChange(value) }} onBack={back} onDeleted={() => { setDirty(false); onDirtyChange(false); setSetupKey(null) }} /> : <PlaybookList onSelect={(key) => { if (!saving) setSetupKey(key) }} onSavingChange={(value) => { setSaving(value); onSavingChange(value) }} />}</section>
}
