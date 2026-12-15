export const noteColors = ['default', 'yellow', 'green', 'blue', 'pink', 'purple']

export function normalizeNote(record) {
  return { title: record?.title ?? '', body: record?.body ?? '', color: noteColors.includes(record?.color) ? record.color : 'default', pinned: Boolean(record?.pinned), archived: Boolean(record?.archived), revision: record?.revision ?? 0, images: record?.images ?? [], pendingImages: [] }
}

export function noteBody(data) {
  return { title: data.title.trim() || null, body: data.body.trim() || null, color: data.color, pinned: data.pinned, archived: data.archived, revision: data.revision, ...(data.pendingImages?.length ? { images: data.pendingImages } : {}) }
}

export function visibleNotes(notes, view, query) {
  const term = query.trim().toLocaleLowerCase()
  return notes.filter((note) => {
    const inView = view === 'trash' ? Boolean(note.deleted_at) : !note.deleted_at && Boolean(note.archived) === (view === 'archive')
    return inView && (!term || ((note.title ?? '') + '\n' + (note.body ?? '')).toLocaleLowerCase().includes(term))
  }).sort((a, b) => Number(Boolean(b.pinned)) - Number(Boolean(a.pinned)) || (b.saved_at ?? '').localeCompare(a.saved_at ?? '') || a.key.localeCompare(b.key))
}
