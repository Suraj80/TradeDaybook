import { useState } from 'react'

import TradingViewChart from './TradingViewChart'
import ThemeToggle from './ThemeToggle'
import AnalysisWorkspace from './AnalysisWorkspace'
import DayOverview from './DayOverview'
import GoldJournal from './GoldJournal'
import TradeHistory from './TradeHistory'
import TradingCalendar from './TradingCalendar'
import GoldPlaybook from './GoldPlaybook'
import GoldWeeklyReview from './GoldWeeklyReview'
import PersonalNotes from './PersonalNotes'
import DashboardHome from './DashboardHome'
import { todayIst } from '../lib/premarket'
import { saveSelectedMetal, selectedMetal } from '../lib/metals'

const navigationItems = [
  { label: 'Dashboard', icon: '◷', page: 'today' },
  { label: 'Analysis', icon: '◇', page: 'premarket' },
  { label: 'Calendar', icon: '▦', page: 'calendar' },
  { label: 'Journal', icon: '≋', page: 'journal' },
  { label: 'Trade History', icon: '≡', page: 'history' },
  { label: 'Weekly review', icon: '⌁', page: 'weekly' },
  { label: 'Setup playbook', icon: '◇', page: 'playbook' },
]

function Dashboard({ user, onLogout, isLoggingOut, logoutError, theme, onToggleTheme }) {
  const [activePage, setActivePage] = useState('today')
  const [metal, setMetal] = useState(selectedMetal)
  const [premarketDirty, setPremarketDirty] = useState(false)
  const [premarketSaving, setPremarketSaving] = useState(false)
  const [selectedTradingDate, setSelectedTradingDate] = useState(todayIst)
  const [analysisStartTab, setAnalysisStartTab] = useState('premarket')
  const [journalStartKey, setJournalStartKey] = useState(null)

  function navigate(page, section = 'premarket', tradeKey = null) {
    if (page === activePage || premarketSaving) return false
    if (premarketDirty && !window.confirm('Discard unsaved changes and leave this page?')) return false
    setPremarketDirty(false)
    if (page === 'history' && activePage !== 'history') setMetal('all')
    if (metal === 'all' && !['today', 'calendar', 'weekly', 'history'].includes(page) && !tradeKey) setMetal(selectedMetal())
    if (page === 'premarket') setAnalysisStartTab(section)
    if (page === 'journal') setJournalStartKey(tradeKey)
    setActivePage(page)
    window.scrollTo({ top: 0 })
    return true
  }

  function changeMetal(value) {
    if (value === metal || premarketSaving) return
    if (premarketDirty && !window.confirm('Discard unsaved changes and switch metal?')) return
    setPremarketDirty(false)
    if (value !== 'all') saveSelectedMetal(value)
    setMetal(value)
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
        <div className="workspace-label">PRECIOUS METALS</div>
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
          <div className="breadcrumb">{!['premarket', 'overview', 'journal', 'history', 'calendar', 'playbook', 'weekly', 'notes'].includes(activePage) && <><span>Precious Metals</span><span className="breadcrumb-divider">/</span><strong>{activePage === 'chart' ? 'Chart' : 'Dashboard'}</strong></>}</div>
          <select className="mobile-page-switch" aria-label="Workspace page" value={activePage === 'overview' ? 'calendar' : activePage} disabled={premarketSaving} onChange={(event) => navigate(event.target.value)}><option value="today">Dashboard</option><option value="premarket">Analysis</option><option value="journal">Journal</option><option value="history">Trade History</option><option value="calendar">Calendar</option><option value="chart">Chart</option><option value="playbook">Setup Playbook</option><option value="weekly">Weekly Review</option><option value="notes">Notes</option></select>
          <div className="topbar-actions"><label className="metal-switch"><span>Metal</span><select aria-label="Metal instrument" value={metal} disabled={premarketSaving} onChange={(event) => changeMetal(event.target.value)}><option value="gold_petal">Gold Petal</option><option value="silver100">Silver100</option>{['today', 'calendar', 'weekly', 'history'].includes(activePage) && <option value="all">All metals</option>}</select></label>
            <button type="button" className="chart-shortcut" aria-label="Open Notes" title="Open Notes" aria-current={activePage === 'notes' ? 'page' : undefined} disabled={premarketSaving} onClick={() => navigate('notes')}>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M5 3h10l4 4v14H5zM15 3v5h4M8 12h8M8 16h8" /></svg><span>Notes</span>
            </button>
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

        <div key={metal} className={`dashboard-content ${activePage === 'chart' ? 'dashboard-content--chart' : ''}`}>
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
          ) : activePage === 'history' ? (
            <TradeHistory metal={metal} onOpenTrade={(date, key, instrument) => { saveSelectedMetal(instrument); setMetal(instrument); if (navigate('journal', 'premarket', key)) setSelectedTradingDate(date) }} />
          ) : activePage === 'calendar' ? (
            <TradingCalendar metal={metal} date={selectedTradingDate} onDateChange={setSelectedTradingDate} onOpenDay={(date) => { setSelectedTradingDate(date); navigate('overview') }} />
          ) : activePage === 'playbook' ? (
            <GoldPlaybook onDirtyChange={setPremarketDirty} onSavingChange={setPremarketSaving} />
          ) : activePage === 'weekly' ? (
            <GoldWeeklyReview metal={metal} date={selectedTradingDate} onDateChange={setSelectedTradingDate} onDirtyChange={setPremarketDirty} onSavingChange={setPremarketSaving} onOpenTrade={(date, key, instrument) => { if (instrument && instrument !== metal) changeMetal(instrument); if (navigate('journal', 'premarket', key)) setSelectedTradingDate(date) }} onOpenCalendar={(date) => { if (navigate('calendar')) setSelectedTradingDate(date) }} />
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
            <DashboardHome metal={metal} user={user} onOpenTrade={(date, key, instrument) => { if (instrument && instrument !== metal) changeMetal(instrument); if (navigate('journal', 'premarket', key)) setSelectedTradingDate(date) }} onOpenJournal={(date) => { if (navigate('journal')) setSelectedTradingDate(date) }} onOpenWeekly={(date) => { if (navigate('weekly')) setSelectedTradingDate(date) }} />
          )}
        </div>
      </section>
    </main>
  )
}

export default Dashboard



