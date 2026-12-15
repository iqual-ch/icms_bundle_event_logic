<?php

namespace Drupal\icms_bundle_event_logic\Plugin\GraphQL\DataProducer;

use Drupal\graphql\Plugin\GraphQL\DataProducer\DataProducerPluginBase;
use Drupal\smart_date\Plugin\Field\FieldType\SmartDateItem;

/**
 * Returns the end of a Smart Date item as a timestamp.
 *
 * @DataProducer(
 *   id = "icms_smartdate_end_timestamp",
 *   name = @Translation("Smart Date end timestamp"),
 *   description = @Translation("The end of a Smart Date item as a timestamp."),
 *   produces = @ContextDefinition("integer",
 *     label = @Translation("End timestamp")
 *   ),
 *   consumes = {
 *     "item" = @ContextDefinition("any",
 *       label = @Translation("Smart Date item")
 *     ),
 *   }
 * )
 */
class SmartdateEndTimestamp extends DataProducerPluginBase {

  /**
   * Resolves the end timestamp.
   */
  public function resolve(SmartDateItem $item): ?int {
    return $item->end_value !== NULL ? (int) $item->end_value : NULL;
  }

}
