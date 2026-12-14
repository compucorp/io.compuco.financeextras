<?php

namespace Civi\Financeextras\Service;

use BaseHeadlessTest;
use Civi\Api4\Address;
use Civi\Api4\Company;
use Civi\Api4\Contact;
use Civi\Api4\CreditNote;
use Civi\Api4\MessageTemplate;
use Civi\Financeextras\Test\Helper\CreditNoteTrait;
use Civi\Financeextras\WorkflowMessage\CreditNoteInvoice;
use CRM_Financeextras_BAO_CreditNote as CreditNoteBAO;

/**
 * @group headless
 */
class CreditNoteInvoiceServiceTest extends BaseHeadlessTest {

  use CreditNoteTrait;

  /**
   * Asserts invoice will render expected credit note tokens & tplParams.
   */
  public function testCreditNoteInvoiceDataRendersAsExpected() {
    $creditNote = $this->getCreditNoteData();
    $creditNote['items'][] = $lineItem1 = $this->getCreditNoteLineData();
    $creditNote['items'][] = $lineItem2 = $this->getCreditNoteLineData();

    $creditNote['total_credit'] = CreditNoteBAO::computeTotalAmount($creditNote['items'])['totalAfterTax'];

    $creditNote = (object) (CreditNote::save(FALSE)
      ->addRecord($creditNote)
      ->execute()
      ->first());

    $this->createAddressForContact($creditNote->contact_id);

    $contact = (object) (Contact::get(FALSE)
      ->addWhere('id', '=', $creditNote->contact_id)
      ->execute()
      ->first());

    $ownerOrg = (object) (Contact::get(FALSE)
      ->addWhere('id', '=', $creditNote->owner_organization)
      ->execute()
      ->first());

    $invoiceService = new CreditNoteInvoiceService(new CreditNoteInvoice());
    $invoice = $invoiceService->render($creditNote->id);

    $subtotal = \CRM_Utils_Money::format($creditNote->subtotal, $creditNote->currency);
    $totalCredit = \CRM_Utils_Money::format($creditNote->total_credit, $creditNote->currency);
    $this->assertArrayHasKey("html", $invoice);
    $this->assertMatchesRegularExpression('/' . $contact->display_name . '/', $invoice['html']);
    $this->assertMatchesRegularExpression('/' . $ownerOrg->organization_name . '/', $invoice['html']);
    $this->assertMatchesRegularExpression('/Supplementary Address 1/', $invoice['html']);
    $this->assertMatchesRegularExpression('/Supplementary Address 2/', $invoice['html']);
    $this->assertMatchesRegularExpression('/' . str_replace(' ', '', $subtotal) . '/', $invoice['html']);
    $this->assertMatchesRegularExpression('/' . str_replace(' ', '', $totalCredit) . '/', $invoice['html']);
    $this->assertMatchesRegularExpression('/' . $lineItem1['description'] . '/', $invoice['html']);
    $this->assertMatchesRegularExpression('/' . $lineItem2['description'] . '/', $invoice['html']);
    $this->assertMatchesRegularExpression('/' . $lineItem1['quantity'] . '/', $invoice['html']);
    $this->assertMatchesRegularExpression('/' . $lineItem2['quantity'] . '/', $invoice['html']);
  }

  public function testRenderUsesTheOwnerCompanyCreditNoteTemplate(): void {
    $companyTemplateId = MessageTemplate::create(FALSE)
      ->addValue('msg_title', 'Company credit note')
      ->addValue('msg_subject', 'Credit note')
      ->addValue('msg_html', '<p>Company credit note template</p>')
      ->addValue('msg_text', 'Company credit note template')
      ->execute()
      ->single()['id'];
    $creditNoteId = $this->createCreditNoteWithOwnerCompanyTemplate($companyTemplateId);

    $invoice = (new CreditNoteInvoiceService(new CreditNoteInvoice()))->render($creditNoteId);

    $this->assertStringContainsString('Company credit note template', $invoice['html']);
  }

  public function testRenderUsesTheDefaultCreditNoteTemplateWhenTheOwnerCompanyHasNone(): void {
    $invoiceService = new CreditNoteInvoiceService(new CreditNoteInvoice());
    $creditNoteId = $this->createCreditNoteWithOwnerCompanyTemplate($this->getDefaultCreditNoteTemplateId());
    $invoiceWithDefaultTemplate = $invoiceService->render($creditNoteId);
    $this->setOwnerCompanyCreditNoteTemplate($creditNoteId, NULL);

    $invoice = $invoiceService->render($creditNoteId);

    $this->assertSame($invoiceWithDefaultTemplate['html'], $invoice['html']);
  }

  private function createCreditNoteWithOwnerCompanyTemplate(int $templateId): int {
    $creditNote = $this->getCreditNoteData();
    $creditNote['items'][] = $this->getCreditNoteLineData();
    $creditNote['total_credit'] = CreditNoteBAO::computeTotalAmount($creditNote['items'])['totalAfterTax'];
    $creditNoteId = CreditNote::save(FALSE)
      ->addRecord($creditNote)
      ->execute()
      ->first()['id'];
    $this->setOwnerCompanyCreditNoteTemplate($creditNoteId, $templateId);

    return $creditNoteId;
  }

  private function setOwnerCompanyCreditNoteTemplate(int $creditNoteId, ?int $templateId): void {
    $ownerOrganisationId = CreditNote::get(FALSE)
      ->addSelect('owner_organization')
      ->addWhere('id', '=', $creditNoteId)
      ->execute()
      ->single()['owner_organization'];
    Company::update(FALSE)
      ->addWhere('contact_id', '=', $ownerOrganisationId)
      ->addValue('creditnote_template_id', $templateId)
      ->execute();
  }

  private function getDefaultCreditNoteTemplateId(): int {
    return MessageTemplate::get(FALSE)
      ->addSelect('id')
      ->addWhere('workflow_name', '=', CreditNoteInvoice::WORKFLOW)
      ->addWhere('is_default', '=', TRUE)
      ->addWhere('is_reserved', '=', FALSE)
      ->execute()
      ->single()['id'];
  }

  private function createAddressForContact($contactId) {
    Address::save(FALSE)
      ->addRecord([
        "contact_id" => $contactId,
        "location_type_id" => 5,
        "is_primary" => TRUE,
        "is_billing" => TRUE,
        "street_address" => "Coldharbour Ln",
        "street_number" => "42",
        "supplemental_address_1" => "Supplementary Address 1",
        "supplemental_address_2" => "Supplementary Address 2",
        "supplemental_address_3" => "Supplementary Address 3",
        "city" => "Hayes",
        "postal_code" => "UB3 3EA",
        "country_id" => 1226,
        "manual_geo_code" => FALSE,
        "timezone" => NULL,
        "name" => NULL,
        "master_id" => NULL,
      ])
      ->execute()
      ->first();
  }

}
