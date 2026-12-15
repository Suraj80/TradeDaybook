import { useEffect, useRef, useState } from 'react'
import { api, initializeCsrfProtection } from '../lib/api'
import { savedTime } from '../lib/premarket'
import { metalName, metalPriceUnit, selectedMetal } from '../lib/metals'
import GoldPlanSummary from './GoldPlanSummary'
import PlanImageGallery from './PlanImageGallery'
import './GoldPremarket.css'

const fields = [
  'xauusd_direction', 'xagusd_direction', 'dxy_direction', 'treasury_direction', 'bias', 'support_price',
  'resistance_price', 'decision', 'plan_notes', 'max_daily_loss', 'max_lots', 'events_notes',
]
const directions = ['Up', 'Down', 'Sideways']

function emptyForm(data = {}) {
  return Object.fromEntries(fields.map((key) => [key, data[key] ?? '']))
}

function GoldPremarket({ date, onDirtyChange, onSavingChange }) {
  const [form, setForm] = useState(emptyForm)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [dirty, setDirty] = useState(false)
  const [savedAt, setSavedAt] = useState(null)
  const [savedPlan, setSavedPlan] = useState(null)
  const [editing, setEditing] = useState(true)
  const [error, setError] = useState('')
  const [errors, setErrors] = useState({})
  const [reload, setReload] = useState(0)
  const [hasLoaded, setHasLoaded] = useState(false)
  const [pendingImages, setPendingImages] = useState([])
  const pendingImageRef = useRef([])
  const saved = useRef(JSON.stringify(emptyForm()))
  const formElement = useRef(null)

  useEffect(() => {
    const controller = new AbortController()
    api.get('/api/gold-premarket/' + date, { signal: controller.signal, timeout: 15000 })
      .then((response) => {
        if (controller.signal.aborted) return
        const next = emptyForm(response.data.data)
        saved.current = JSON.stringify(next)
        setForm(next)
        setSavedAt(response.data.data.saved_at)
        setSavedPlan(response.data.data.saved_at ? response.data.data : null)
        setEditing(!response.data.data.saved_at)
        setHasLoaded(true)
        setError('')
      })
      .catch((failure) => {
        if (!controller.signal.aborted) setError(failure.response?.status === 401 ? 'Your session expired. Sign in again to load your preparation.' : 'Could not load this trading date. Check your connection and try again.')
      })
      .finally(() => {
        if (!controller.signal.aborted) setLoading(false)
      })
    return () => controller.abort()
  }, [date, reload])

  useEffect(() => () => {
    pendingImageRef.current.forEach((image) => URL.revokeObjectURL(image.preview))
  }, [])

  useEffect(() => {
    function beforeUnload(event) {
      if (dirty || saving) {
        event.preventDefault()
        event.returnValue = ''
      }
    }
    window.addEventListener('beforeunload', beforeUnload)
    return () => window.removeEventListener('beforeunload', beforeUnload)
  }, [dirty, saving])

  function change(key, value) {
    const next = { ...form, [key]: value }
    const changed = JSON.stringify(next) !== saved.current || pendingImageRef.current.length > 0
    setForm(next)
    setDirty(changed)
    onDirtyChange(changed)
    setError('')
    setErrors((previous) => ({ ...previous, [key]: undefined }))
  }

  function clearPendingImages() {
    pendingImageRef.current.forEach((image) => URL.revokeObjectURL(image.preview))
    pendingImageRef.current = []
    setPendingImages([])
  }

  function chooseImages(event) {
    const files = Array.from(event.target.files ?? [])
    event.target.value = ''
    if (!files.length) return
    const existing = pendingImageRef.current
    if (existing.length + files.length > 10) {
      setError('Choose up to 10 new images per save.')
      return
    }
    if (files.some((file) => !['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024)) {
      setError('Use JPEG, PNG or WebP images, up to 2 MB each.')
      return
    }
    if (existing.reduce((total, image) => total + image.file.size, 0) + files.reduce((total, file) => total + file.size, 0) > 7 * 1024 * 1024) {
      setError('Choose images totaling 7 MB or less per save.')
      return
    }
    const next = [...existing, ...files.map((file) => ({ file, preview: URL.createObjectURL(file), key: crypto.randomUUID() }))]
    pendingImageRef.current = next
    setPendingImages(next)
    setDirty(true)
    onDirtyChange(true)
    setError('')
  }

  function removePendingImage(key) {
    const removed = pendingImageRef.current.find((image) => image.key === key)
    if (removed) URL.revokeObjectURL(removed.preview)
    const next = pendingImageRef.current.filter((image) => image.key !== key)
    pendingImageRef.current = next
    setPendingImages(next)
    const changed = next.length > 0 || JSON.stringify(form) !== saved.current
    setDirty(changed)
    onDirtyChange(changed)
  }

  async function save(event) {
    event.preventDefault()
    if (saving || loading || !hasLoaded) return
    setSaving(true)
    onSavingChange(true)
    setError('')
    setErrors({})
    const body = Object.fromEntries(fields.filter((key) => key !== (selectedMetal() === 'silver100' ? 'xauusd_direction' : 'xagusd_direction')).map((key) => [key, form[key] === '' ? null : form[key]]))
    try {
      await initializeCsrfProtection()
      let response
      if (pendingImageRef.current.length) {
        const upload = new FormData()
        upload.append('_method', 'PUT')
        Object.entries(body).forEach(([key, value]) => upload.append(key, value ?? ''))
        pendingImageRef.current.forEach((image) => upload.append('images[]', image.file))
        response = await api.post('/api/gold-premarket/' + date, upload, { timeout: 60000 })
      } else {
        response = await api.put('/api/gold-premarket/' + date, body, { timeout: 15000 })
      }
      const next = emptyForm(response.data.data)
      saved.current = JSON.stringify(next)
      setForm(next)
      setSavedAt(response.data.data.saved_at)
      setSavedPlan(response.data.data)
      clearPendingImages()
      setEditing(false)
      setDirty(false)
      onDirtyChange(false)
      window.scrollTo({ top: 0, behavior: 'smooth' })
    } catch (failure) {
      const fieldErrors = failure.response?.data?.errors ?? {}
      setErrors(fieldErrors)
      setError(failure.response?.status === 422 ? Object.values(fieldErrors).flat().join(' ') || 'Check the highlighted fields, then save again.' : failure.response?.status === 413 ? 'The upload is too large. Choose fewer or smaller images, then save again.' : failure.response?.status === 401 ? 'Your session expired. Your entries are still here; sign in again before saving.' : failure.response?.status === 419 ? 'Your security session expired. Try saving again.' : 'Could not save. Your entries are still here—check your connection and try again.')
      const firstField = Object.keys(fieldErrors)[0]
      if (firstField) formElement.current?.elements.namedItem(firstField)?.focus()
    } finally {
      setSaving(false)
      onSavingChange(false)
    }
  }

  function field(name, label, options = {}) {
    return <PremarketField name={name} label={label} value={form[name]} error={errors[name]?.[0]} onChange={change} {...options} />
  }

  function cancelEditing() {
    if (dirty && !window.confirm('Discard unsaved changes and return to your saved plan?')) return
    clearPendingImages()
    setForm(emptyForm(savedPlan))
    setDirty(false)
    onDirtyChange(false)
    setError('')
    setErrors({})
    setEditing(false)
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  return (
    <section className="premarket-page" aria-labelledby="premarket-title">
      <div className="analysis-section-intro"><h2 id="premarket-title">Pre-market</h2><p>A few clear notes before the trading day begins.</p></div>

      {error && <div className="premarket-alert" role="alert">{error}{!hasLoaded && <button className="premarket-button" type="button" disabled={loading} onClick={() => { setLoading(true); setReload((previous) => previous + 1) }}>Retry loading</button>}</div>}
      {loading && <p className="premarket-loading" role="status">Loading your preparation…</p>}

      {!loading && hasLoaded && !editing && savedPlan && <GoldPlanSummary plan={savedPlan} onEdit={() => setEditing(true)} />}

      {!loading && hasLoaded && editing && <form ref={formElement} onSubmit={save}>
        <fieldset className="premarket-form" disabled={loading || saving || !hasLoaded}>
          <section className="premarket-card">
            <div className="premarket-section-title"><span>01</span><h2>Market view</h2></div>
            <div className="premarket-market-grid">
              {field('dxy_direction', 'DXY direction', { options: directions })}
              {field('treasury_direction', 'US 10-year Treasury yield', { options: directions })}
              {selectedMetal() === 'silver100' ? field('xagusd_direction', 'XAGUSD direction', { options: directions }) : field('xauusd_direction', 'XAUUSD direction', { options: directions })}
              {field('bias', metalName() + ' bias', { options: ['Bullish', 'Bearish', 'Neutral'] })}
            </div>
          </section>

          <div className="premarket-two-columns">
            <section className="premarket-card">
              <div className="premarket-section-title"><span>02</span><h2>Key levels</h2></div>
              <div className="premarket-fields">
                {field('support_price', 'Support (' + metalPriceUnit() + ')' , { type: 'number', min: 0, max: 99999999, step: '0.0001', placeholder: 'e.g. 9000' })}
                {field('resistance_price', 'Resistance (' + metalPriceUnit() + ')' , { type: 'number', min: 0, max: 99999999, step: '0.0001', placeholder: 'e.g. 9050' })}
              </div>
            </section>
            <section className="premarket-card">
              <div className="premarket-section-title"><span>03</span><h2>Risk limits</h2></div>
              <div className="premarket-fields">
                {field('max_daily_loss', 'Maximum daily loss (₹)', { type: 'number', min: 0, max: 9999999999.99, step: '0.01', placeholder: 'Your daily limit' })}
                {field('max_lots', 'Maximum lots per trade', { type: 'number', min: 1, max: 100000, step: 1, placeholder: 'Whole lots' })}
              </div>
            </section>
          </div>

          <section className="premarket-card">
            <div className="premarket-section-title"><span>04</span><h2>Decision & notes</h2></div>
            <div className="premarket-decision">{field('decision', 'My decision', { options: ['Trade', 'Wait', 'Skip'] })}</div>
            {field('plan_notes', 'Preparation notes', { type: 'textarea', rows: 4, placeholder: 'Summarize your market view and when you would trade or wait.' })}
          </section>

          <section className="premarket-card">
            <div className="premarket-section-title"><span>05</span><h2>Events / notes</h2></div>
            {field('events_notes', 'Important events and observations', { type: 'textarea', rows: 3, placeholder: 'Add event times in IST and anything else you want to remember.' })}
          </section>

          <section className="premarket-card">
            <div className="premarket-section-title"><span>06</span><h2>Plan chart images</h2></div>
            <p className="premarket-image-help">Upload TradingView chart screenshots for this plan. JPEG, PNG or WebP · up to 2 MB each and 7 MB total per save.</p>
            <label className="premarket-image-picker"><span>Add images · select more than one</span><input type="file" accept="image/jpeg,image/png,image/webp" multiple onChange={chooseImages} /></label>
            {pendingImages.length > 0 && <div className="premarket-image-gallery">{pendingImages.map((image) => <figure key={image.key}><img src={image.preview} alt={image.file.name} /><figcaption><span>{image.file.name} · Not saved yet</span><button className="premarket-button" type="button" onClick={() => removePendingImage(image.key)} aria-label={'Remove selected image ' + image.file.name}>Remove</button></figcaption></figure>)}</div>}
            {savedPlan?.images?.length > 0 && <><p className="premarket-image-help">Saved images</p><PlanImageGallery images={savedPlan.images} /></>}
          </section>

          <div className="premarket-save-bar">
            <div role="status" aria-live="polite"><strong>{saving ? 'Saving…' : dirty ? 'Unsaved changes' : savedAt ? 'Saved' : 'Not saved yet'}</strong><span>{savedAt ? 'Last saved ' + savedTime(savedAt) : 'All fields are optional. Save whatever you have prepared.'}</span></div>
            <div className="premarket-save-actions">{savedPlan && <button className="premarket-button" type="button" onClick={cancelEditing}>Cancel editing</button>}<button className="premarket-button premarket-button--primary" type="submit">{saving ? 'Saving…' : 'Save pre-market'}</button></div>
          </div>
        </fieldset>
      </form>}
    </section>
  )
}

function PremarketField({ name, label, value, error, onChange, options, type = 'text', rows = 3, ...inputProps }) {
  const id = 'premarket-' + name
  const attributes = { id, name, value, 'aria-invalid': Boolean(error), 'aria-describedby': error ? id + '-error' : undefined, onChange: (event) => onChange(name, event.target.value) }
  return <div className="premarket-field">
    <label htmlFor={id}>{label}</label>
    {options ? <select {...attributes}><option value="">Select…</option>{options.map((option) => <option key={option} value={option}>{option}</option>)}</select>
      : type === 'textarea' ? <textarea {...attributes} {...inputProps} rows={rows} maxLength={5000} />
        : <input {...attributes} {...inputProps} type={type} />}
    {error && <small className="premarket-field-error" id={id + '-error'}>{error}</small>}
  </div>
}

export default GoldPremarket
