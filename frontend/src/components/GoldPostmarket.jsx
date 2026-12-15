import { metalName } from '../lib/metals'
import useAnalysisSection from '../lib/useAnalysisSection'
import { money, normalizeReview, reviewBody } from '../lib/analysis'
import { AnalysisFeedback, AnalysisField, AnalysisImages, AnalysisStatus } from './AnalysisFields'
import { PlanTotals, SetupReadOnly } from './GoldTradingPlan'
import PlanImageGallery from './PlanImageGallery'
import { JournalTotals, JournalTradeCards } from './GoldJournal'
import { effectiveActivity, effectiveResult } from '../lib/journal'
import GoldRiskChecks from './GoldRiskChecks'

function GoldPostmarket({ date, onDirtyChange, onSavingChange }) {
  const state = useAnalysisSection({ endpoint: '/api/gold-postmarket/' + date, normalize: normalizeReview, encode: reviewBody, onDirtyChange, onSavingChange })
  const hasJournal = state.record?.pnl_source === 'journal'
  function change(key, value) {
    state.update({ ...state.data, [key]: value })
  }
  const definitions = [
    ...(!hasJournal ? [
      ['activity', 'Activity', { options: ['Traded', 'No trade'] }],
      ...(state.data.activity === 'No trade' ? [['no_trade_reason', 'Why did you not trade?', { type: 'textarea' }]] : []),
      ['net_pnl', 'Actual daily net P&L (₹) · enter manually', { type: 'number', step: '0.01', min: -9999999999.99, max: 9999999999.99, placeholder: 'Negative for a loss, zero for breakeven' }],
    ] : []),
    ['adherence', 'Plan adherence', { options: ['Followed', 'Partially followed', 'Broke plan', 'No plan'] }],
    ['review_notes', 'Review notes', { type: 'textarea', rows: 4, placeholder: 'What happened? What went well? What mistakes did you make?' }],
    ['next_improvement', 'One improvement for tomorrow', { type: 'textarea' }],
    ['rating', 'Self-rating (1–10)', { type: 'number', min: 1, max: 10, step: 1 }],
  ]

  return <section aria-label={metalName() + ' post-market review'}>
    <div className="analysis-section-intro"><h2>Post-market</h2><p>Review the day, record your actual result, and choose one improvement.</p></div>
    <AnalysisFeedback state={state} />
    {!state.loading && state.loaded && <>
      <GoldRiskChecks risk={state.record.risk} editing={state.editing} />
      {hasJournal && <><JournalTotals summary={state.record.journal} /><p className="analysis-help">Actual totals come from your Journal trades. Edit a trade in Journal to update them. Older manual daily results remain stored separately.</p><details className="premarket-card analysis-reference"><summary>Actual trades · {state.record.trades.length}</summary><JournalTradeCards trades={state.record.trades} maxLots={state.record.risk?.max_lots} /></details></>}
      <details className="premarket-card analysis-reference"><summary>Saved trading plan for this date</summary>{state.reference ? <><PlanTotals summary={state.reference.summary} />{state.reference.setups.map((setup, index) => <SetupReadOnly key={setup.key} setup={setup} index={index} showImages={false} />)}</> : <p className="analysis-help">No trading plan saved for this date. You can still review the day.</p>}</details>
      {!state.editing ? <section className="premarket-card">
        <div className="analysis-card-heading"><h3>Saved daily review</h3><button type="button" className="premarket-button" onClick={state.edit}>Edit review</button></div>
        <dl className="analysis-review-values">{[['Activity', effectiveActivity(state.record) || 'Not set'], ['Actual net P&L', money(effectiveResult(state.record))], ['Plan adherence', state.record.adherence || 'Not set'], ['Self-rating', state.record.rating ? state.record.rating + '/10' : 'Not rated']].map(([label, value]) => <div key={label}><dt>{label}</dt><dd>{value}</dd></div>)}</dl>
        {effectiveActivity(state.record) === 'No trade' && <div className="analysis-note"><h4>No-trade reason</h4><p>{state.record.no_trade_reason || 'Not provided'}</p></div>}
        <div className="analysis-note"><h4>Review notes</h4><p>{state.record.review_notes || 'No review notes added.'}</p></div>
        <div className="analysis-note"><h4>One improvement for tomorrow</h4><p>{state.record.next_improvement || 'Not provided'}</p></div>
        {state.record.images?.length > 0 && <PlanImageGallery images={state.record.images} />}
      </section> : <form onSubmit={state.save}><fieldset className="premarket-form" disabled={state.saving}>
        <section className="premarket-card"><div className="analysis-form-grid">{definitions.map(([key, label, props]) => <div key={key} className={props.type === 'textarea' ? 'analysis-field-wide' : ''}><AnalysisField name={key} label={label} value={state.data[key]} onChange={(value) => change(key, value)} error={state.errors[key]?.[0]} {...props} /></div>)}</div></section>
        <section className="premarket-card"><h3>Review chart images</h3><AnalysisImages images={state.data.images} pending={state.data.pendingImages} onChange={(files) => change('pendingImages', files)} /></section>
        <AnalysisStatus state={state} label="Save post-market review" />
      </fieldset></form>}
    </>}
  </section>
}

export default GoldPostmarket
