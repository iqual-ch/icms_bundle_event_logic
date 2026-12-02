<?php

declare(strict_types=1);

namespace Drupal\Tests\icms_bundle_event_logic\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\webform\Entity\Webform;
use PHPUnit\Framework\Attributes\Group;

/**
 * The registration webform install keeps a webform the site already has.
 *
 * The helper runs on module install and again from the webform install
 * subscriber after a config import, so it usually finds the webform there.
 * Replacing it failed the bundle installation ("Fix event bundle
 * installation hook") and would drop what editors changed.
 */
#[Group('icms_bundle_event')]
class RegistrationWebformInstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'field', 'path', 'path_alias', 'filter', 'file', 'webform'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('webform_submission');
    $this->installSchema('user', ['users_data']);
    $this->installSchema('webform', ['webform']);
    $this->installConfig(['system', 'webform']);
    require_once dirname(__DIR__, 3) . '/icms_bundle_event_logic.install';
  }

  /**
   * An existing registration webform is left as it is.
   */
  public function testExistingWebformIsKept(): void {
    Webform::create(['id' => 'icms_event_registration', 'title' => 'Changed by an editor'])->save();
    $snapshot = $this->container->get('config.storage')->read('webform.webform.icms_event_registration');

    $this->assertTrue(icms_bundle_event_logic_install_webform('webform.webform.icms_event_registration', 'icms_bundle_event_logic'));

    $this->assertSame($snapshot, $this->container->get('config.storage')->read('webform.webform.icms_event_registration'));
  }

}
