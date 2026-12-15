import { useState } from 'react'

import TradingViewChart from './TradingViewChart'
import ThemeToggle from './ThemeToggle'
import AnalysisWorkspace from './AnalysisWorkspace'
import DayOverview from './DayOverview'
import GoldJournal from './GoldJournal'
import TradingCalendar from './TradingCalendar'
import GoldPlaybook from './GoldPlaybook'
import GoldWeeklyReview from './GoldWeeklyReview'
import PersonalNotes from './PersonalNotes'
import { todayIst } from '../lib/premarket'

const navigationItems = [
  { label: 'Dashboard', icon: '◷', page: 'today' },
  { label: 'Analysis', icon: '◇', page: 'premarket' },
  { label: 'Calendar', icon: '▦', page: 'calendar' },
  { label: 'Journal', icon: '≋', page: 'journal' },
  { label: 'Weekly review', icon: '⌁', page: 'weekly' },
  { label: 'Setup playbook', icon: '◇', page: 'playbook' },
  { label: 'Notes', icon: '✎', page: 'notes' },
]

const recentTrades = [
  { time: '10:42 AM', instrument: 'Gold Petal', setup: 'Breakout retest', result: '+₹1,240', positive: true },
  { time: '11:18 AM', instrument: 'Nifty Options', setup: 'Opening range', result: '−₹460', positive: false },
  { time: '1:06 PM', instrument: 'Gold Petal', setup: 'Trend pullback', result: '+₹2,080', positive: true },
]

const chartPoints = '0,104 42,94 84,110 126,78 168,84 210,55 252,67 294,42 336,51 378,19'

