import { metalName, metalPriceUnit } from '../lib/metals'
import useAnalysisSection from '../lib/useAnalysisSection'
import { money, newSetup, normalizePlan, planBody, price, setupSummary } from '../lib/analysis'
import { AnalysisFeedback, AnalysisField, AnalysisImages, AnalysisStatus } from './AnalysisFields'
import PlanImageGallery from './PlanImageGallery'

export function PlanTotals({ summary }) {
  return <><div className="analysis-totals"><div><span>Expected trades</span><strong>{summary.expected_trades}</strong><small>One trade per nonempty setup</small></div><div><span>Total expected profit</span><strong>{money(summary.expected_profit)}</strong><small>{summary.profit_incomplete ? 'Incomplete · some setups have no expected profit entered' : 'Sum of manually entered expected profits'}</small></div></div><p className="analysis-help">This total assumes every planned setup is taken and reaches its target, before charges. Alternative setups may not both happen.</p></>
}

export function SetupReadOnly({ setup, index, showImages = true }) {
  return <section className="premarket-card analysis-setup-summary"><div className="analysis-card-heading"><h3>Setup {index + 1}{setup.side ? ' · ' + setup.side : ''}</h3><span>Expected profit <strong>{money(setup.expected_profit)}</strong></span></div>
    <div className="analysis-note"><h4>Entry trigger</h4><p>{setup.trigger || 'Not set'}</p></div>
    <dl className="analysis-setup-values">{[['Entry · ' + metalPriceUnit(), price(setup.entry_price)], ['Stop-loss · ' + metalPriceUnit(), price(setup.stop_price)], ['Target · ' + metalPriceUnit(), price(setup.target_price)], ['Planned lots', price(setup.lots)]].map(([label, value]) => <div key={label}><dt>{label}</dt><dd>{value}</dd></div>)}</dl>
    <div className="analysis-note"><h4>Notes</h4><p>{setup.notes || 'No additional notes.'}</p></div>
    {showImages && setup.images?.length > 0 && <PlanImageGallery images={setup.images} />}
  </section>
}

function PremarketReference({ reference }) {
  return <section className="premarket-card analysis-reference"><h3>Pre-market reference</h3>{reference ? <dl className="analysis-reference-values">{[['Bias', reference.bias || 'Not set'], ['Support · ' + metalPriceUnit(), price(reference.support_price)], ['Resistance · ' + metalPriceUnit(), price(reference.resistance_price)], ['Daily loss limit', money(reference.max_daily_loss)], ['Max lots per trade', price(reference.max_lots)]].map(([label, value]) => <div key={label}><dt>{label}</dt><dd>{value}</dd></div>)}</dl> : <p className="analysis-help">No pre-market preparation saved for this date yet. You can still record setups.</p>}</section>
}

function GoldTradingPlan({ date, onDirtyChange, onSavingChange }) {
  const state = useAnalysisSection({ endpoint: '/api/gold-trading-plan/' + date, normalize: normalizePlan, encode: planBody, onDirtyChange, onSavingChange })
  const summary = state.editing ? setupSummary(state.data.setups) : state.record?.summary
  function change(index, key, value) {
    state.update({ setups: state.data.setups.map((setup, position) => position === index ? { ...setup, [key]: value } : setup) })
  }
  function remove(index) {
    const setup = state.data.setups[index]
    const isSaved = state.record?.setups?.some((item) => item.key === setup.key)
    if (isSaved && !window.confirm('Remove this saved setup and its attached images when you save the trading plan?')) return
    state.update({ setups: state.data.setups.filter((_, position) => position !== index) })
  }
  const definitions = [
    ['side', 'Direction', { options: ['Buy', 'Sell'] }],
    ['trigger', 'Entry trigger', { type: 'textarea', placeholder: 'What must happen before you enter?' }],
    ['entry_price', 'Planned entry (' + metalPriceUnit() + ')', { type: 'number', min: 0, max: 99999999, step: '0.0001' }],
    ['stop_price', 'Stop-loss (' + metalPriceUnit() + ')', { type: 'number', min: 0, max: 99999999, step: '0.0001' }],
    ['target_price', 'Target (' + metalPriceUnit() + ')', { type: 'number', min: 0, max: 99999999, step: '0.0001' }],
    ['lots', 'Planned lots', { type: 'number', min: 1, max: 100000, step: 1 }],
    ['expected_profit', 'Expected profit (₹) · enter manually', { type: 'number', min: 0, max: 9999999999.99, step: '0.01' }],
    ['notes', 'Notes / conditions to avoid', { type: 'textarea' }],
  ]

  return <section aria-label={metalName() + ' trading plan'}>
    <div className="analysis-section-intro"><h2>Trading Plan</h2><p>Prepare your possible trades and enter the expected profit for each setup.</p></div>
    <AnalysisFeedback state={state} />
    {!state.loading && state.loaded && <>
      <PremarketReference reference={state.reference} />
      <PlanTotals summary={summary} />
      {!state.editing ? <><div className="analysis-card-heading"><h3>Saved setups · {state.record.setups.length}</h3><button className="premarket-button" type="button" onClick={state.edit}>Edit trading plan</button></div>{state.record.setups.length ? state.record.setups.map((setup, index) => <SetupReadOnly key={setup.key} setup={setup} index={index} />) : <p className="analysis-help">No setups planned for this date.</p>}</>
        : <form onSubmit={state.save}><fieldset className="premarket-form" disabled={state.saving}>
          {state.data.setups.map((setup, index) => <section className="premarket-card" key={setup.key}>
            <div className="analysis-card-heading"><h3>Setup {index + 1}</h3><button className="premarket-button" type="button" onClick={() => remove(index)}>Remove setup</button></div>
            <div className="analysis-form-grid">{definitions.map(([key, label, props]) => <div key={key} className={props.type === 'textarea' ? 'analysis-field-wide' : ''}><AnalysisField name={'setups.' + index + '.' + key} label={label} value={setup[key]} onChange={(value) => change(index, key, value)} error={state.errors['setups.' + index + '.' + key]?.[0]} {...props} /></div>)}</div>
            <AnalysisImages images={setup.images} pending={setup.pendingImages} onChange={(files) => change(index, 'pendingImages', files)} />
          </section>)}
          <button className="premarket-button analysis-add-setup" type="button" disabled={state.data.setups.length >= 50} onClick={() => state.update({ setups: [...state.data.setups, newSetup()] })}>+ Add another setup</button>
          <AnalysisStatus state={state} label="Save trading plan" />
        </fieldset></form>}
    </>}
  </section>
}

export default GoldTradingPlan
