<?php

use Civi\Api4\LineItem;
use Civi\Api4\CreditNote;
use Civi\Api4\CreditNoteAllocation;
use Civi\Financeextras\Utils\FinancialAccountUtils;
use Civi\Financeextras\Test\Helper\CreditNoteTrait;
use Civi\Financeextras\Utils\OptionValueUtils;

/**
 * CreditNote.ReverseAction API Test Case.
 *
 * @group headless
 */
class Civi_Api4_CreditNoteAllocation_ReverseActionTest extends BaseHeadlessTest {

  use CreditNoteTrait;

  /**
   * Tests that the expected accounting entries are created for allocation reversal.
   */
  public function testExpectedAccountingEntriesAreCreateForAllocatioinReversal() {
    $amountAllocated = 100;
    $amountDeAllocated = $amountAllocated * -1;
    $creditNote = $this->createCreditNote();
    $contribution = $this->createContribution($creditNote['contact_id'], 200);
    $allocation = $this->createAllocation($creditNote['id'], $contribution['id'], $amountAllocated, $creditNote['currency']);

    CreditNoteAllocation::reverse()
      ->setId($allocation['id'])
      ->execute();

    $expectedAccount = FinancialAccountUtils::getFinancialTypeAccount(
        $creditNote['items'][0]['financial_type_id'],
        'Accounts Receivable Account is'
      );

    $entityFinancialTrxn = \Civi\Api4\EntityFinancialTrxn::get(FALSE)
      ->addWhere('entity_id', '=', $contribution['id'])
      ->addWhere('entity_table', '=', 'civicrm_contribution')
      ->addWhere('amount', '=', $amountDeAllocated)
      ->execute()
      ->first();

    $this->assertNotEmpty($entityFinancialTrxn);

    $creditNoteInstrument = OptionValueUtils::getValueForOptionValue('payment_instrument', 'credit_note');
    $financialTrxn = \Civi\Api4\FinancialTrxn::get(FALSE)
      ->addWhere('from_financial_account_id', '=', $expectedAccount)
      ->addWhere('to_financial_account_id', '=', $expectedAccount)
      ->addWhere('total_amount', '=', $amountDeAllocated)
      ->addWhere('id', '=', $entityFinancialTrxn['financial_trxn_id'])
      ->addWhere('status_id', '=', 7)
      ->addWhere('payment_processor_id', 'IS NULL')
      ->addWhere('payment_instrument_id', '=', $creditNoteInstrument)
      ->addWhere('check_number', 'IS NULL')
      ->execute()
      ->first();
    $this->assertNotEmpty($financialTrxn);
  }

  /**
   * Tests that the expected entity financial transactions are created for allocation reversal.
   */
  public function testExpectedEntityFinancialAccountingEntriesAreCreatedForReversal() {
    $amountAllocated = 100;
    $amountDeAllocated = $amountAllocated * -1;
    $creditNote = $this->createCreditNote();
    $contribution = $this->createContribution($creditNote['contact_id'], 200);
    $allocation = $this->createAllocation($creditNote['id'], $contribution['id'], $amountAllocated, $creditNote['currency']);
    $lineItems = LineItem::get()->addWhere('contribution_id', '=', $contribution['id'])->execute();

    CreditNoteAllocation::reverse()
      ->setId($allocation['id'])
      ->execute();

    $entityFinancialTrxn = \Civi\Api4\EntityFinancialTrxn::get(FALSE)
      ->addWhere('entity_id', '=', $contribution['id'])
      ->addWhere('entity_table', '=', 'civicrm_contribution')
      ->addWhere('amount', '=', $amountDeAllocated)
      ->execute()
      ->first();

    $lineItemEntityFinancialTrxn = \Civi\Api4\EntityFinancialTrxn::get(FALSE)
      ->addWhere('entity_table', '=', CRM_Financial_BAO_FinancialItem::getTableName())
      ->addWhere('financial_trxn_id', '=', $entityFinancialTrxn['financial_trxn_id'])
      ->execute();

    $this->assertEquals($lineItems->count(), $lineItemEntityFinancialTrxn->count());
  }

