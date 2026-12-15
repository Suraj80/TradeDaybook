import { useEffect, useRef, useState } from 'react'
import { api, initializeCsrfProtection } from './api'

function filesIn(value) {
  if (value instanceof File) return [value]
  if (value && typeof value === 'object') return Object.values(value).flatMap(filesIn)
  return []
}

function append(upload, value, prefix) {
  if (value instanceof File) upload.append(prefix, value)
  else if (value && typeof value === 'object') Object.entries(value).forEach(([key, item]) => append(upload, item, prefix ? prefix + '[' + key + ']' : key))
  else upload.append(prefix, value ?? '')
}

export default function useAnalysisSection({ endpoint, normalize, encode, onDirtyChange, onSavingChange }) {
  const [data, setData] = useState(() => normalize(null))
  const [record, setRecord] = useState(null)
  const [reference, setReference] = useState(null)
  const [risk, setRisk] = useState(null)
  const [playbook, setPlaybook] = useState([])
  const [loading, setLoading] = useState(true)
  const [loaded, setLoaded] = useState(false)
  const [saving, setSaving] = useState(false)
  const [dirty, setDirty] = useState(false)
  const [editing, setEditing] = useState(true)
  const [error, setError] = useState('')
  const [errors, setErrors] = useState({})
  const [attempt, setAttempt] = useState(0)
  const baseline = useRef('')

  useEffect(() => {
    const controller = new AbortController()
    api.get(endpoint, { signal: controller.signal, timeout: 15000 }).then((response) => {
      if (controller.signal.aborted) return
      const next = normalize(response.data.data)
      baseline.current = JSON.stringify(next)
      setData(next)
      setRecord(response.data.data)
      setReference(response.data.reference ?? null)
      setRisk(response.data.risk ?? null)
      setPlaybook(response.data.playbook ?? [])
      setLoaded(true)
      setEditing(!response.data.data.saved_at)
      setError('')
    }).catch(() => {
      if (!controller.signal.aborted) setError('Could not load this analysis. Check your connection and try again.')
    }).finally(() => {
      if (!controller.signal.aborted) setLoading(false)
    })
    return () => controller.abort()
  }, [endpoint, normalize, attempt])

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

  function update(next) {
    setData(next)
    const changed = JSON.stringify(next) !== baseline.current
    setDirty(changed)
    onDirtyChange(changed)
    setErrors({})
    setError('')
  }

  async function save(event) {
    event.preventDefault()
    if (!loaded || loading || saving) return
    const body = encode(data)
    const files = filesIn(body)
    if (files.length > 10 || files.reduce((sum, file) => sum + file.size, 0) > 7 * 1024 * 1024) {
      setError('Choose up to 10 new images totaling 7 MB or less per save.')
      window.scrollTo({ top: 0, behavior: 'smooth' })
      return
    }
    setSaving(true)
    onSavingChange(true)
    setError('')
    setErrors({})
    try {
      await initializeCsrfProtection()
      let response
      if (files.length) {
        const upload = new FormData()
        upload.append('_method', 'PUT')
        Object.entries(body).forEach(([key, value]) => append(upload, value, key))
        response = await api.post(endpoint, upload, { timeout: 60000 })
      } else response = await api.put(endpoint, body, { timeout: 15000 })
      const next = normalize(response.data.data)
      baseline.current = JSON.stringify(next)
      setData(next)
      setRecord(response.data.data)
      setReference(response.data.reference ?? null)
      setRisk(response.data.risk ?? null)
      setPlaybook(response.data.playbook ?? [])
      setEditing(false)
      setDirty(false)
      onDirtyChange(false)
      window.scrollTo({ top: 0, behavior: 'smooth' })
      return response.data.data
    } catch (failure) {
      const fields = failure.response?.data?.errors ?? {}
      setErrors(fields)
      setError(Object.values(fields).flat().join(' ') || (failure.response?.status === 413 ? 'The upload is too large. Choose fewer or smaller images.' : 'Could not save. Your entries and selected images are still here; try again.'))
      window.scrollTo({ top: 0, behavior: 'smooth' })
    } finally {
      setSaving(false)
      onSavingChange(false)
    }
  }

  function cancel() {
    if (dirty && !window.confirm('Discard unsaved changes and return to the saved analysis?')) return
    const next = normalize(record)
    baseline.current = JSON.stringify(next)
    setData(next)
    setDirty(false)
    onDirtyChange(false)
    setEditing(false)
    setErrors({})
    setError('')
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  function retry() {
    setLoading(true)
    setAttempt((value) => value + 1)
  }

  return { data, record, reference, risk, playbook, loading, loaded, saving, dirty, editing, error, errors, update, save, cancel, retry, edit: () => setEditing(true) }
}
