<?php

declare(strict_types=1);

namespace Drupal\Tests\icms_bundle_event_logic\Unit;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\icms_bundle_event_logic\Plugin\search_api\processor\EventOccurrenceParentFields;
use Drupal\paragraphs\ParagraphInterface;
use Drupal\search_api\Datasource\DatasourceInterface;
use Drupal\search_api\Item\FieldInterface;
use Drupal\search_api\Item\ItemInterface;
use Drupal\search_api\Processor\ProcessorProperty;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the processor that copies parent event fields onto occurrences.
 *
 * The events_listing index holds one item per occurrence paragraph, but the
 * listing filters by the parent event's status and topics. Without the
 * processor every unpublished event stays visible and the topic facet is empty.
 */
#[Group('icms_bundle_event')]
class EventOccurrenceParentFieldsTest extends UnitTestCase {

  /**
   * The processor under test.
   */
  protected EventOccurrenceParentFields $processor;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    // Load the class by path so the test also runs where the bundle is not
    // installed (the unit job has no bundle).
    require_once dirname(__DIR__, 3) . '/src/Plugin/search_api/processor/EventOccurrenceParentFields.php';
    $this->processor = new EventOccurrenceParentFields([], 'event_occurrence_parent_fields', []);
    $this->processor->setStringTranslation($this->getStringTranslationStub());
  }

  /**
   * The parent status and topics are declared for the paragraph datasource.
   */
  public function testPropertiesAreDeclaredForParagraphs(): void {
    $datasource = $this->createMock(DatasourceInterface::class);
    $datasource->method('getEntityTypeId')->willReturn('paragraph');

    foreach ([$datasource, NULL] as $source) {
      $properties = $this->processor->getPropertyDefinitions($source);
      $this->assertSame(['parent_status', 'field_icms_topics'], array_keys($properties));
      $this->assertContainsOnlyInstancesOf(ProcessorProperty::class, $properties);
      $this->assertSame('boolean', $properties['parent_status']->getDataType());
      $this->assertSame('integer', $properties['field_icms_topics']->getDataType());
      $this->assertTrue($properties['field_icms_topics']->isList());
    }
  }

  /**
   * Other datasources get no properties.
   */
  public function testNoPropertiesForOtherDatasources(): void {
    $datasource = $this->createMock(DatasourceInterface::class);
    $datasource->method('getEntityTypeId')->willReturn('node');
    $this->assertSame([], $this->processor->getPropertyDefinitions($datasource));
  }

  /**
   * Status and topic ids of the parent event are added to the item.
   */
  public function testValuesAreCopiedFromTheParent(): void {
    $status = $this->createMock(FieldInterface::class);
    $status->expects($this->once())->method('addValue')->with(1);
    $topics = $this->createMock(FieldInterface::class);
    $added = [];
    $topics->method('addValue')->willReturnCallback(function ($value) use (&$added): void {
      $added[] = $value;
    });

    $parent = $this->parent(1, [$this->term(7), $this->term(9)]);
    $item = $this->item($this->occurrence('icms_event_occurrence', $parent), ['parent_status' => $status, 'topics' => $topics]);

    $this->processor->addFieldValues($item);
    $this->assertSame([7, 9], $added, 'Every topic of the parent is added once.');
  }

  /**
   * Every occurrence of an event gets the values of the same parent.
   *
   * The index holds one item per delta; each is processed on its own.
   */
  public function testEveryOccurrenceGetsTheParentValues(): void {
    $parent = $this->parent(0, [$this->term(3)]);
    foreach ([0, 1, 2] as $delta) {
      $status = $this->createMock(FieldInterface::class);
      $status->expects($this->once())->method('addValue')->with(0);
      $topics = $this->createMock(FieldInterface::class);
      $topics->expects($this->once())->method('addValue')->with(3);
      $this->processor->addFieldValues($this->item($this->occurrence('icms_event_occurrence', $parent), ['parent_status' => $status, 'topics' => $topics]));
    }
  }

  /**
   * An event without a topics field only gets the status.
   */
  public function testParentWithoutTopicsFieldOnlyGetsStatus(): void {
    $status = $this->createMock(FieldInterface::class);
    $status->expects($this->once())->method('addValue')->with(1);
    $topics = $this->createMock(FieldInterface::class);
    $topics->expects($this->never())->method('addValue');

    $parent = $this->parent(1, [], FALSE);
    $this->processor->addFieldValues($this->item($this->occurrence('icms_event_occurrence', $parent), ['parent_status' => $status, 'topics' => $topics]));
  }

  /**
   * Items that are no occurrence, or have no node parent, are left alone.
   */
  public function testOtherItemsAreIgnored(): void {
    $never = $this->createMock(FieldInterface::class);
    $never->expects($this->never())->method('addValue');
    $fields = ['parent_status' => $never, 'topics' => $never];

    // Another paragraph type.
    $this->processor->addFieldValues($this->item($this->occurrence('icms_layout_text', $this->parent(1, [])), $fields));
    // An occurrence without parent.
    $this->processor->addFieldValues($this->item($this->occurrence('icms_event_occurrence', NULL), $fields));
    // An occurrence nested in another paragraph.
    $nested = $this->createMock(ContentEntityInterface::class);
    $nested->method('getEntityTypeId')->willReturn('paragraph');
    $this->processor->addFieldValues($this->item($this->occurrence('icms_event_occurrence', $nested), $fields));
    // Not a paragraph at all.
    $this->processor->addFieldValues($this->item($this->createMock(ContentEntityInterface::class), $fields));
  }

  /**
   * Builds an occurrence paragraph mock.
   */
  protected function occurrence(string $bundle, ?ContentEntityInterface $parent): ParagraphInterface {
    $paragraph = $this->createMock(ParagraphInterface::class);
    $paragraph->method('bundle')->willReturn($bundle);
    $paragraph->method('getParentEntity')->willReturn($parent);
    return $paragraph;
  }

  /**
   * Builds a node mock with a status and topics.
   *
   * @param int $status
   *   The published status.
   * @param object[] $topics
   *   The referenced topic terms.
   * @param bool $hasTopicsField
   *   Whether the node has a topics field.
   */
  protected function parent(int $status, array $topics, bool $hasTopicsField = TRUE): ContentEntityInterface {
    $statusField = (object) ['value' => $status];
    $topicsField = new class($topics) {

      public function __construct(private array $topics) {}

      public function referencedEntities(): array {
        return $this->topics;
      }

    };
    $node = $this->createMock(ContentEntityInterface::class);
    $node->method('getEntityTypeId')->willReturn('node');
    $node->method('hasField')->willReturn($hasTopicsField);
    $node->method('get')->willReturnCallback(static fn (string $name) => $name === 'status' ? $statusField : $topicsField);
    return $node;
  }

  /**
   * Builds a term with an id.
   */
  protected function term(int $id): object {
    return new class($id) {

      public function __construct(private int $id) {}

      public function id(): int {
        return $this->id;
      }

    };
  }

  /**
   * Builds a Search API item of an entity with the given fields.
   *
   * @param object $entity
   *   The original object's value.
   * @param array $fields
   *   The item's fields.
   */
  protected function item(object $entity, array $fields): ItemInterface {
    $original = $this->createMock(\Drupal\Core\TypedData\ComplexDataInterface::class);
    $original->method('getValue')->willReturn($entity);
    $item = $this->createMock(ItemInterface::class);
    $item->method('getOriginalObject')->willReturn($original);
    $item->method('getFields')->willReturn($fields);
    return $item;
  }

}
