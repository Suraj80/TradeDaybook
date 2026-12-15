import { useState } from 'react'
import { api, initializeCsrfProtection } from '../lib/api'
import './DeleteRecordButton.css'

export default function DeleteRecordButton({ endpoint, record, label, confirmation, disabled = false, onDeletingChange, onDeleted }) {
  const [deleting, setDeleting] = useState(false)
  const [error, setError] = useState('')
  async function remove() {
    if (disabled || deleting || !window.confirm(confirmation)) return
    setDeleting(true)
    onDeletingChange(true)
    setError('')
    let deleted = false
    try {
      await initializeCsrfProtection()
      await api.delete(endpoint, { data: { revision: record.revision }, timeout: 15000 })
      deleted = true
    } catch (failure) {
      setError(Object.values(failure.response?.data?.errors ?? {}).flat().join(' ') || failure.response?.data?.message || 'Could not confirm deletion. Refresh this list to check the latest record.')
    } finally {
      setDeleting(false)
      onDeletingChange(false)
    }
    if (deleted) onDeleted()
  }
  return <span className="delete-record-action"><button type="button" className="premarket-button delete-record-button" disabled={disabled || deleting} onClick={remove}>{deleting ? 'Deleting…' : label}</button>{error && <span className="delete-record-error" role="alert">{error}</span>}</span>
}
