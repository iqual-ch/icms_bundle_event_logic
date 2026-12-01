<?php

declare(strict_types=1);

namespace Drupal\Tests\icms_bundle_event_logic\ExistingSite;

use Drupal\Core\Form\FormState;
use Drupal\icms_bundle_event_logic\Form\EventRegistrationsFilterForm;
use Drupal\paragraphs\Entity\Paragraph;
use PHPUnit\Framework\Attributes\Group;
use weitzman\DrupalTestTraits\ExistingSiteBase;

/**
 * Tests the date filter of the event registrations screen.
 *
 * An event has several dates. The editor picks one date; the form offers
 * exactly the dates of the event, keeps the chosen one selected and sends the
 * choice back as query parameters of the results page.
 */
#[Group('icms_bundle_event')]
class EventRegistrationsFilterFormTest extends ExistingSiteBase {

  /**
   * The event node.
   *
   * @var \Drupal\node\NodeInterface
   */
  protected $event;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    if (!\Drupal::moduleHandler()->moduleExists('icms_bundle_event_logic')) {
      $this->markTestSkipped('The event bundle is not installed on this site.');
    }
    $now = \Drupal::time()->getRequestTime();
    $references = [];
    foreach ([$now + 86400 * 3, $now + 86400 * 9] as $start) {
      $paragraph = Paragraph::create([
        'type' => 'icms_event_occurrence',
        'field_icms_date' => [['value' => $start, 'end_value' => $start + 3600]],
      ]);
      $paragraph->save();
      $this->markEntityForCleanup($paragraph);
      $references[] = ['target_id' => $paragraph->id(), 'target_revision_id' => $paragraph->getRevisionId()];
    }
    $this->event = $this->createNode([
      'type' => 'icms_event',
      'title' => 'Filter form test event',
      'field_icms_webform' => ['target_id' => 'icms_event_registration'],
      'field_icms_event_occurrence' => $references,
    ]);
  }

  /**
   * Builds the form for the event.
   */
  protected function build(?string $current = NULL, string $search = ''): array {
    return \Drupal::formBuilder()->getForm(EventRegistrationsFilterForm::class, $this->event, $current, $search);
  }

  /**
   * The select offers one option per date and keeps the current one selected.
   */
  public function testSelectHasOneOptionPerDate(): void {
    $ids = array_column(\Drupal::service('icms_bundle_event_logic.event_registrations')->occurrences($this->event), 'id');
    $this->assertCount(2, $ids);

    $form = $this->build($ids[1]);

    $this->assertSame('select', $form['occurrence']['#type']);
    $this->assertEquals($ids, array_keys($form['occurrence']['#options']), 'One option per date, soonest first.');
    foreach ($form['occurrence']['#options'] as $label) {
      $this->assertNotEmpty((string) $label);
    }
    $this->assertSame($ids[1], $form['occurrence']['#default_value'], 'The current date stays selected.');
    $this->assertArrayHasKey('reset', $form['actions'], 'A chosen date offers a reset link.');
    $this->assertArrayNotHasKey('reset', $this->build()['actions'], 'Without a choice there is nothing to reset.');
  }

  /**
   * An unknown date is not selected, and a choice offers a reset link.
   */
  public function testUnknownDateIsIgnoredAndChoiceOffersReset(): void {
    $form = $this->build('no-such-date', 'anna');
    $this->assertNull($form['occurrence']['#default_value']);
    $this->assertSame('anna', $form['search']['#default_value']);
    $this->assertArrayHasKey('reset', $form['actions']);
  }

  /**
   * Submitting redirects to the results with the choice as query.
   */
  public function testSubmitRedirectsWithTheChoice(): void {
    $form_object = EventRegistrationsFilterForm::create(\Drupal::getContainer());
    $form = [];

    $state = new FormState();
    $state->setValues(['node' => $this->event->id(), 'occurrence' => 'abc', 'search' => '  anna ']);
    $form_object->submitForm($form, $state);
    $url = $state->getRedirect();
    $this->assertSame('entity.node.webform.results_submissions', $url->getRouteName());
    $this->assertSame(['node' => $this->event->id()], $url->getRouteParameters());
    $this->assertSame(['occurrence' => 'abc', 'search' => 'anna'], $url->getOption('query'));

    $state = new FormState();
    $state->setValues(['node' => $this->event->id(), 'occurrence' => '', 'search' => '']);
    $form_object->submitForm($form, $state);
    $this->assertSame([], $state->getRedirect()->getOption('query'), 'Empty values leave the query clean.');
  }

}
