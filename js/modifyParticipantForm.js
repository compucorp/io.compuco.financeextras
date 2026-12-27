CRM.$(function ($) {

  const isNewRegistration = CRM.vars.financeextras.is_new_registration;
  const form = $('.crm-participant-form-block-event_id').last().closest('form').get(0);
  // Each reload of the event fees block starts from this copy.
  const ticketBlock = $('.fe-record_contribution-block').last().clone();
  // What is selected for the current event. Null after another event is chosen.
  let ticketType = null;

  (function() {
    $('.fe-record_contribution-block').hide();

    if (isNewRegistration) {
      keepTicketType();
    }
    observeEventFeeIsDisplayed();
    $('tr.crm-participant-form-block-note').parent().parent().parent().prepend('<legend>Registration Notes</legend>')
  })();

  /**
   * The event fees block for paid event is fetched via AJAX after the page has loaded.
   *
   * Therefore, we need to ensure that the AJAX fetch is completed
   * before consolidating the payment fields and setting up event listeners.
   *
   * On a new registration, the block is fetched again when another event or
   * discount is chosen, and the consolidated fields are lost with the old block.
   */
  function observeEventFeeIsDisplayed() {
    const observer = new window.MutationObserver(function () {
      if (form && !document.body.contains(form)) {
        observer.disconnect();
        return;
      }
      if ($('.crm-event-eventfees-form-block-record_contribution').length && !$('tr.fe_record_contribution-block_row').length) {
        if (isNewRegistration) {
          // Without this row the block has no place, and each try would start the observer again.
          if (!$('tr.crm-event-eventfees-form-block-price_set_amount').length) {
            return;
          }
          restoreTicketBlock();
        }
        else {
          observer.disconnect();
        }
        const defaultPaymentMethod = CRM.$("#payment_instrument_id") && CRM.$("#payment_instrument_id").val() ? CRM.$("#payment_instrument_id").val() : null;
        placePaymentFieldsTogether();
        toggleContributionBlock();
        togglePaymentBlock(defaultPaymentMethod);
        setTotalAmount();
      }
    });

    observer.observe(document.body, {
      childList: true,
      subtree: true
    });
  }

  /**
   * Remembers the ticket type for as long as the event stays the same.
   */
  function keepTicketType() {
    if ($('[name=event_id]', form).val()) {
      ticketType = $('input:radio[name=fe_ticket_type]:checked').val();
    }
    $(form)
      .on('change', '[name=event_id]', () => { ticketType = null; })
      .on('change', 'input:radio[name=fe_ticket_type]', (event) => { ticketType = event.target.value; });
  }

  /**
   * Puts an unused ticket type block on the form.
   *
   * It only has a place in the event fees block of a paid event, so Paid Ticket
   * is selected unless staff chose otherwise for this event.
   */
  function restoreTicketBlock() {
    $('.fe-record_contribution-block').remove();
    const block = ticketBlock.clone();
    block.find(`input:radio[name=fe_ticket_type][value=${ticketType || 'paid_ticket'}]`).prop('checked', true);
    $(form).append(block);
  }

  function placePaymentFieldsTogether() {
    $('.fe-record_contribution-block').show();
    $('tr.crm-event-eventfees-form-block-price_set_amount').after(
      $('<tr>').addClass('fe_record_contribution-block_row').append($('<td>').attr('colspan', 2).append(
        $('.fe-record_contribution-block')
      ))
    )
    $('tr.crm-event-eventfees-form-block-financeextras_contribution-amount').after(
      $('tr.crm-event-eventfees-form-block-financial_type_id')
    )
    $('tr.crm-event-eventfees-form-block-trxn_id').before(
      $('tr.crm-event-eventfees-form-block-payment_instrument_id')
    )
    $('.crm-event-eventfees-form-block-financial_type_id label').prepend('Contribution ')
    $('#receive_date').parent().parent().parent().hide()
    $('.fe-contribution-date').html($('#receive_date').parent())
    $('.crm-event-eventfees-form-block-financial_type_id .description').hide()
    $('.fe-record_contribution-block #currency-symbol').text(window.symbol)
    $('#total_amount').before($('.fe-record_contribution-block #currency-symbol').clone().append(' '))
    $('#total_amount').after($('#total_amount').clone().attr('id', 'fe_total_amount').attr('name', 'fe_total_amount')).hide()
    $('.crm-event-eventfees-form-block-contribution_status_id').hide();
  }

  function togglePaymentBlock(defaultPaymentMethod) {
    const accountsReceivablePaymentMethod = CRM.vars.financeextras.accounts_receivable_payment_method;

    if ($('input#record_contribution').is(':checked')) {
      $('input:radio[name=fe_ticket_type][value=paid_ticket]').click();
    }else {
      $('#payment_information').hide();
    }

    $('input#record_contribution').on('input', () => {
      if ($('input#record_contribution').is(':checked')) {
        if (defaultPaymentMethod) {
          CRM.$("#payment_instrument_id").val(defaultPaymentMethod).change();
        }
        $('#billing-payment-block').show();
      }else {
        CRM.$("#payment_instrument_id").val(accountsReceivablePaymentMethod).change();
        $('#billing-payment-block').hide();
      }
    })
  }

  function toggleContributionBlock() {
    const toggleBlock = () => {
      const isPaid = $('input:radio[name=fe_ticket_type][value=paid_ticket]').is(':checked')
      $('input#record_contribution').prop("checked", !isPaid).trigger('click')
      $('tr.crm-event-eventfees-form-block-record_contribution').toggle(isPaid)

      $('.fe-record_contribution-fields').toggle(isPaid)
    }

    //if no free ticket is selected, uncheck record payment and hide the record payment field
    toggleBlock();
    $('input:radio[name=fe_ticket_type][value=paid_ticket]:checked').on('change',
      () => $('input#record_contribution').prop("checked", true).trigger('click')
    );

    $('input:radio[name=fe_ticket_type]').on('change', () => {
        toggleBlock()
      }
    );
  }

  function setTotalAmount() {
    $('input[name=fe_total_amount]').val($('#pricevalue').data('raw-total'));
    $('input[name=fe_contribution_amount]').val($('#pricevalue').data('raw-total'));
    $('#pricevalue').on('change', function() {
      $('input[name=fe_total_amount]').val($('#pricevalue').data('raw-total'));
      $('input[name=fe_contribution_amount]').val($('#pricevalue').data('raw-total'));
    });
  }
});
