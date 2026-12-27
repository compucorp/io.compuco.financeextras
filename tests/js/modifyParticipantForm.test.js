'use strict';

const test = require('node:test');
const assert = require('node:assert');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');

const script = fs.readFileSync(path.join(__dirname, '../../js/modifyParticipantForm.js'), 'utf8');

const TICKET_BLOCK = `
  <div class="fe-record_contribution-block">
    <input type="radio" name="fe_ticket_type" value="paid_ticket">
    <input type="radio" name="fe_ticket_type" value="free_ticket" checked>
    <div class="fe-record_contribution-fields"></div>
  </div>`;

const PAID_EVENT_FEES = `
  <table>
    <tr class="crm-event-eventfees-form-block-price_set_amount"><td></td></tr>
    <tr class="crm-event-eventfees-form-block-record_contribution">
      <td><input type="checkbox" id="record_contribution"></td>
    </tr>
  </table>`;

/**
 * Opens the participant form. The fees block is filled in by loadFees().
 */
function openForm({ isNew = true, eventId = '' } = {}) {
  const { window } = new JSDOM(`
    <form id="Participant">
      <table><tr class="crm-participant-form-block-event_id"><td><input name="event_id" value="${eventId}"></td></tr></table>
      <div class="crm-event-form-fee-block"></div>
    </form>
    ${TICKET_BLOCK}`, { runScripts: 'outside-only' });
  const $ = require('jquery')(window);
  window.CRM = {
    $,
    vars: { financeextras: { accounts_receivable_payment_method: 1, is_new_registration: isNew } },
  };
  const ready = new Promise((resolve) => $(resolve));
  window.eval(script);

  const nextTurn = () => new Promise((resolve) => setTimeout(resolve, 0));

  return {
    ready: () => ready.then(nextTurn),
    chooseEvent: (id) => $('[name=event_id]').val(id).trigger('change'),
    chooseTicket: (type) => $(`input[name=fe_ticket_type][value=${type}]`).trigger('click'),
    loadFees: (html) => {
      $('.crm-event-form-fee-block').html(html);
      return nextTurn();
    },
    ticket: () => $('#Participant input[name=fe_ticket_type]:checked').val(),
  };
}

test('Paid Ticket is selected once a paid event is chosen on a form opened without an event', async () => {
  const form = openForm();
  await form.ready();

  form.chooseEvent(1);
  await form.loadFees(PAID_EVENT_FEES);

  assert.strictEqual(form.ticket(), 'paid_ticket');
});

test('A chosen Free Ticket survives a reload of the fees of the same event', async () => {
  const form = openForm();
  await form.ready();
  form.chooseEvent(1);
  await form.loadFees(PAID_EVENT_FEES);

  form.chooseTicket('free_ticket');
  await form.loadFees(PAID_EVENT_FEES);

  assert.strictEqual(form.ticket(), 'free_ticket');
});

test('Another paid event starts with Paid Ticket again', async () => {
  const form = openForm();
  await form.ready();
  form.chooseEvent(1);
  await form.loadFees(PAID_EVENT_FEES);
  form.chooseTicket('free_ticket');

  form.chooseEvent(2);
  await form.loadFees(PAID_EVENT_FEES);

  assert.strictEqual(form.ticket(), 'paid_ticket');
});

test('A free event has no ticket type, and a paid event after it has Paid Ticket', async () => {
  const form = openForm();
  await form.ready();
  form.chooseEvent(1);
  await form.loadFees(PAID_EVENT_FEES);

  form.chooseEvent(2);
  await form.loadFees('');
  assert.strictEqual(form.ticket(), undefined);

  form.chooseEvent(1);
  await form.loadFees(PAID_EVENT_FEES);
  assert.strictEqual(form.ticket(), 'paid_ticket');
});

test('The ticket type of a form that opens with its event is kept', async () => {
  const form = openForm({ eventId: 1 });
  await form.ready();

  await form.loadFees(PAID_EVENT_FEES);

  assert.strictEqual(form.ticket(), 'free_ticket');
});

test('The ticket type of an existing registration is not changed', async () => {
  const form = openForm({ isNew: false, eventId: 1 });
  await form.ready();

  await form.loadFees(PAID_EVENT_FEES);

  assert.strictEqual(form.ticket(), 'free_ticket');
});

test('Fees without a total price leave the ticket type fields where they are', async () => {
  const form = openForm();
  await form.ready();

  form.chooseEvent(1);
  await form.loadFees(PAID_EVENT_FEES.replace(/<tr class="crm-event-eventfees-form-block-price_set_amount">.*<\/tr>/, ''));

  assert.strictEqual(form.ticket(), undefined);
});
