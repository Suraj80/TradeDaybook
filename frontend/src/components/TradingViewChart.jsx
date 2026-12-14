import { useEffect, useRef, useState } from 'react'

const symbols = [
  { label: 'DXY · Capital.com', value: 'CAPITALCOM:DXY' },
  { label: 'US 10Y Yield · Pyth', value: 'PYTH:US10Y' },
  { label: 'XAUUSD · OANDA', value: 'OANDA:XAUUSD' },
  { label: 'XAGUSD · OANDA', value: 'OANDA:XAGUSD' },
  {
    label: 'Gold Petal · MCX ↗',
    value: 'MCX:GOLDPETAL1!',
    externalUrl: 'https://in.tradingview.com/symbols/MCX-GOLDPETAL1%21/',
  },
  {
    label: 'Silver 100 · MCX ↗',
    value: 'MCX:SILVER1001!',
    externalUrl: 'https://in.tradingview.com/symbols/MCX-SILVER1001%21/',
  },
]

function TradingViewChart({ theme = 'light' }) {
  const chartContainerRef = useRef(null)
  const [symbol, setSymbol] = useState(symbols[0].value)
  const [selectedQuickSymbol, setSelectedQuickSymbol] = useState(symbols[0].value)

  function handleSymbolChange(event) {
    const selectedItem = symbols.find((item) => item.value === event.target.value)

    if (!selectedItem) {
      return
    }

    if (selectedItem.externalUrl) {
      window.open(selectedItem.externalUrl, '_blank', 'noopener,noreferrer')
      setSelectedQuickSymbol(symbol)
      return
    }

    setSelectedQuickSymbol(selectedItem.value)
    setSymbol(selectedItem.value)
  }

  useEffect(() => {
    const container = chartContainerRef.current

    if (!container) {
      return undefined
    }

    container.replaceChildren()

    const widget = document.createElement('div')
    widget.className = 'tradingview-widget-container__widget'
    widget.style.height = '560px'
    widget.style.width = '100%'

    const script = document.createElement('script')
    script.src = 'https://s3.tradingview.com/external-embedding/embed-widget-advanced-chart.js'
    script.type = 'text/javascript'
    script.async = true
    script.textContent = JSON.stringify({
      allow_symbol_change: true,
      calendar: false,
      details: false,
      hide_side_toolbar: false,
      hide_top_toolbar: false,
      hide_legend: false,
      hide_volume: false,
      hotlist: false,
      interval: 'D',
      locale: 'en',
      save_image: true,
      style: '1',
      symbol,
      theme,
      timezone: 'Asia/Kolkata',
      backgroundColor: theme === 'dark' ? '#18231e' : '#ffffff',
      gridColor: theme === 'dark' ? 'rgba(210, 230, 218, 0.06)' : 'rgba(46, 46, 46, 0.06)',
      watchlist: [],
      withdateranges: true,
      compareSymbols: [],
      studies: [],
      autosize: false,
      width: '100%',
      height: 560,
    })

    container.append(widget, script)

    return () => {
      container.replaceChildren()
    }
  }, [symbol, theme])

  return (
    <section className="chart-workspace" aria-label="TradingView market chart">
      <div className="chart-workspace-toolbar">
        <div><strong>Market chart</strong><span>Prices and tools are supplied by TradingView.</span></div>
        <label className="chart-symbol-picker">
          <span>Quick symbol</span>
          <select value={selectedQuickSymbol} onChange={handleSymbolChange}>
            {symbols.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
          </select>
        </label>
      </div>
      <div className="tradingview-widget-container" ref={chartContainerRef} />
    </section>
  )
}

export default TradingViewChart
