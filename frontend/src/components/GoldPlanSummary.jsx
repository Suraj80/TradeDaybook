import { metalName, metalPriceUnit, selectedMetal } from '../lib/metals'
import PlanImageGallery from './PlanImageGallery'
import './GoldPremarket.css'

function number(value, currency = false) {
  if (value === '' || value === null || value === undefined) return 'Not set'
  return new Intl.NumberFormat('en-IN', currency
    ? { style: 'currency', currency: 'INR', maximumFractionDigits: 2 }
    : { maximumFractionDigits: 4 }).format(Number(value))
}

function GoldPlanSummary({ plan, onEdit }) {
  const date = plan.trading_date
  const directions = [
    ['DXY', plan.dxy_direction],
    ['US 10-year Treasury yield', plan.treasury_direction],
    selectedMetal() === 'silver100' ? ['XAGUSD', plan.xagusd_direction] : ['XAUUSD', plan.xauusd_direction],
  ]

  return <section className="premarket-card saved-plan" aria-label={'Saved ' + metalName() + ' plan'}>
    <div className="saved-plan-header">
      <div><p className="section-kicker">{metalName().toUpperCase()} · {date} · IST</p><h2>Pre-market analysis</h2></div>
      <button className="premarket-button" type="button" onClick={onEdit}>Edit pre-market</button>
    </div>
    <div className="saved-plan-intention">
      <div><span>Decision</span><strong className="saved-plan-decision">{plan.decision || 'Not set'}</strong></div>
      <div><span>{metalName()} bias</span><strong>{plan.bias || 'Not set'}</strong></div>
    </div>
    <dl className="saved-plan-market">{directions.map(([label, value]) => <div key={label}><dt>{label}</dt><dd><span aria-hidden="true">{value === 'Up' ? '↗' : value === 'Down' ? '↘' : value === 'Sideways' ? '↔' : '—'}</span>{value || 'Not set'}</dd></div>)}</dl>
    <div className="saved-plan-details">
      <section><h3>Key levels</h3><dl className="saved-plan-values"><div><dt>Support · {metalPriceUnit()}</dt><dd>{number(plan.support_price)}</dd></div><div><dt>Resistance · {metalPriceUnit()}</dt><dd>{number(plan.resistance_price)}</dd></div></dl></section>
      <section><h3>Risk limits</h3><dl className="saved-plan-values"><div><dt>Maximum daily loss</dt><dd>{number(plan.max_daily_loss, true)}</dd></div><div><dt>Maximum lots per trade</dt><dd>{number(plan.max_lots)}</dd></div></dl></section>
    </div>
    <section className="saved-plan-notes"><h3>Preparation notes</h3><p>{plan.plan_notes || 'No preparation notes added.'}</p></section>
    {plan.images?.length > 0 && <section className="saved-plan-notes"><h3>Plan chart images · {plan.images.length}</h3><PlanImageGallery images={plan.images} /></section>}
    <section className="saved-plan-notes saved-plan-notes--events"><h3>Events / notes · times in IST</h3><p>{plan.events_notes || 'No events or additional notes added.'}</p></section>
  </section>
}

export default GoldPlanSummary
