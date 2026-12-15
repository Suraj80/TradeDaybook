import test from 'node:test'
import assert from 'node:assert/strict'
import { filterPlaybook, normalizePlaybook, playbookBody } from './playbook.js'
import { normalizeTrade, tradeBody } from './journal.js'

test('partial playbook setup restores and submits rules without saved image metadata', () => {
  const record = { name: 'Retest', revision: 2, entry_rules: 'Wait for retest', images: [{ id: 1 }] }
  const form = normalizePlaybook(record)
  assert.equal(form.invalidation, '')
  assert.deepEqual(playbookBody(form), { name: 'Retest', revision: 2, entry_rules: 'Wait for retest', invalidation: null, exit_plan: null })
  form.pendingImages = ['new chart']
  assert.deepEqual(playbookBody(form).images, ['new chart'])
})

test('playbook search finds rules and names without case or whitespace sensitivity', () => {
  const setups = [{ name: 'Breakout', entry_rules: 'Retest resistance' }, { name: 'Pullback', invalidation: 'Below support' }]
  assert.deepEqual(filterPlaybook(setups, ' RETEST '), [setups[0]])
  assert.deepEqual(filterPlaybook(setups, 'pullback'), [setups[1]])
  assert.deepEqual(filterPlaybook(setups, 'unknown'), [])
  assert.deepEqual(filterPlaybook(setups, ''), setups)
})

test('journal submits only playbook identity and supports clearing the optional link', () => {
  const form = normalizeTrade({ playbook_key: 'saved-key', playbook_setup: { name: 'Original rules' } })
  assert.equal(tradeBody(form).playbook_key, 'saved-key')
  assert.equal('playbook_setup' in tradeBody(form), false)
  form.playbook_key = ''
  assert.equal(tradeBody(form).playbook_key, null)
  assert.equal(normalizeTrade(null).playbook_key, '')
})
