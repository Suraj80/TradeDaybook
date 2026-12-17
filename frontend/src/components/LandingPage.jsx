import { useLayoutEffect, useRef } from 'react'
import ThemeToggle from './ThemeToggle'
import DashboardPreview from './DashboardPreview'
import './LandingPage.css'

const features = [
  { number: '01', title: 'Start with context', body: 'Capture DXY, US 10Y, XAUUSD or XAGUSD, your bias, key levels, and risk limits before the session begins.', tag: 'PRE-MARKET' },
  { number: '02', title: 'Make the plan tangible', body: 'Write more than one setup, map entry and invalidation, and keep expected profit beside your plan.', tag: 'TRADING PLAN' },
  { number: '03', title: 'Record what happened', body: 'Log Gold Petal and Silver100 trades, link planned setups, and keep chart images with the decision they explain.', tag: 'JOURNAL' },
  { number: '04', title: 'Turn days into lessons', body: 'Compare plans with execution, review the week, and use an optional AI coach to surface evidence-linked patterns.', tag: 'REVIEW' },
]

function Arrow({ diagonal = false }) {
  return <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d={diagonal ? 'M5 19 19 5M7 5h12v12' : 'M4 12h16m-6-6 6 6-6 6'} /></svg>
}

export default function LandingPage({ theme, onToggleTheme, onNavigate }) {
  const pageRef = useRef(null)

  useLayoutEffect(() => {
    const page = pageRef.current
    if (!page || !('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return

    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return
        entry.target.classList.add('is-revealed')
        observer.unobserve(entry.target)
      })
    }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' })

    page.classList.add('landing-motion-ready')
    page.querySelectorAll('[data-reveal]').forEach((element) => observer.observe(element))

    return () => observer.disconnect()
  }, [])

  function open(event, path) {
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return
    event.preventDefault()
    onNavigate(path)
  }

  return <div className="landing-page" ref={pageRef}>
    <header className="landing-header">
      <div className="landing-container landing-header-inner">
        <a className="brand landing-brand" href="/" aria-label="TradeDaybook home"><span className="brand-mark">T</span><span>TradeDaybook</span></a>
        <nav className="landing-nav" aria-label="Landing page"><a href="#features">Features</a><a href="#how-it-works">How it works</a><a href="#ai-review">AI review</a></nav>
        <div className="landing-header-actions"><ThemeToggle theme={theme} onToggle={onToggleTheme} /><a className="landing-signin" href="/login" onClick={(event) => open(event, '/login')}>Sign in</a><a className="landing-header-cta" href="/register" onClick={(event) => open(event, '/register')}>Get started <Arrow diagonal /></a></div>
      </div>
    </header>

    <main>
      <section className="landing-hero" aria-labelledby="landing-title">
        <div className="landing-container landing-hero-inner">
          <div className="landing-hero-copy">
            <h1 id="landing-title">Plan your trades.<br /><em>Review your decisions.</em></h1>
            <p>Prepare for the market, log your trades, and capture what you learned in one trading journal.</p>
            <div className="landing-hero-actions"><a href="/register" className="landing-primary-cta" onClick={(event) => open(event, '/register')}>Start your journal <Arrow /></a><a href="#how-it-works" className="landing-secondary-cta">See how it works <Arrow diagonal /></a></div>
          </div>

          <DashboardPreview />
        </div>
      </section>

      <div className="landing-market-strip"><div className="landing-container" data-reveal><span>ONE WORKSPACE FOR PRECIOUS METALS</span><strong>Gold Petal</strong><span className="landing-strip-divider" /><strong>Silver100</strong><span className="landing-strip-divider" /><strong>DXY + US 10Y context</strong></div></div>

      <section id="features" className="landing-features landing-container" aria-labelledby="landing-features-title">
        <div className="landing-section-heading" data-reveal><div><p className="landing-section-kicker">A MORE COMPLETE PICTURE</p><h2 id="landing-features-title">The details matter.<br /><span>So does the lesson.</span></h2></div><p>Keep the entire day connected, so a winning trade and a good decision are never mistaken for the same thing.</p></div>
        <div className="landing-feature-grid">{features.map((feature) => <article key={feature.number} className="landing-feature-card" data-reveal><span className="landing-feature-number">{feature.number}</span><span className="landing-feature-symbol" aria-hidden="true">{feature.number === '01' ? '◌' : feature.number === '02' ? '◇' : feature.number === '03' ? '↗' : '✳'}</span><span className="landing-feature-tag">{feature.tag}</span><h3>{feature.title}</h3><p>{feature.body}</p></article>)}</div>
      </section>

      <section id="how-it-works" className="landing-workflow" aria-labelledby="landing-workflow-title"><div className="landing-container landing-workflow-inner"><div className="landing-workflow-heading" data-reveal><p className="landing-section-kicker">THE DAILY LOOP</p><h2 id="landing-workflow-title">A better process, one day at a time.</h2><p>TradeDaybook gives each stage its own place, while keeping the full context one click away.</p></div><div className="landing-workflow-steps"><div data-reveal><span>01 / PREPARE</span><strong>Know your plan.</strong><p>Read the market, define your setups, and set your limits.</p></div><div data-reveal><span>02 / EXECUTE</span><strong>Log the reality.</strong><p>Capture trades and charts while the decisions are fresh.</p></div><div data-reveal><span>03 / REFLECT</span><strong>Find the next step.</strong><p>Review adherence, recurring mistakes, and the week ahead.</p></div></div></div></section>

      <section id="ai-review" className="landing-ai landing-container" aria-labelledby="landing-ai-title"><div className="landing-ai-copy" data-reveal><p className="landing-section-kicker">OPTIONAL AI REVIEW COACH</p><h2 id="landing-ai-title">A second look at the week, grounded in your own records.</h2><p>Generate a concise weekly reflection from your saved plans, trades, and notes. Findings link back to the trade or day that supports them, while your own review stays yours.</p><a href="/register" onClick={(event) => open(event, '/register')}>Start your journal <Arrow /></a></div><div className="landing-ai-card" data-reveal aria-label="AI Review Coach preview"><div className="landing-ai-card-head"><span className="landing-ai-spark" aria-hidden="true">✳</span><strong>AI Review Coach</strong><small>WEEKLY INSIGHT</small></div><div className="landing-ai-card-body"><div><span>01</span><p>What went well</p><small>Supported by saved records</small></div><div><span>02</span><p>Patterns to address</p><small>Linked to the relevant trade</small></div><div><span>03</span><p>One action for next week</p><small>For you to review and choose</small></div></div><div className="landing-ai-card-foot"><span className="landing-ai-card-dot" /> Your decisions stay in your hands</div></div></section>

      <section className="landing-final"><div className="landing-container landing-final-inner"><div data-reveal><p className="landing-section-kicker">MAKE THE NEXT DAY COUNT</p><h2>Start with a plan.<br />Stay for the progress.</h2><p>Give your trading decisions a place to become useful experience.</p></div><a href="/register" className="landing-primary-cta" data-reveal onClick={(event) => open(event, '/register')}>Create your workspace <Arrow /></a></div></section>
    </main>

    <footer className="landing-footer"><div className="landing-container landing-footer-inner"><a className="brand" href="/" aria-label="TradeDaybook home"><span className="brand-mark">T</span><span>TradeDaybook</span></a><span>Plan thoughtfully. Review honestly.</span><a href="/login" onClick={(event) => open(event, '/login')}>Sign in <Arrow diagonal /></a></div></footer>
  </div>
}
