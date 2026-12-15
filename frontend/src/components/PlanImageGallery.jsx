import { useEffect, useRef, useState } from 'react'
import { api } from '../lib/api'
import './PlanImageGallery.css'

function PlanImageGallery({ images, imageLabel = 'Plan chart' }) {
  const dialog = useRef(null)
  const [selected, setSelected] = useState(null)
  const [source, setSource] = useState('')
  const [error, setError] = useState('')

  useEffect(() => {
    if (!selected) return
    const element = dialog.current
    const controller = new AbortController()
    let objectUrl
    element.showModal()
    api.get(selected.url, { responseType: 'blob', signal: controller.signal, timeout: 15000 }).then((response) => {
      if (controller.signal.aborted) return
      objectUrl = URL.createObjectURL(response.data)
      setSource(objectUrl)
    }).catch((failure) => {
      if (!controller.signal.aborted) setError(failure.response?.status === 401 ? 'Your session expired. Sign in again to view this image.' : 'Could not load this image. Close and try again.')
    })
    return () => {
      controller.abort()
      element.close()
      if (objectUrl) URL.revokeObjectURL(objectUrl)
    }
  }, [selected])

  function open(image) {
    setSource('')
    setError('')
    setSelected(image)
  }

  return <><div className="premarket-image-gallery">{images.map((image, index) => <figure key={image.id}><button type="button" className="plan-image-open" onClick={() => open(image)} aria-label={'View ' + imageLabel.toLowerCase() + ' ' + (index + 1) + ' at full size'}><img src={image.url} alt={image.name || imageLabel + ' ' + (index + 1)} loading="lazy" /></button><figcaption>{image.name || imageLabel + ' ' + (index + 1)}</figcaption></figure>)}</div>
    {selected && <dialog ref={dialog} className="plan-image-dialog" aria-label={selected.name || imageLabel} onClose={() => setSelected(null)} onClick={(event) => { if (event.target === event.currentTarget) setSelected(null) }}><div className="plan-image-dialog-bar"><span>{selected.name || imageLabel}</span><button type="button" onClick={() => setSelected(null)} aria-label="Close image">×</button></div>{error ? <p role="alert">{error}</p> : source ? <img src={source} alt={selected.name || imageLabel} /> : <p role="status">Loading image…</p>}</dialog>}
  </>
}

export default PlanImageGallery
