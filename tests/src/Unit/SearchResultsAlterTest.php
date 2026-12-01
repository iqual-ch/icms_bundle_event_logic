<?php

declare(strict_types=1);

namespace Drupal\Tests\icms_bundle_event_logic\Unit;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\TypedData\ComplexDataInterface;
use Drupal\search_api\Item\ItemInterface;
use Drupal\search_api\Query\ResultSetInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use Psr\Log\LoggerInterface;

/**
 * Tests the results alter hook that keeps expanded event items apart.
 *
 * A date-expanded item id ends in the delta of the date (`entity:node/5:de:2`).
 * GraphQL de-duplicates entities by identity, so the second date of an event
 * would vanish from the result list unless the item carries its delta.
 */
#[Group('icms_bundle_event')]
class SearchResultsAlterTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $module = dirname(__DIR__, 3) . '/icms_bundle_event_logic.module';
    require_once $module;
    if (!function_exists('icms_bundle_event_logic_search_api_results_alter')) {
      $this->markTestSkipped('The event bundle hook is not loadable on this site.');
    }
  }

  /**
   * Runs the hook on the items.
   *
   * @param \Drupal\search_api\Item\ItemInterface[] $items
   *   The result items.
   */
  protected function alter(array $items): void {
    $results = $this->createMock(ResultSetInterface::class);
    $results->method('getResultItems')->willReturn($items);
    icms_bundle_event_logic_search_api_results_alter($results);
  }

  /**
   * Builds an entity that accepts temporary properties.
   */
  protected function entity(): object {
    return new #[\AllowDynamicProperties] class() {

      public function set(): void {}

    };
  }

  /**
   * Builds an item with an id and an entity.
   */
  protected function item(string $id, object $entity): ItemInterface {
    $original = $this->createMock(ComplexDataInterface::class);
    $original->method('getValue')->willReturn($entity);
    $item = $this->createMock(ItemInterface::class);
    $item->method('getId')->willReturn($id);
    $item->method('getOriginalObject')->willReturn($original);
    return $item;
  }

  /**
   * A date-expanded item id gets its delta and instance id.
   */
  public function testExpandedItemGetsItsDelta(): void {
    $entity = $this->entity();
    $item = $this->item('entity:node/5:de:2', $entity);
    $extra = [];
    $item->method('setExtraData')->willReturnCallback(function (string $key, $value) use (&$extra): void {
      $extra[$key] = $value;
    });

    $this->alter([$item]);

    $this->assertSame(2, $extra['_event_date_delta']);
    $this->assertSame('entity:node/5:de:2', $extra['_event_date_instance_id']);
    $this->assertSame(2, $entity->_event_date_delta, 'The entity carries the delta as well.');
    $this->assertSame('entity:node/5:de:2', $entity->_search_api_item_id);
  }

  /**
   * Item ids without a numeric suffix are left untouched.
   */
  public function testPlainItemsAreLeftAlone(): void {
    foreach (['entity:node/5:de', 'entity:paragraph/12:en', 'plain'] as $id) {
      $entity = $this->entity();
      $item = $this->item($id, $entity);
      $item->expects($this->never())->method('setExtraData');
      $this->alter([$item]);
      $this->assertObjectNotHasProperty('_event_date_delta', $entity, $id);
    }
  }

  /**
   * An item whose entity cannot be loaded is logged, not thrown.
   */
  public function testFailingItemIsLoggedAndSkipped(): void {
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->once())->method('error')->with($this->stringContains('Error in search_api_results_alter'));
    $factory = $this->createMock(\Drupal\Core\Logger\LoggerChannelFactoryInterface::class);
    $factory->method('get')->with('icms_bundle_event_logic')->willReturn($logger);
    $container = new ContainerBuilder();
    $container->set('logger.factory', $factory);
    \Drupal::setContainer($container);

    $broken = $this->createMock(ItemInterface::class);
    $broken->method('getId')->willReturn('entity:node/6:de:1');
    $broken->method('getOriginalObject')->willThrowException(new \RuntimeException('gone'));
    $entity = $this->entity();
    $good = $this->item('entity:node/5:de:0', $entity);

    $this->alter([$broken, $good]);

    $this->assertSame(0, $entity->_event_date_delta, 'The items after a failing one are still processed.');
  }

}
