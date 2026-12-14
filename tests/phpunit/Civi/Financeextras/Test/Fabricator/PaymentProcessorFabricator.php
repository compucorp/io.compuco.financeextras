<?php

namespace Civi\Financeextras\Test\Fabricator;

use Civi\Api4\FinancialAccount;

class PaymentProcessorFabricator extends AbstractBaseFabricator {

  /**
   * Entity's name.
   *
   * @var string
   */
  protected static $entityName = 'PaymentProcessor';

  /**
   * Array if default parameters to be used to create a payment processor.
   *
   * @var array
   */
  protected static $defaultParams = [];

  /**
   * {@inheritDoc}
   *
   * Accepts a financial account name for financial_account_id, which the
   * v3 PaymentProcessor API no longer resolves on CiviCRM 6.x.
   */
  public static function fabricate(array $params = []) {
    if (isset($params['financial_account_id']) && !is_numeric($params['financial_account_id'])) {
      $params['financial_account_id'] = FinancialAccount::get(FALSE)
        ->addSelect('id')
        ->addWhere('name', '=', $params['financial_account_id'])
        ->execute()
        ->single()['id'];
    }

    return parent::fabricate($params);
  }

}
