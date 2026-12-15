import { useEffect, useRef, useState } from 'react'
import { api, initializeCsrfProtection } from '../lib/api'
import useAnalysisSection from '../lib/useAnalysisSection'
import { normalizeNote, noteBody, noteColors, visibleNotes } from '../lib/notes'
import { AnalysisImages } from './AnalysisFields'
import './GoldPremarket.css'
import './PersonalNotes.css'

function NoteIcon({ name }) {
  const paths = { pin: 'm16 3 5 5-4 1-3 5-4-4 5-3 1-4M10 14l-7 7', archive: 'M3 3h18v5H3zM5 8v13h14V8M9 12h6', trash: 'M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7', restore: 'M3 10a9 9 0 1 1 2 8M3 4v6h6', close: 'm6 6 12 12M6 18 18 6', edit: 'm16 3 5 5-13 13H3v-5L16 3' }
  return <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d={paths[name]} /></svg>
}

function NoteCard({ note, view, busy, onOpen, onAction }) {
  const content = <>{note.images?.length > 0 && <span className="note-card-images"><img src={note.images[0].url} alt={note.images[0].name || 'Note image'} loading="lazy" />{note.images.length > 1 && <small>{note.images.length} images</small>}</span>}<strong>{note.title || 'Untitled note'}</strong>{note.body && <span className="note-preview">{note.body.slice(0, 700)}</span>}</>
  return <article className={'personal-note-card note-color--' + note.color}>
    <div className="note-card-top">{view !== 'trash' && <button type="button" className={'note-icon-button ' + (note.pinned ? 'is-active' : '')} title={note.pinned ? 'Unpin note' : 'Pin note'} aria-label={note.pinned ? 'Unpin note' : 'Pin note'} aria-pressed={note.pinned} disabled={busy} onClick={() => onAction(note, 'pin')}><NoteIcon name="pin" /></button>}</div>
    {view === 'trash' ? <div className="note-card-content">{content}</div> : <button type="button" className="note-card-content note-card-open" disabled={busy} onClick={() => onOpen(note.key)} aria-label={'Open note: ' + (note.title || 'Untitled note')}>{content}</button>}
    <footer>{view === 'trash' ? <button type="button" className="note-restore" disabled={busy} onClick={() => onAction(note, 'restore')}><NoteIcon name="restore" />Restore</button> : <><button type="button" className="note-icon-button" title={note.archived ? 'Unarchive note' : 'Archive note'} aria-label={note.archived ? 'Unarchive note' : 'Archive note'} disabled={busy} onClick={() => onAction(note, 'archive')}><NoteIcon name="archive" /></button><button type="button" className="note-icon-button" title="Move to Trash" aria-label="Move note to Trash" disabled={busy} onClick={() => onAction(note, 'trash')}><NoteIcon name="trash" /></button></>}</footer>
  </article>
}

