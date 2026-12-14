import { useEffect, useState } from 'react'
import './App.css'

function App() {
  const [backend, setBackend] = useState({ status: 'checking', name: '' })

  useEffect(() => {
    let isMounted = true

    fetch('/api/health')
      .then((response) => {
        if (!response.ok) {
          throw new Error('Backend returned an error')
        }

        return response.json()
      })
      .then((data) => {
        if (isMounted) {
          setBackend({ status: 'connected', name: data.application })
        }
      })
      .catch(() => {
        if (isMounted) {
          setBackend({ status: 'offline', name: '' })
        }
      })

    return () => {
      isMounted = false
    }
  }, [])

  const statusLabels = {
    checking: 'Checking connection',
    connected: 'Backend connected',
    offline: 'Backend not running',
  }

  return (
    <main className="page-shell">
      <header className="topbar">
        <a className="brand" href="/" aria-label="TradeDaybook home">
          <span className="brand-mark" aria-hidden="true">T</span>
          <span>TradeDaybook</span>
        </a>
        <span className="topbar-label">Trading journal</span>
      </header>

      <section className="welcome-card" aria-labelledby="welcome-title">
        <div className="welcome-copy">
          <p className="eyebrow">Your workspace</p>
          <h1 id="welcome-title">Build with clarity.</h1>
          <p className="intro">
            Your trading journal workspace is ready. This React frontend is
            connected to a Laravel API backend.
          </p>
          <div className={`connection connection--${backend.status}`} role="status">
            <span className="connection-dot" aria-hidden="true" />
            <span>{statusLabels[backend.status]}</span>
            {backend.name && <span className="connection-name">· {backend.name}</span>}
          </div>
        </div>

        <div className="welcome-art" aria-hidden="true">
          <div className="chart-card">
            <div className="chart-heading"><span /><span /><span /></div>
            <div className="chart-grid">
              <span className="chart-line" />
              <span className="chart-candle candle-one" />
              <span className="chart-candle candle-two" />
              <span className="chart-candle candle-three" />
              <span className="chart-candle candle-four" />
              <span className="chart-candle candle-five" />
              <span className="chart-candle candle-six" />
            </div>
          </div>
          <span className="art-orbit art-orbit-one" />
          <span className="art-orbit art-orbit-two" />
        </div>
      </section>

      <section className="stack-section" aria-labelledby="stack-title">
        <div className="section-heading">
          <div>
            <p className="eyebrow">Project foundation</p>
            <h2 id="stack-title">A clean start for your workflow.</h2>
          </div>
          <p>Two focused apps, one connected development setup.</p>
        </div>
        <div className="stack-grid">
          <article className="stack-card">
            <div className="stack-icon stack-icon--react" aria-hidden="true">R</div>
            <div>
              <h3>React frontend</h3>
              <p>Vite-powered interface in <code>Frontend</code>.</p>
            </div>
            <span className="stack-badge">Port 5173</span>
          </article>
          <article className="stack-card">
            <div className="stack-icon stack-icon--laravel" aria-hidden="true">L</div>
            <div>
              <h3>Laravel backend</h3>
              <p>PHP API and data layer in <code>Backend</code>.</p>
            </div>
            <span className="stack-badge">Port 8000</span>
          </article>
        </div>
      </section>

      <footer className="page-footer">
        <span>Made for thoughtful trading.</span>
        <span>React <i /> Laravel</span>
      </footer>
    </main>
  )
}

export default App
