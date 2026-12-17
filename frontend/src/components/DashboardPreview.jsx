import './DashboardPreview.css'

const navigation = [
  ['◷', 'Dashboard'],
  ['◇', 'Analysis'],
  ['▦', 'Calendar'],
  ['≋', 'Journal'],
  ['≡', 'Trade History'],
  ['⌁', 'Weekly review'],
  ['◇', 'Setup playbook'],
]

const metrics = [
  ['Net P&L', '₹12,450', '8 known closed results', 'positive'],
  ['Closed trades', '8', '9 total · 1 open'],
  ['Win rate', '62.5%', '5 wins · 3 losses'],
  ['Plan adherence', '75%', '6 of 8 rated trades'],
]

const chartBars = [18, 28, -14, 22, 35, -10, 27, 38, -9, 31]

export default function DashboardPreview() {
  return <div className="landing-laptop" role="img" aria-label="TradeDaybook dashboard preview with clearly marked demo data: navigation, trading metrics, daily net P and L chart, and Gold Petal instrument summary">
    <div className="landing-laptop-lid">
      <div className="landing-laptop-screen">
        <aside className="landing-demo-sidebar">
          <div className="landing-demo-brand"><span>T</span><strong>TradeDaybook</strong></div>
          <div className="landing-demo-workspace">PRECIOUS METALS</div>
          <div className="landing-demo-navigation">{navigation.map(([icon, label]) => <div className={label === 'Dashboard' ? 'is-active' : ''} key={label}><span>{icon}</span><strong>{label}</strong></div>)}</div>
          <div className="landing-demo-profile"><span>A</span><div><strong>Alex</strong><small>Personal account</small></div></div>
        </aside>
        <div className="landing-demo-main">
          <div className="landing-demo-topbar"><span>Precious Metals <b>/</b> <strong>Dashboard</strong></span><div><span>Metal</span><strong>Gold Petal⌄</strong><i>A</i></div></div>
          <div className="landing-demo-content">
            <div className="landing-demo-heading"><div><span>YOUR TRADING JOURNAL</span><h2>Welcome back, Alex.</h2><small>December 2026 · IST</small></div><span className="landing-demo-badge">DEMO DATA</span></div>
            <div className="landing-demo-metrics">{metrics.map(([label, value, note, tone]) => <div key={label}><span>{label}</span><strong className={tone === 'positive' ? 'is-positive' : ''}>{value}</strong><small>{note}</small></div>)}</div>
            <div className="landing-demo-panels">
              <div className="landing-demo-panel landing-demo-performance"><span>PERFORMANCE</span><h3>Daily net P&amp;L</h3><strong>₹12,450</strong><div className="landing-demo-chart"><svg viewBox="0 0 300 70" aria-hidden="true"><path d="M0 15H300M0 50H300" className="landing-demo-chart-grid" /><path d="M0 51H300" className="landing-demo-chart-zero" />{chartBars.map((value, index) => <rect key={index} x={11 + index * 29} y={value < 0 ? 51 : 51 - value} width="13" height={Math.abs(value)} rx="2" className={value < 0 ? 'is-negative' : ''} />)}</svg></div><div className="landing-demo-chart-labels"><span>01 Dec</span><span>10 Dec</span><span>20 Dec</span></div></div>
              <div className="landing-demo-panel landing-demo-instrument"><span>BY INSTRUMENT</span><h3>Where you traded</h3><div className="landing-demo-instrument-row"><i /><div><strong>Gold Petal</strong><small>9 trades · 8 closed</small></div><b>₹12,450</b></div><div className="landing-demo-coverage"><span>Daily reviews saved <strong>7</strong></span><span>No-trade days <strong>2</strong></span></div></div>
            </div>
            <div className="landing-demo-recent"><span>LATEST ACTIVITY</span><strong>Recent trades</strong><div>Buy · Gold Petal <span>Reclaim of support</span><b>Closed</b><strong>₹2,150</strong></div></div>
          </div>
        </div>
      </div>
    </div>
    <div className="landing-laptop-base"><span /></div>
  </div>
}