function NoteEditor({ noteKey, busy, onDirtyChange, onSavingChange, onClose, onSaved }) {
  const dialog = useRef(null)
  const state = useAnalysisSection({ endpoint: '/api/notes/' + noteKey, normalize: normalizeNote, encode: noteBody, onDirtyChange, onSavingChange })
  useEffect(() => {
    const element = dialog.current
    const previousOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    element.showModal()
    return () => { element.close(); document.body.style.overflow = previousOverflow }
  }, [])
  const change = (field, value) => state.update({ ...state.data, [field]: value })
  async function save(event) {
    const saved = await state.save(event)
    if (saved) onSaved(saved)
  }
  return <dialog ref={dialog} className={'notes-dialog note-color--' + state.data.color} aria-labelledby="note-editor-title" onCancel={(event) => { event.preventDefault(); onClose() }} onClick={(event) => {
    if (event.target !== event.currentTarget) return
    const bounds = event.currentTarget.getBoundingClientRect()
    if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) onClose()
  }}>
    <div className="note-editor-header"><h2 id="note-editor-title">{state.record?.saved_at ? 'Edit note' : 'New note'}</h2><button type="button" className="note-icon-button" aria-label="Close note" disabled={state.saving || busy} onClick={onClose}><NoteIcon name="close" /></button></div>
    {state.error && <div className="premarket-alert" role="alert">{state.error}{!state.loaded && <button type="button" className="premarket-button" onClick={state.retry} disabled={state.loading}>Retry</button>}</div>}
    {state.loading && <p role="status" className="notes-loading">Loading note…</p>}
    {!state.loading && state.loaded && <form onSubmit={save}><fieldset className="note-editor-fields" disabled={state.saving || busy}>
      <label className="note-editor-title-field"><span>Title</span><input autoFocus type="text" maxLength={200} placeholder="Title" value={state.data.title} onChange={(event) => change('title', event.target.value)} aria-invalid={Boolean(state.errors.title)} /></label>
      <label className="note-editor-body-field"><span>Note</span><textarea rows={11} maxLength={20000} placeholder="Write something you want to remember…" value={state.data.body} onChange={(event) => change('body', event.target.value)} aria-invalid={Boolean(state.errors.body)} /></label>
      <AnalysisImages images={state.data.images} pending={state.data.pendingImages} onChange={(files) => change('pendingImages', files)} label="Add images · select one or more" savedLabel="Saved note images" imageLabel="Note image" />
      <div className="note-editor-options"><div className="note-colors" aria-label="Note color">{noteColors.map((color) => <button key={color} type="button" className={'note-color-swatch note-color--' + color} aria-label={color + ' note color'} title={color.charAt(0).toUpperCase() + color.slice(1)} aria-pressed={state.data.color === color} onClick={() => change('color', color)}>{state.data.color === color ? '✓' : ''}</button>)}</div><button type="button" className={'note-icon-button ' + (state.data.pinned ? 'is-active' : '')} aria-label={state.data.pinned ? 'Unpin note' : 'Pin note'} title={state.data.pinned ? 'Unpin note' : 'Pin note'} aria-pressed={state.data.pinned} onClick={() => change('pinned', !state.data.pinned)}><NoteIcon name="pin" /></button></div>
      <div className="note-editor-footer"><span role="status">{state.saving ? 'Saving…' : state.dirty ? 'Unsaved changes' : 'Your private note'}</span><div><button type="button" className="premarket-button" onClick={onClose}>Cancel</button><button type="submit" className="premarket-button premarket-button--primary" disabled={!state.data.title.trim() && !state.data.body.trim() && !state.data.images.length && !state.data.pendingImages.length}>{state.saving ? 'Saving…' : 'Save note'}</button></div></div>
    </fieldset></form>}
  </dialog>
}

