import { useEffect, useState } from 'react'
import PlanImageGallery from './PlanImageGallery'

export function AnalysisField({ name, label, value, onChange, options, emptyLabel = 'Select…', type = 'text', error, rows = 3, ...props }) {
  const id = 'analysis-' + name
  const attributes = { id, name, value: value ?? '', onChange: (event) => onChange(event.target.value), 'aria-invalid': Boolean(error), 'aria-describedby': error ? id + '-error' : undefined }
  return <div className="premarket-field"><label htmlFor={id}>{label}</label>
    {options ? <select {...attributes} {...props}><option value="">{emptyLabel}</option>{options.map((option) => <option key={option} value={option}>{option}</option>)}</select>
      : type === 'textarea' ? <textarea {...attributes} {...props} rows={rows} maxLength={5000} />
        : <input {...attributes} {...props} type={type} />}
    {error && <small className="premarket-field-error" id={id + '-error'}>{error}</small>}
  </div>
}

function PendingImage({ file, onRemove }) {
  const [source, setSource] = useState('')
  useEffect(() => {
    const reader = new FileReader()
    reader.onload = () => setSource(reader.result)
    reader.readAsDataURL(file)
    return () => {
      reader.onload = null
      if (reader.readyState === FileReader.LOADING) reader.abort()
    }
  }, [file])
  return <figure>{source && <img src={source} alt={file.name} />}<figcaption><span>{file.name} · Not saved yet</span><button type="button" className="premarket-button" onClick={onRemove}>Remove</button></figcaption></figure>
}

export function AnalysisImages({ images = [], pending = [], onChange, label = 'Chart images · optional, multiple', savedLabel = 'Saved chart images', imageLabel = 'Plan chart' }) {
  const [error, setError] = useState('')
  function choose(event) {
    const files = Array.from(event.target.files ?? [])
    event.target.value = ''
    if (files.some((file) => !['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024)) {
      setError('Use JPEG, PNG or WebP images up to 2 MB each.')
      return
    }
    if (pending.length + files.length > 10) {
      setError('Choose up to 10 new images per save.')
      return
    }
    setError('')
    onChange([...pending, ...files])
  }
  return <div className="analysis-images">
    <label className="premarket-image-picker"><span>{label}</span><input type="file" multiple accept="image/jpeg,image/png,image/webp" onChange={choose} /></label>
    <p className="premarket-image-help">Up to 2 MB per image, 10 new images and 7 MB total across this form per save.</p>
    {error && <p className="premarket-field-error" role="alert">{error}</p>}
    {pending.length > 0 && <div className="premarket-image-gallery">{pending.map((file, index) => <PendingImage key={index} file={file} onRemove={() => onChange(pending.filter((_, position) => position !== index))} />)}</div>}
    {images.length > 0 && <><p className="premarket-image-help">{savedLabel}</p><PlanImageGallery images={images} imageLabel={imageLabel} /></>}
  </div>
}

export function AnalysisStatus({ state, label }) {
  return <div className="premarket-save-bar"><div role="status" aria-live="polite"><strong>{state.saving ? 'Saving…' : state.dirty ? 'Unsaved changes' : state.record?.saved_at ? 'Saved' : 'Not saved yet'}</strong><span>Partial entries can be saved.</span></div><div className="premarket-save-actions">{state.record?.saved_at && <button className="premarket-button" type="button" onClick={state.cancel}>Cancel editing</button>}<button className="premarket-button premarket-button--primary" type="submit">{state.saving ? 'Saving…' : label}</button></div></div>
}

export function AnalysisFeedback({ state }) {
  return <>{state.error && <div className="premarket-alert" role="alert">{state.error}{!state.loaded && <button className="premarket-button" type="button" disabled={state.loading} onClick={state.retry}>Retry loading</button>}</div>}{state.loading && <p className="premarket-loading" role="status">Loading your analysis…</p>}</>
}