function Dashboard({ user, onLogout, isLoggingOut, logoutError, theme, onToggleTheme }) {
  const [activePage, setActivePage] = useState('today')
  const [premarketDirty, setPremarketDirty] = useState(false)
  const [premarketSaving, setPremarketSaving] = useState(false)
  const [selectedTradingDate, setSelectedTradingDate] = useState(todayIst)
  const [analysisStartTab, setAnalysisStartTab] = useState('premarket')
  const [journalStartKey, setJournalStartKey] = useState(null)

  function navigate(page, section = 'premarket', tradeKey = null) {
    if (page === activePage || premarketSaving) return false
    if (premarketDirty && !window.confirm('Discard unsaved changes and leave this page?')) return false
    setPremarketDirty(false)
    if (page === 'premarket') setAnalysisStartTab(section)
    if (page === 'journal') setJournalStartKey(tradeKey)
    setActivePage(page)
    window.scrollTo({ top: 0 })
    return true
  }

  function logout() {
    if (premarketSaving) return
    if (premarketDirty && !window.confirm('Discard unsaved changes and sign out?')) return
    onLogout()
  }
  const [isProfileMenuOpen, setIsProfileMenuOpen] = useState(false)
  const [isSidebarCollapsed, setIsSidebarCollapsed] = useState(false)
  const [today] = useState(() => new Intl.DateTimeFormat('en-IN', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'Asia/Kolkata',
  }).format(new Date()))

  return (
    <main className={`dashboard-shell ${isSidebarCollapsed ? 'dashboard-shell--sidebar-collapsed' : ''}`}>
      <aside className="sidebar">
        <div className="sidebar-header">
          <a className="brand sidebar-brand" href="/" aria-label="TradeDaybook home">
            <span className="brand-mark">T</span><span>TradeDaybook</span>
          </a>
          <button
            className="sidebar-toggle"
            type="button"
            onClick={() => setIsSidebarCollapsed(!isSidebarCollapsed)}
            aria-label={isSidebarCollapsed ? 'Expand sidebar' : 'Minimise sidebar'}
            aria-expanded={!isSidebarCollapsed}
            title={isSidebarCollapsed ? 'Expand sidebar' : 'Minimise sidebar'}
          >
            <span aria-hidden="true">{isSidebarCollapsed ? '›' : '‹'}</span>
          </button>
        </div>
        <div className="workspace-label">WORKSPACE</div>
        <nav className="side-navigation" aria-label="Main navigation">
          {navigationItems.map((item) => item.page ? (
            <button className={`nav-item ${activePage === item.page || (activePage === 'overview' && item.page === 'calendar') ? 'nav-item--active' : ''}`} key={item.label} type="button" onClick={() => navigate(item.page)} aria-label={item.label} title={item.label} aria-current={activePage === item.page ? 'page' : activePage === 'overview' && item.page === 'calendar' ? 'location' : undefined}>
              <span className="nav-icon" aria-hidden="true">{item.icon}</span>
              <span>{item.label}</span>
            </button>
          ) : (
            <div className="nav-item nav-item--planned" key={item.label} aria-label={item.label} title={item.label} aria-disabled="true">
              <span className="nav-icon" aria-hidden="true">{item.icon}</span>
              <span>{item.label}</span>
              <span className="planned-label">Soon</span>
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
          <div className="breadcrumb">{!['premarket', 'overview', 'journal', 'calendar', 'playbook', 'weekly', 'notes'].includes(activePage) && <><span>Workspace</span><span className="breadcrumb-divider">/</span><strong>{activePage === 'chart' ? 'Chart' : 'Dashboard'}</strong></>}</div>
          <select className="mobile-page-switch" aria-label="Workspace page" value={activePage === 'overview' ? 'calendar' : activePage} disabled={premarketSaving} onChange={(event) => navigate(event.target.value)}><option value="today">Dashboard</option><option value="premarket">Analysis</option><option value="journal">Journal</option><option value="calendar">Calendar</option><option value="chart">Chart</option><option value="playbook">Setup Playbook</option><option value="weekly">Weekly Review</option><option value="notes">Notes</option></select>
          <div className="topbar-actions">
            <button type="button" className="chart-shortcut" aria-label="Open TradingView chart" title="Open chart" aria-current={activePage === 'chart' ? 'page' : undefined} disabled={premarketSaving} onClick={() => navigate('chart')}>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M3 3v18h18M7 14l4-5 4 3 6-7" /></svg><span>Chart</span>
            </button>
            <ThemeToggle theme={theme} onToggle={onToggleTheme} />
            <span className="date-label">{today}</span>
            <div className={`profile-menu ${isProfileMenuOpen ? 'profile-menu--open' : ''}`} onMouseLeave={() => setIsProfileMenuOpen(false)}>
              <button className="user-avatar" type="button" onClick={() => setIsProfileMenuOpen(!isProfileMenuOpen)} aria-label="Open profile menu" aria-haspopup="menu" aria-expanded={isProfileMenuOpen}>
                {user.name.trim().charAt(0).toUpperCase()}
              </button>
              <div className="profile-menu-dropdown" role="menu">
                <span className="profile-menu-name">{user.name}</span>
                <button className="logout-menu-button" type="button" role="menuitem" onClick={logout} disabled={isLoggingOut || premarketSaving}>{isLoggingOut ? 'Signing out…' : 'Log out'}</button>
              </div>
            </div>
          </div>
        </header>

        <div className={`dashboard-content ${activePage === 'chart' ? 'dashboard-content--chart' : ''}`}>
          {logoutError && <div className="dashboard-alert" role="alert">{logoutError}</div>}
          {activePage === 'premarket' ? (
            <AnalysisWorkspace date={selectedTradingDate} onDateChange={setSelectedTradingDate} initialTab={analysisStartTab} onDirtyChange={setPremarketDirty} onSavingChange={setPremarketSaving} />
          ) : activePage === 'overview' ? (
            <>
              <div className="analysis-card-heading"><button type="button" className="premarket-button" onClick={() => navigate('calendar')}>← Back to Calendar</button></div>
              <DayOverview date={selectedTradingDate} onDateChange={setSelectedTradingDate} onOpenAnalysis={(section) => navigate('premarket', section)} />
            </>
          ) : activePage === 'journal' ? (
            <GoldJournal date={selectedTradingDate} initialTradeKey={journalStartKey} onDateChange={setSelectedTradingDate} onDirtyChange={setPremarketDirty} onSavingChange={setPremarketSaving} />
          ) : activePage === 'calendar' ? (
            <TradingCalendar date={selectedTradingDate} onDateChange={setSelectedTradingDate} onOpenDay={(date) => { setSelectedTradingDate(date); navigate('overview') }} />
          ) : activePage === 'playbook' ? (
            <GoldPlaybook onDirtyChange={setPremarketDirty} onSavingChange={setPremarketSaving} />
          ) : activePage === 'weekly' ? (
            <GoldWeeklyReview date={selectedTradingDate} onDateChange={setSelectedTradingDate} onDirtyChange={setPremarketDirty} onSavingChange={setPremarketSaving} onOpenTrade={(date, key) => { if (navigate('journal', 'premarket', key)) setSelectedTradingDate(date) }} onOpenCalendar={(date) => { if (navigate('calendar')) setSelectedTradingDate(date) }} />
          ) : activePage === 'notes' ? (
            <PersonalNotes onDirtyChange={setPremarketDirty} onSavingChange={setPremarketSaving} />
          ) : activePage === 'chart' ? (
            <>
              <div className="page-title-row chart-page-title">
                <div><p className="section-kicker">MARKET CHARTS</p><h1>TradingView chart</h1><p className="page-subtitle">Explore market price action and technical indicators.</p></div>
                <span className="sample-badge"><span /> Market data provided by TradingView</span>
              </div>
              <TradingViewChart theme={theme} />
              <footer className="dashboard-footer"><span>TradeDaybook · Chart workspace</span><a href="https://www.tradingview.com/" target="_blank" rel="noreferrer">Powered by TradingView ↗</a></footer>
            </>
          ) : (
          <>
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
          </>
          )}
        </div>
      </section>
    </main>
  )
}

export default Dashboard