  /**
   * Tests that the deallocated credoit note amount reflects in the contribution due amount.
   */
  public function testContributionAmountPaidReportsAppropraiteValue() {
    $amountAllocated = 100;
    $creditNote = $this->createCreditNote();
    $contribution = $this->createContribution($creditNote['contact_id'], 200);
    $allocation = $this->createAllocation($creditNote['id'], $contribution['id'], $amountAllocated, $creditNote['currency']);

    $contributionPaid = \CRM_Core_BAO_FinancialTrxn::getTotalPayments($contribution['id'], TRUE);
    $this->assertEquals($amountAllocated, $contributionPaid);

    CreditNoteAllocation::reverse()
      ->setId($allocation['id'])
      ->execute();

    $contributionPaid = \CRM_Core_BAO_FinancialTrxn::getTotalPayments($contribution['id'], TRUE);
    $this->assertEquals(0, $contributionPaid);
  }

  /**
   * Tests that the credit note allocation status is set to reversed after deallocation.
   */
  public function testCreditNoteAllocationStatusIsUpdated() {
    $amountAllocated = 100;
    $creditNote = $this->createCreditNote();
    $contribution = $this->createContribution($creditNote['contact_id'], 200);
    $allocation = $this->createAllocation($creditNote['id'], $contribution['id'], $amountAllocated, $creditNote['currency']);

    $contributionPaid = \CRM_Core_BAO_FinancialTrxn::getTotalPayments($contribution['id'], TRUE);
    $this->assertEquals($amountAllocated, $contributionPaid);

    CreditNoteAllocation::reverse()
      ->setId($allocation['id'])
      ->execute();

    $updatedAllocation = CreditNoteAllocation::get()
      ->addWhere('id', '=', $allocation['id'])
      ->execute()
      ->first();

    $this->assertTrue($updatedAllocation['is_reversed']);
  }

  /**
   * Tests that the credit note status is updated to open after reverse
   */
  public function testFullyAllocatedCreditNoteStatusRevertToOpenAfterReverse() {
    $contributionAmount = 300;
    $creditNote = $this->createCreditNote(100);
    $contribution = $this->createContribution($creditNote['contact_id'], $contributionAmount);
    $firstAllocation = $this->createAllocation($creditNote['id'], $contribution['id'], 50, $creditNote['currency']);
    $secondAllocation = $this->createAllocation($creditNote['id'], $contribution['id'], 50, $creditNote['currency']);

    $creditNote = \Civi\Api4\CreditNote::get()
      ->addSelect('status_id:name', 'total_credit')
      ->addWhere('id', '=', $creditNote['id'])
      ->execute()
      ->first();

    $this->assertEquals('fully_allocated', $creditNote['status_id:name']);

    CreditNoteAllocation::reverse()
      ->setId($secondAllocation['id'])
      ->execute();

    $creditNote = \Civi\Api4\CreditNote::get()
      ->addSelect('status_id:name', 'total_credit')
      ->addWhere('id', '=', $creditNote['id'])
      ->execute()
      ->first();

    $this->assertEquals('open', $creditNote['status_id:name']);
  }

  /**
   * Tests that a credit note stops its invoice from extending the membership
   * only as long as it is used on that invoice.
   */
  public function testReversedAllocationDoesNotPreventMembershipExtension() {
    $creditNote = $this->createCreditNote();
    $contribution = $this->createContribution($creditNote['contact_id'], 200);
    $this->assertFalse($this->isMembershipExtensionPrevented($contribution['id']));

    $firstAllocation = $this->createAllocation($creditNote['id'], $contribution['id'], 50, $creditNote['currency']);
    $secondAllocation = $this->createAllocation($creditNote['id'], $contribution['id'], 50, $creditNote['currency']);
    $this->assertTrue($this->isMembershipExtensionPrevented($contribution['id']));

    CreditNoteAllocation::reverse()->setId($firstAllocation['id'])->execute();
    $this->assertTrue($this->isMembershipExtensionPrevented($contribution['id']), 'The other allocation still counts');

    CreditNoteAllocation::reverse()->setId($secondAllocation['id'])->execute();
    $this->assertFalse($this->isMembershipExtensionPrevented($contribution['id']));
  }

