<?php

namespace Drupal\icms_bundle_event_logic\Plugin\GraphQL\DataProducer;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\graphql\GraphQL\Execution\FieldContext;
use Drupal\graphql\Plugin\GraphQL\DataProducer\DataProducerPluginBase;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Loads the event calendar settings config.
 *
 * @DataProducer(
 *   id = "icms_event_calendar_settings",
 *   name = @Translation("Event calendar settings"),
 *   description = @Translation("Loads the icms_bundle_event_logic.calendar_settings config."),
 *   produces = @ContextDefinition("any",
 *     label = @Translation("Calendar settings")
 *   )
 * )
 */
class EventCalendarSettings extends DataProducerPluginBase implements ContainerFactoryPluginInterface {

  /**
   * Constructs the data producer.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected ConfigFactoryInterface $configFactory,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('config.factory'),
    );
  }

  /**
   * Resolves the calendar settings.
   */
  public function resolve(FieldContext $context): ImmutableConfig {
    $config = $this->configFactory->get('icms_bundle_event_logic.calendar_settings');
    $context->addCacheableDependency($config);
    return $config;
  }

}
