<?php

namespace Civi\Financeextras\Utils;

class ContributionUtils {

  /**
   * Shares a payment out between the line items of a contribution.
   *
   * Each line item gets the part of the payment that its total, with tax, is of
   * the contribution. The last one takes what the rounding leaves. CiviCRM
   * splits each share between the net amount and the tax.
   *
   * @param float $amount
   *   Amount being paid.
   * @param int $contributionId
   *   The contribution being paid for.
   *
   * @return array
   *   Amounts keyed by line item ID, as 'line_item_allocation' of
   *   CRM_Financial_BAO_Payment::create() expects them. Empty when CiviCRM has to
   *   share the payment out itself.
   */
  public static function allocatePaymentToLineItem($amount, $contributionId) {
    $lineTotals = [];
    foreach (\CRM_Price_BAO_LineItem::getLineItemsByContributionID($contributionId) as $id => $lineItem) {
      $lineTotal = round((float) $lineItem['line_total'] + (float) $lineItem['tax_amount'], 2);
      if ($lineTotal != 0) {
        $lineTotals[$id] = $lineTotal;
      }
    }
    if (array_sum($lineTotals) <= 0) {
      return [];
    }

    $ratio = (float) $amount / array_sum($lineTotals);
    $shares = array_map(fn($lineTotal) => round($lineTotal * $ratio, 2), $lineTotals);
    $lastId = array_key_last($shares);
    $shares[$lastId] = 0.0;
    $shares[$lastId] = round((float) $amount - array_sum($shares), 2);

    return $shares;
  }

}
