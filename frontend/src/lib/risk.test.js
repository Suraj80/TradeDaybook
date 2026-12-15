import test from 'node:test'
import assert from 'node:assert/strict'
import { lotRiskStatus, riskTone } from './risk.js'

test('lot warnings compare one trade with its limit and allow equality', () => {
  assert.equal(lotRiskStatus('1', 2), 'Within limits')
  assert.equal(lotRiskStatus('2', 2), 'Within limits')
  assert.equal(lotRiskStatus('3', 2), 'Limit exceeded')
})

test('missing limits and incomplete trade sizes cannot show compliance', () => {
  assert.equal(lotRiskStatus(3, null), 'Limit not set')
  assert.equal(lotRiskStatus(3, undefined), 'Limit not set')
  for (const value of ['', null, undefined, 0, -1, '1.5', 'invalid']) assert.equal(lotRiskStatus(value, 2), 'Not checked')
})

test('incomplete results and reached limits receive warning styling', () => {
  assert.equal(riskTone('Incomplete result'), 'warning')
  assert.equal(riskTone('Limit reached'), 'warning')
  assert.equal(riskTone('Limit exceeded'), 'warning')
  assert.equal(riskTone('Within limits'), 'positive')
  assert.equal(riskTone('Limit not set'), 'neutral')
})
