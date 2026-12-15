import test from 'node:test'
import assert from 'node:assert/strict'
import { normalizeNote, noteBody, visibleNotes } from './notes.js'

test('note serialization keeps text and revision without submitting ownership or deletion metadata', () => {
  const body = noteBody(normalizeNote({ title: ' Idea ', body: 'Line one\nLine two', pinned: true, color: 'yellow', revision: 2, user_id: 9, deleted_at: 'date' }))
  assert.deepEqual(body, { title: 'Idea', body: 'Line one\nLine two', pinned: true, color: 'yellow', archived: false, revision: 2 })
  assert.equal(normalizeNote({ color: 'unknown' }).color, 'default')
  assert.equal(noteBody(normalizeNote(null)).body, null)
})

test('note filtering separates active, archived and trashed notes', () => {
  const notes = [{ key: 'a', title: 'Idea', archived: false }, { key: 'b', title: 'Saved', archived: true }, { key: 'c', title: 'Trash', deleted_at: 'date' }]
  assert.deepEqual(visibleNotes(notes, 'notes', '').map((note) => note.key), ['a'])
  assert.deepEqual(visibleNotes(notes, 'archive', '').map((note) => note.key), ['b'])
  assert.deepEqual(visibleNotes(notes, 'trash', '').map((note) => note.key), ['c'])
})

test('note uploads include queued files without resubmitting saved image metadata', () => {
  const data = normalizeNote({ images: [{ id: 7, url: '/private-image' }] })
  assert.deepEqual(data.images, [{ id: 7, url: '/private-image' }])
  assert.equal('images' in noteBody(data), false)
  data.pendingImages = ['queued image']
  assert.deepEqual(noteBody(data).images, ['queued image'])
  assert.equal(noteBody(data).title, null)
  assert.equal(noteBody(data).body, null)
})

test('search finds titles and body text while pinning takes precedence over recency', () => {
  const notes = [{ key: 'a', title: 'Older', body: 'Remember this', pinned: true, saved_at: '2026-12-01' }, { key: 'b', title: 'Recent', saved_at: '2026-12-15' }]
  assert.deepEqual(visibleNotes(notes, 'notes', '').map((note) => note.key), ['a', 'b'])
  assert.deepEqual(visibleNotes(notes, 'notes', ' REMEMBER ').map((note) => note.key), ['a'])
  assert.deepEqual(visibleNotes(notes, 'notes', 'recent').map((note) => note.key), ['b'])
  assert.deepEqual(visibleNotes(notes, 'notes', 'missing'), [])
  assert.equal(notes[0].key, 'a')
})
