export const playbookFields = ['name', 'entry_rules', 'invalidation', 'exit_plan']

export function normalizePlaybook(record) {
  return { ...Object.fromEntries(playbookFields.map((field) => [field, record?.[field] ?? ''])), revision: record?.revision ?? 0, images: record?.images ?? [], pendingImages: [] }
}

export function playbookBody(data) {
  return { ...Object.fromEntries(playbookFields.map((field) => [field, data[field] === '' ? null : data[field]])), revision: data.revision, ...(data.pendingImages.length ? { images: data.pendingImages } : {}) }
}

export function filterPlaybook(setups, query) {
  const term = query.trim().toLocaleLowerCase()
  return term ? setups.filter((setup) => playbookFields.some((field) => (setup[field] ?? '').toLocaleLowerCase().includes(term))) : setups
}
