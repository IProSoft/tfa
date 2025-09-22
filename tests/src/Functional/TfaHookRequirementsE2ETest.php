<?php

declare(strict_types=1);

namespace Drupal\Tests\tfa\Functional;

use Drupal\Tests\BrowserTestBase;

/**
 * Tests TFA execution of hook_requirements().
 */
final class TfaHookRequirementsE2ETest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';


  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'tfa',
    'encrypt',
    'key',
  ];

  /**
   * Test tfa_requirements() basic operations.
   *
   * @group tfa
   */
  public function testHookRequirementsRuntime():void {
    $result = \Drupal::service('system.manager')->listRequirements();
    // Ensure user set subscriber processing occurs.
    $this->assertArrayHasKey('tfa_user_set', $result);
  }

}
