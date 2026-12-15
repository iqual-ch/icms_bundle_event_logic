<?php

namespace Drupal\icms_bundle_event_logic\Plugin\GraphQL\DataProducer;

use Drupal\Core\Config\ImmutableConfig;
use Drupal\graphql\Plugin\GraphQL\DataProducer\DataProducerPluginBase;

/**
 * Reads one event calendar setting, with a default for unset keys.
 *
 * @DataProducer(
 *   id = "icms_event_calendar_setting",
 *   name = @Translation("Event calendar setting"),
 *   description = @Translation("Reads one key of the event calendar settings."),
 *   produces = @ContextDefinition("any",
 *     label = @Translation("Setting value")
 *   ),
 *   consumes = {
 *     "settings" = @ContextDefinition("any",
 *       label = @Translation("Calendar settings")
 *     ),
 *     "key" = @ContextDefinition("string",
 *       label = @Translation("Config key")
 *     ),
 *     "default" = @ContextDefinition("any",
 *       label = @Translation("Default value")
 *     ),
 *   }
 * )
 */
class EventCalendarSetting extends DataProducerPluginBase {

  /**
   * Resolves the setting.
   */
  public function resolve(ImmutableConfig $settings, string $key, mixed $default): mixed {
    return $settings->get($key) ?? $default;
  }

}