export default function PersonalNotes({ onDirtyChange, onSavingChange }) {
  const [view, setView] = useState('notes')
  const [notes, setNotes] = useState([])
  const [query, setQuery] = useState('')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [attempt, setAttempt] = useState(0)
  const [noteKey, setNoteKey] = useState(null)
  const [dirty, setDirty] = useState(false)
  const [saving, setSaving] = useState(false)
  const [busy, setBusy] = useState(false)
  useEffect(() => {
    const controller = new AbortController()
    api.get('/api/notes', { params: { view }, signal: controller.signal, timeout: 15000 }).then((response) => {
      if (!controller.signal.aborted) setNotes(response.data.data)
    }).catch(() => { if (!controller.signal.aborted) setError('Could not load your notes. Check your connection and retry.') }).finally(() => { if (!controller.signal.aborted) setLoading(false) })
    return () => controller.abort()
  }, [view, attempt])
  function changeView(next) {
    if (next === view) return
    setLoading(true)
    setError('')
    setView(next)
    setMessage('')
  }
  function refresh() {
    setLoading(true)
    setError('')
    setAttempt(attempt + 1)
  }
  function close() {
    if (saving || busy || (dirty && !window.confirm('Discard unsaved note changes?'))) return
    setNoteKey(null)
    setDirty(false)
    onDirtyChange(false)
  }
  function saved(note) {
    setNotes((current) => [...current.filter((item) => item.key !== note.key), note])
    setNoteKey(null)
    setDirty(false)
    onDirtyChange(false)
    setMessage('Note saved.')
  }
  async function action(note, type) {
    if (busy || saving) return
    setBusy(true)
    onSavingChange(true)
    setError('')
    try {
      await initializeCsrfProtection()
      let response
      if (type === 'trash') response = await api.delete('/api/notes/' + note.key, { data: { revision: note.revision }, timeout: 15000 })
      else if (type === 'restore') response = await api.post('/api/notes/' + note.key + '/restore', { revision: note.revision }, { timeout: 15000 })
      else {
        const body = noteBody(normalizeNote(note))
        if (type === 'pin') body.pinned = !body.pinned
        if (type === 'archive') body.archived = !body.archived
        response = await api.put('/api/notes/' + note.key, body, { timeout: 15000 })
      }
      const updated = response.data.data
      setNotes((current) => current.map((item) => item.key === updated.key ? updated : item))
      setMessage(type === 'trash' ? 'Moved to Trash. You can restore it from the Trash tab.' : type === 'restore' ? 'Restored to ' + (updated.archived ? 'Archive.' : 'Notes.') : type === 'archive' ? (updated.archived ? 'Note archived.' : 'Moved back to Notes.') : (updated.pinned ? 'Note pinned.' : 'Note unpinned.'))
    } catch (failure) {
      setError(Object.values(failure.response?.data?.errors ?? {}).flat().join(' ') || failure.response?.data?.message || 'Could not update this note. Your saved note has not been removed from this view; refresh to check its latest status.')
    } finally {
      setBusy(false)
      onSavingChange(false)
    }
  }
  const visible = visibleNotes(notes, view, query)
  const pinned = view === 'notes' ? visible.filter((note) => note.pinned) : []
  const other = view === 'notes' ? visible.filter((note) => !note.pinned) : visible
  function cards(items) {
    return <div className="personal-notes-grid">{items.map((note) => <NoteCard key={note.key} note={note} view={view} busy={busy || saving} onOpen={setNoteKey} onAction={action} />)}</div>
  }
  return <section className="personal-notes" aria-labelledby="notes-title"><div className="premarket-heading"><div><p className="section-kicker">YOUR PERSONAL SPACE</p><h1 id="notes-title">Notes</h1><p>Ideas, reminders, and anything you want to keep.</p></div><label className="notes-search"><span className="notes-sr-only">Search notes</span><input type="search" placeholder="Search your notes…" value={query} onChange={(event) => setQuery(event.target.value)} /></label></div>
    <nav className="notes-tabs" aria-label="Note folders">{[['notes', 'Notes'], ['archive', 'Archive'], ['trash', 'Trash']].map(([key, label]) => <button type="button" key={key} className={view === key ? 'is-active' : ''} aria-pressed={view === key} disabled={busy || saving} onClick={() => changeView(key)}>{label}</button>)}</nav>
    {view === 'notes' && <button type="button" className="notes-compose" disabled={loading || busy || saving} onClick={() => setNoteKey(crypto.randomUUID())}><span>Take a note…</span><NoteIcon name="edit" /></button>}
    {view === 'trash' && <p className="notes-folder-help">Notes in Trash stay here until you restore them. Restore a note to read or edit its full contents.</p>}
    {message && <p className="notes-message" role="status">{message}</p>}
    {error && <div className="premarket-alert" role="alert">{error}<button type="button" className="premarket-button" disabled={busy} onClick={refresh}>Refresh notes</button></div>}
    {loading ? <p className="notes-loading" role="status">Loading notes…</p> : error ? null : visible.length ? <>{pinned.length > 0 && <section className="notes-group" aria-label="Pinned notes"><h2>Pinned</h2>{cards(pinned)}</section>}{other.length > 0 && <section className="notes-group" aria-label={view === 'archive' ? 'Archived notes' : view === 'trash' ? 'Trashed notes' : 'Other notes'}>{pinned.length > 0 && <h2>Other notes</h2>}{cards(other)}</section>}</> : <div className="notes-empty"><span aria-hidden="true">✎</span><h2>{query.trim() ? 'No matching notes' : view === 'archive' ? 'No archived notes' : view === 'trash' ? 'Trash is empty' : 'A place for your thoughts'}</h2><p>{query.trim() ? 'Try a different title or word.' : view === 'notes' ? 'Take your first note above. Add a color and pin it if you want to keep it close.' : view === 'archive' ? 'Archive notes you want to keep without seeing them on your main board.' : 'Notes you move to Trash can be restored here.'}</p></div>}
    {noteKey && <NoteEditor key={noteKey} noteKey={noteKey} busy={busy} onDirtyChange={(value) => { setDirty(value); onDirtyChange(value) }} onSavingChange={(value) => { setSaving(value); onSavingChange(value) }} onClose={close} onSaved={saved} />}
  </section>
}
