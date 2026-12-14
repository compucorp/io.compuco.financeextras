<?php

namespace Civi\Financeextras\Setup\Configure;

use BaseHeadlessTest;
use Civi\Api4\Company;
use Civi\Api4\MessageTemplate;
use CRM_Core_BAO_Domain;

/**
 * @group headless
 */
class SetDefaultCompanyTest extends BaseHeadlessTest {

  public function testDefaultCompanyGetsTheDefaultInvoiceAndCreditNoteTemplates(): void {
    $domainContactId = CRM_Core_BAO_Domain::getDomain()->contact_id;
    Company::delete(FALSE)
      ->addWhere('contact_id', '=', $domainContactId)
      ->execute();

    (new SetDefaultCompany())->apply();

    $company = Company::get(FALSE)
      ->addWhere('contact_id', '=', $domainContactId)
      ->execute()
      ->single();
    $this->assertSame($this->getEditableTemplateId('contribution_invoice_receipt'), $company['invoice_template_id']);
    $this->assertSame($this->getEditableTemplateId('fe_credit_note_invoice'), $company['creditnote_template_id']);
  }

  private function getEditableTemplateId(string $workflowName): int {
    return MessageTemplate::get(FALSE)
      ->addSelect('id')
      ->addWhere('workflow_name', '=', $workflowName)
      ->addWhere('is_default', '=', TRUE)
      ->addWhere('is_reserved', '=', FALSE)
      ->execute()
      ->single()['id'];
  }

}