  /**
   * Tests that allocating credit to a fully paid contribution, and taking it back,
   * is recorded on every line item, with the tax apart.
   *
   * @dataProvider providePaidContributions
   */
  public function testAllocationToPaidContributionIsRecordedPerLineItem(array $lines, float $amount, array $expected) {
    $creditNote = $this->createCreditNote();
    $contributionId = $this->createPaidContribution($creditNote['contact_id'], $lines);
    $before = $this->getPaidPerItem($contributionId);

    $allocation = $this->createAllocation($creditNote['id'], $contributionId, $amount, $creditNote['currency']);
    $after = $this->getPaidPerItem($contributionId);
    $this->assertEquals($expected, $this->getDifference($before, $after));

    CreditNoteAllocation::reverse()->setId($allocation['id'])->execute();
    $this->assertEquals($before, $this->getPaidPerItem($contributionId));
  }

  /**
   * Tests that taking back a credit that completed a part paid contribution leaves
   * the line items as they were.
   *
   * @dataProvider providePartPaidContributions
   */
  public function testReversalTakesBackWhatWasAllocated(array $lines, float $paid, float $amount) {
    $creditNote = $this->createCreditNote();
    $contributionId = $this->createPaidContribution($creditNote['contact_id'], $lines, $paid);
    $before = $this->getPaidPerItem($contributionId);

    $allocation = $this->createAllocation($creditNote['id'], $contributionId, $amount, $creditNote['currency']);
    $after = $this->getPaidPerItem($contributionId);
    $this->assertEquals($amount, round(array_sum($after) - array_sum($before), 2));

    CreditNoteAllocation::reverse()->setId($allocation['id'])->execute();
    $this->assertEquals($before, $this->getPaidPerItem($contributionId));
  }

  public function providePartPaidContributions(): array {
    return [
      'three lines' => [[[33.33, 0], [33.33, 0], [33.34, 0]], 20, 80],
      'with tax' => [[[100, 20]], 33.33, 86.67],
      'a small last line' => [[[100, 0], [100, 0], [100, 0], [1, 0]], 300.50, 0.50],
      'a discount line' => [[[120, 0], [-20, 0]], 50, 50],
    ];
  }

  public function providePaidContributions(): array {
    return [
      'one line' => [[[200, 0]], 100, [100]],
      'two lines' => [[[150, 0], [50, 0]], 100, [75, 25]],
      'with tax' => [[[100, 20]], 60, [50, 10]],
      'rounding goes to the last line' => [[[33.33, 0], [33.33, 0], [33.34, 0]], 50, [16.67, 16.67, 16.66]],
      'a free line gets nothing' => [[[33.33, 0], [66.67, 0], [0, 0]], 10.01, [3.34, 6.67, 0]],
      'a discount line' => [[[120, 0], [-20, 0]], 50, [60, -10]],
    ];
  }

  /**
   * @param int $contactId
   * @param array $lines
   *   Net amount and tax of each line item.
   * @param float|null $paid
   *   Amount paid, when it is not all of it.
   *
   * @return int
   */
  private function createPaidContribution($contactId, array $lines, ?float $paid = NULL): int {
    if (array_filter(array_column($lines, 1))) {
      $this->addTaxAccount(1);
    }
    $lineItems = [];
    foreach ($lines as [$net, $tax]) {
      $lineItems[] = [
        'line_item' => [
          [
            'qty' => 1,
            'unit_price' => $net,
            'line_total' => $net,
            'tax_amount' => $tax,
            'financial_type_id' => 1,
            'price_field_id' => 1,
            'price_field_value_id' => 1,
          ],
        ],
      ];
    }
    $total = array_sum(array_merge(...$lines));
    $contributionId = (int) civicrm_api3('Order', 'create', [
      'contact_id' => $contactId,
      'total_amount' => $total,
      'financial_type_id' => 1,
      'line_items' => $lineItems,
    ])['id'];
    civicrm_api3('Payment', 'create', [
      'contribution_id' => $contributionId,
      'total_amount' => $paid ?? $total,
      'is_send_contribution_notification' => 0,
    ]);

    return $contributionId;
  }

