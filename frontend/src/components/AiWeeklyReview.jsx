import { useEffect, useState } from 'react'
import { api, initializeCsrfProtection } from '../lib/api'
import { metalName } from '../lib/metals'
import './AiWeeklyReview.css'

function Evidence({ items, onOpenTrade, onOpenCalendar }) {
  return <div className="ai-review-evidence">{items.map((item, index) => <button type="button" key={`${item.instrument}:${item.trading_date}:${item.trade_key || index}`} onClick={() => item.trade_key ? onOpenTrade(item.trading_date, item.trade_key, item.instrument) : onOpenCalendar(item.trading_date)}>{metalName(item.instrument)} · {item.trading_date} {item.trade_key ? '· Open trade →' : '· Open day →'}</button>)}</div>
}

function Findings({ title, items, onOpenTrade, onOpenCalendar }) {
  return <div className="ai-review-findings"><h3>{title}</h3>{items.length ? items.map((item, index) => <article key={index}><p>{item.text}</p><Evidence items={item.evidence} onOpenTrade={onOpenTrade} onOpenCalendar={onOpenCalendar} /></article>) : <p className="ai-review-muted">No evidence-backed finding for this week.</p>}</div>
}

export default function AiWeeklyReview({ week, metal, onOpenTrade, onOpenCalendar }) {
  const [data, setData] = useState(null)
  const [review, setReview] = useState(null)
  const [loading, setLoading] = useState(true)
  const [generating, setGenerating] = useState(false)
  const [error, setError] = useState('')
  const [selectedVersion, setSelectedVersion] = useState('latest')
  const [attempt, setAttempt] = useState(0)

  useEffect(() => {
    const controller = new AbortController()
    api.get('/api/ai-weekly-reviews/' + week, { params: { instrument: metal }, signal: controller.signal, timeout: 15000 }).then((response) => {
      if (!controller.signal.aborted) { setData(response.data.data); setReview(response.data.data.latest); setError(''); setSelectedVersion('latest') }
    }).catch(() => { if (!controller.signal.aborted) setError('Could not load AI reviews. Try again.') }).finally(() => { if (!controller.signal.aborted) setLoading(false) })
    return () => controller.abort()
  }, [week, metal, attempt])

  useEffect(() => {
    if (!review || !['queued', 'running'].includes(review.status)) return
    const timer = window.setTimeout(() => {
      api.get(`/api/ai-weekly-reviews/${week}/generations/${review.id}`, { params: { instrument: metal }, timeout: 15000 }).then((response) => {
        setReview(response.data.data)
        setData((current) => current ? { ...current, latest: response.data.data, versions: current.versions.map((item) => item.id === response.data.data.id ? { ...item, status: response.data.data.status } : item) } : current)
      }).catch(() => setError('Could not check generation status. Refresh this panel to retry.'))
    }, 2500)
    return () => window.clearTimeout(timer)
  }, [review, week, metal])

  async function generate() {
    if (generating) return
    setGenerating(true)
    setError('')
    try {
      await initializeCsrfProtection()
      const response = await api.post('/api/ai-weekly-reviews/' + week, { instrument: metal, regenerate: Boolean(review?.status === 'succeeded') }, { timeout: 15000 })
      setReview(response.data.data)
      setSelectedVersion('latest')
      setData((current) => current ? { ...current, latest: response.data.data, versions: [{ id: response.data.data.id, status: response.data.data.status, created_at: response.data.data.created_at }, ...current.versions.filter((item) => item.id !== response.data.data.id)] } : current)
    } catch (failure) {
      setError(Object.values(failure.response?.data?.errors ?? {}).flat().join(' ') || failure.response?.data?.message || 'Could not start the AI review. Please try again.')
    } finally {
      setGenerating(false)
    }
  }

  async function chooseVersion(value) {
    setSelectedVersion(value)
    if (value === 'latest') { setReview(data?.latest ?? null); return }
    setError('')
    try {
      const response = await api.get(`/api/ai-weekly-reviews/${week}/generations/${value}`, { params: { instrument: metal }, timeout: 15000 })
      setReview(response.data.data)
    } catch { setError('Could not open that review version. Please try again.') }
  }

  const output = review?.output
  return <section className="weekly-panel ai-review-panel" aria-label="AI Review Coach">
    <div className="analysis-card-heading"><div><p className="section-kicker">EVIDENCE-LINKED REFLECTION</p><h2>AI Review Coach</h2></div>{review?.outdated && <span className="ai-review-stale">Outdated · records changed</span>}</div>
    {loading ? <p role="status" className="ai-review-muted">Loading AI review…</p> : <>
      <p className="ai-review-intro">Generate a reflection from this week’s saved analysis and Journal records. Journal text is sent to OpenAI when you click generate. Review suggestions before using them.</p>
      {data?.source_summary && <p className="ai-review-coverage">{data.source_summary.trade_count} trades · {data.source_summary.plan_count} trading plans · {data.source_summary.postmarket_count} post-market reviews{data.source_summary.omitted_trade_count > 0 ? ` · ${data.source_summary.omitted_trade_count} trades omitted from the AI input` : ''}</p>}
      <div className="ai-review-toolbar"><button type="button" className="premarket-button premarket-button--primary" disabled={!data?.configured || generating || ['queued', 'running'].includes(data?.latest?.status)} onClick={generate}>{generating ? 'Starting…' : review?.status === 'succeeded' ? 'Regenerate review' : 'Generate AI review'}</button>{data?.versions?.length > 1 && <label>Version <select value={selectedVersion} onChange={(event) => chooseVersion(event.target.value)}><option value="latest">Latest</option>{data.versions.slice(1).map((item) => <option key={item.id} value={item.id}>{new Intl.DateTimeFormat('en-IN', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Kolkata' }).format(new Date(item.created_at))} · {item.status}</option>)}</select></label>}{!data?.configured && <span className="ai-review-muted">Add OPENAI_API_KEY to the backend environment to enable generation.</span>}</div>
      {error && <div className="premarket-alert" role="alert">{error}<button type="button" className="premarket-button" onClick={() => { setLoading(true); setAttempt((value) => value + 1) }}>Reload</button></div>}
      {review && <div className="ai-review-result"><p className="ai-review-meta">{metal === 'all' ? 'All metals' : metalName(metal)} · week of {week} · {new Intl.DateTimeFormat('en-IN', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Kolkata' }).format(new Date(review.created_at))} IST</p>
        {['queued', 'running'].includes(review.status) && <p role="status" className="ai-review-muted">{review.status === 'queued' ? 'Queued for generation' : 'Generating review'}… If this stays queued, start the Laravel queue worker.</p>}
        {review.status === 'failed' && <p role="alert" className="ai-review-failed">Generation failed. Check the backend API configuration and try again.</p>}
        {review.status === 'succeeded' && output && <><p className="ai-review-summary">{output.summary}</p><div className="ai-review-columns"><Findings title="What went well" items={output.strengths} onOpenTrade={onOpenTrade} onOpenCalendar={onOpenCalendar} /><Findings title="Patterns to address" items={output.patterns} onOpenTrade={onOpenTrade} onOpenCalendar={onOpenCalendar} /></div><div className="ai-review-bottom"><div><h3>Missing evidence</h3>{output.missing_evidence.length ? <ul>{output.missing_evidence.map((item, index) => <li key={index}>{item}</li>)}</ul> : <p className="ai-review-muted">None identified.</p>}</div><div><h3>One action for next week</h3><p>{output.next_action}</p></div></div></>}
      </div>}
    </>}
  </section>
}
