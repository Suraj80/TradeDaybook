import { useState } from 'react'

const navigationItems = [
  { label: 'Today', icon: '◷', active: true },
  { label: 'Calendar', icon: '▦' },
  { label: 'Journal', icon: '≋' },
  { label: 'Weekly review', icon: '⌁' },
  { label: 'Setup playbook', icon: '◇' },
]

const recentTrades = [
  { time: '10:42 AM', instrument: 'Gold Petal', setup: 'Breakout retest', result: '+₹1,240', positive: true },
  { time: '11:18 AM', instrument: 'Nifty Options', setup: 'Opening range', result: '−₹460', positive: false },
  { time: '1:06 PM', instrument: 'Gold Petal', setup: 'Trend pullback', result: '+₹2,080', positive: true },
]

const chartPoints = '0,104 42,94 84,110 126,78 168,84 210,55 252,67 294,42 336,51 378,19'

function Dashboard({ user, onLogout, isLoggingOut, logoutError }) {
  const [today] = useState(() => new Intl.DateTimeFormat('en-IN', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'Asia/Kolkata',
  }).format(new Date()))

  return (
    <main className="dashboard-shell">
      <aside className="sidebar">
        <a className="brand sidebar-brand" href="/" aria-label="TradeDaybook home">
          <span className="brand-mark">T</span><span>TradeDaybook</span>
        </a>
        <div className="workspace-label">WORKSPACE</div>
        <nav className="side-navigation" aria-label="Main navigation">
          {navigationItems.map((item) => (
            <div className={`nav-item ${item.active ? 'nav-item--active' : 'nav-item--planned'}`} key={item.label} aria-current={item.active ? 'page' : undefined} aria-disabled={!item.active}>
              <span className="nav-icon" aria-hidden="true">{item.icon}</span>
              <span>{item.label}</span>
              {!item.active && <span className="planned-label">Soon</span>}
            </div>
          ))}
        </nav>
        <div className="sidebar-bottom">
          <div className="privacy-note"><span className="privacy-icon">✳</span><div><strong>Your journal, your rules</strong><small>A private space to improve.</small></div></div>
          <div className="profile-row">
            <span className="avatar">{user.name.trim().charAt(0).toUpperCase()}</span>
            <span className="profile-details"><strong>{user.name}</strong><small>Personal account</small></span>
          </div>
        </div>
      </aside>

      <section className="dashboard-main">
        <header className="dashboard-topbar">
          <a className="mobile-brand" href="/" aria-label="TradeDaybook dashboard"><span className="brand-mark">T</span><strong>TradeDaybook</strong></a>
          <div className="breadcrumb"><span>Workspace</span><span className="breadcrumb-divider">/</span><strong>Today</strong></div>
          <div className="topbar-actions"><span className="date-label">{today}</span><button className="logout-button" type="button" onClick={onLogout} disabled={isLoggingOut}>{isLoggingOut ? 'Signing out…' : 'Log out'}</button><span className="user-avatar" aria-hidden="true">{user.name.trim().charAt(0).toUpperCase()}</span></div>
        </header>

        <div className="dashboard-content">
          {logoutError && <div className="dashboard-alert" role="alert">{logoutError}</div>}
          <div className="page-title-row">
            <div><p className="section-kicker">YOUR TRADING JOURNAL</p><h1>Welcome back, {user.name.trim().split(/\s+/)[0]}.</h1><p className="page-subtitle">A clear view of your process, one session at a time.</p></div>
            <span className="sample-badge"><span /> Sample figures · for layout reference</span>
          </div>

          <section className="metrics-grid" aria-label="Sample trading metrics">
            <article className="metric-card"><div className="metric-top"><span>Net P&amp;L</span><span className="metric-icon metric-icon--green">₹</span></div><strong>₹8,420</strong><div className="metric-foot"><span className="trend-up">↗ 12.8%</span><span>this week</span></div><div className="metric-spark spark-green"><i /><i /><i /><i /><i /><i /><i /><i /><i /></div></article>
            <article className="metric-card"><div className="metric-top"><span>Closed trades</span><span className="metric-icon metric-icon--blue">≋</span></div><strong>18</strong><div className="metric-foot"><span className="metric-muted">Across both instruments</span></div><div className="metric-spark spark-blue"><i /><i /><i /><i /><i /><i /><i /><i /><i /></div></article>
            <article className="metric-card"><div className="metric-top"><span>Win rate</span><span className="metric-icon metric-icon--gold">◉</span></div><strong>66.7<span className="metric-unit">%</span></strong><div className="metric-foot"><span className="metric-muted">12 wins · 6 losses</span></div><div className="metric-spark spark-gold"><i /><i /><i /><i /><i /><i /><i /><i /><i /></div></article>
            <article className="metric-card"><div className="metric-top"><span>Plan adherence</span><span className="metric-icon metric-icon--lavender">✓</span></div><strong>82<span className="metric-unit">%</span></strong><div className="metric-foot"><span className="metric-muted">14 of 17 planned trades</span></div><div className="metric-spark spark-lavender"><i /><i /><i /><i /><i /><i /><i /><i /><i /></div></article>
          </section>

          <section className="dashboard-grid">
            <article className="panel performance-panel">
              <div className="panel-heading"><div><p className="panel-kicker">PERFORMANCE</p><h2>Weekly net P&amp;L</h2></div><span className="period-pill">This week <span aria-hidden="true">⌄</span></span></div>
              <div className="chart-summary"><strong>₹8,420</strong><span className="trend-up">↗ 12.8%</span><small>compared to last week</small></div>
              <div className="performance-chart" role="img" aria-label="Sample weekly net profit chart, trending upward from Monday through Friday">
                <div className="chart-y-labels"><span>₹10k</span><span>₹5k</span><span>₹0</span><span>−₹5k</span></div>
                <svg viewBox="0 0 378 126" preserveAspectRatio="none" aria-hidden="true">
                  <defs><linearGradient id="chart-fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stopColor="#3e8265" stopOpacity=".19" /><stop offset="100%" stopColor="#3e8265" stopOpacity="0" /></linearGradient></defs>
                  <path className="chart-area" d={`M ${chartPoints} L 378 126 L 0 126 Z`} />
                  <polyline className="chart-stroke" points={chartPoints} />
                  <circle cx="378" cy="19" r="4.5" />
                </svg>
                <div className="chart-x-labels"><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span></div>
              </div>
            </article>

            <article className="panel instruments-panel">
              <div className="panel-heading"><div><p className="panel-kicker">BY INSTRUMENT</p><h2>Where you traded</h2></div><span className="panel-more" aria-hidden="true">···</span></div>
              <div className="instrument-row"><span className="instrument-dot instrument-dot--gold" /><div className="instrument-info"><strong>Gold Petal</strong><small>11 trades</small></div><div className="instrument-result"><strong>₹6,280</strong><small>Net P&amp;L</small></div></div>
              <div className="instrument-row"><span className="instrument-dot instrument-dot--blue" /><div className="instrument-info"><strong>Nifty Options</strong><small>7 trades</small></div><div className="instrument-result"><strong>₹2,140</strong><small>Net P&amp;L</small></div></div>
              <div className="instrument-total"><span>Combined sample total</span><strong>₹8,420</strong></div>
              <p className="instrument-footnote">Sample figures only. Results are not connected to trade data.</p>
            </article>

            <article className="panel trades-panel">
              <div className="panel-heading"><div><p className="panel-kicker">LATEST ACTIVITY</p><h2>Recent trades</h2></div><span className="table-note">Sample entries</span></div>
              <div className="trade-table-wrap">
                <table className="trade-table">
                  <thead><tr><th>Instrument</th><th>Setup</th><th>Time</th><th className="align-right">Net P&amp;L</th></tr></thead>
                  <tbody>{recentTrades.map((trade) => <tr key={`${trade.instrument}-${trade.time}`}><td><span className={`table-instrument ${trade.instrument === 'Gold Petal' ? 'table-instrument--gold' : 'table-instrument--blue'}`} />{trade.instrument}</td><td className="trade-setup">{trade.setup}</td><td className="trade-time">{trade.time}</td><td className={`align-right trade-result ${trade.positive ? 'trade-result--positive' : 'trade-result--negative'}`}>{trade.result}</td></tr>)}</tbody>
                </table>
              </div>
            </article>
          </section>

          <footer className="dashboard-footer"><span>TradeDaybook · A journal for thoughtful trading</span><span>Showing sample dashboard data</span></footer>
        </div>
      </section>
    </main>
  )
}

export default Dashboard