  private function addTaxAccount(int $financialTypeId): void {
    $account = \Civi\Api4\FinancialAccount::create(FALSE)
      ->addValue('name', 'Test Sales Tax Account')
      ->addValue('financial_account_type_id:name', 'Liability')
      ->addValue('is_tax', TRUE)
      ->addValue('tax_rate', 20)
      ->execute()
      ->first();
    \Civi\Api4\EntityFinancialAccount::create(FALSE)
      ->addValue('entity_table', 'civicrm_financial_type')
      ->addValue('entity_id', $financialTypeId)
      ->addValue('account_relationship:name', 'Sales Tax Account is')
      ->addValue('financial_account_id', $account['id'])
      ->execute();
    unset(\Civi::$statics['CRM_Core_PseudoConstant']['taxRates']);
  }

  /**
   * Paid amount of each financial item, a tax item after the item it belongs to.
   */
  private function getPaidPerItem(int $contributionId): array {
    $paid = [];
    $dao = CRM_Core_DAO::executeQuery("
      SELECT item.id, COALESCE(SUM(IF(trxn.is_payment, link.amount, 0)), 0) AS paid
      FROM civicrm_line_item line
      INNER JOIN civicrm_financial_item item ON item.entity_table = 'civicrm_line_item' AND item.entity_id = line.id
      LEFT JOIN civicrm_entity_financial_trxn link ON link.entity_table = 'civicrm_financial_item' AND link.entity_id = item.id
      LEFT JOIN civicrm_financial_trxn trxn ON trxn.id = link.financial_trxn_id
      WHERE line.contribution_id = %1
      GROUP BY line.id, item.id
      ORDER BY line.id, item.id
    ", [1 => [$contributionId, 'Integer']]);
    while ($dao->fetch()) {
      $paid[] = round((float) $dao->paid, 2);
    }

    return $paid;
  }

  private function getDifference(array $before, array $after): array {
    return array_map(fn($from, $to) => round($to - $from, 2), $before, $after);
  }

  private function isMembershipExtensionPrevented($contributionId) {
    $isPrevented = FALSE;
    financeextras_membershipextras_preventMembershipDateExtension($isPrevented, (int) $contributionId);

    return $isPrevented;
  }

  private function createCreditNote($creditAmount = 400) {
    $creditNote = $this->getCreditNoteData();
    $creditNote['items'][] = $this->getCreditNoteLineData(['quantity' => 1, 'unit_price' => $creditAmount]);

    return CreditNote::save()
      ->addRecord($creditNote)
      ->execute()
      ->first();
  }

  private function createContribution($contactId, $contributionAmount) {
    return \Civi\Api4\Contribution::create()
      ->addValue('contact_id', $contactId)
      ->addValue('total_amount', $contributionAmount)
      ->addValue('contribution_status_id', 2)
      ->addValue('financial_type_id', 1)
      ->execute()
      ->first();
  }

  private function createAllocation($creditNoteId, $contributionId, $amount, $currency) {
    $allocationType = \Civi\Api4\OptionValue::get()
      ->addSelect('value')
      ->addWhere('option_group_id:name', '=', 'financeextras_credit_note_allocation_type')
      ->addWhere('name', '=', 'invoice')
      ->execute()
      ->first()['value'];

    return CreditNoteAllocation::allocate()
      ->setContributionId($contributionId)
      ->setCreditNoteId($creditNoteId)
      ->setReference('localhost')
      ->setTypeId($allocationType)
      ->setAmount($amount)
      ->setCurrency($currency)
      ->execute();
  }

}
