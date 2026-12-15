import { money, price } from '../lib/analysis'
import { lotRiskStatus, riskTone } from '../lib/risk'
import './GoldRiskChecks.css'

export function TradeLotRisk({ lots, limit }) {
  const status = lotRiskStatus(lots, limit)
  if (status === 'Limit not set' || status === 'Not checked') return null
  return <p className={'trade-lot-risk trade-lot-risk--' + riskTone(status)} role="status">{status === 'Limit exceeded' ? `Lot limit exceeded: ${lots} lots entered; saved maximum is ${limit} per trade. You can still save this trade.` : `${lots} lots · within the saved ${limit}-lot limit per trade.`}</p>
}

export default function GoldRiskChecks({ risk, editing = false }) {
  if (!risk) return null
  const excessCount = risk.exceeded_trade_keys.length
  return <section className="gold-risk-checks" aria-label="Daily risk checks">
    <header><h3>Daily risk checks</h3><p>Compared with this date’s current saved Pre-market limits.{editing ? ' Daily results below reflect saved entries; draft changes appear after saving.' : ''}</p></header>
    <div className="risk-check-grid">
      <article className={'risk-check risk-check--' + riskTone(risk.loss_status)}><div className="risk-check-heading"><h4>Daily loss limit</h4><span>{risk.loss_status}</span></div><dl><div><dt>{risk.pnl_source === 'manual' ? 'Manual daily net P&L' : 'Known realized net P&L'}</dt><dd>{money(risk.net_pnl)}</dd></div><div><dt>Maximum daily loss</dt><dd>{money(risk.loss_limit)}</dd></div></dl>
        {risk.loss_limit === null && <p>Set your maximum daily loss in Pre-market to enable this check.</p>}
        {risk.incomplete && <p className="risk-incomplete">{risk.pending_count ? `${risk.pending_count} closed trades are missing net P&L.` : 'The daily net P&L has not been recorded.'} The final daily loss check is incomplete; any limit warning uses known results only.</p>}
        {risk.open_count > 0 && <p>{risk.open_count} open trades are excluded from realized P&amp;L.</p>}
        {risk.pnl_source === 'none' && !risk.incomplete && <p>No realized results recorded yet.</p>}
      </article>
      <article className={'risk-check risk-check--' + riskTone(risk.lot_status)}><div className="risk-check-heading"><h4>Lots per trade</h4><span>{risk.lot_status}</span></div><dl><div><dt>Largest recorded trade</dt><dd>{price(risk.largest_trade_lots)}</dd></div><div><dt>Maximum lots per trade</dt><dd>{price(risk.max_lots)}</dd></div></dl>
        <p>{risk.max_lots === null ? 'Set maximum lots per trade in Pre-market to enable this check.' : excessCount > 0 ? `${excessCount} recorded trades exceed the saved lot limit.` : risk.trade_count === 0 ? 'No recorded trades to check for lot size.' : `All ${risk.trade_count} recorded trades are within the saved lot limit.`}</p>
      </article>
    </div>
    <p className="risk-check-footnote">Warnings help you review your rules. Trades can still be saved when a limit is reached or exceeded.</p>
  </section>
}
