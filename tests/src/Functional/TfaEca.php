<?php

namespace Drupal\Tests\tfa\Functional;

use Drupal\tfa\Plugin\Tfa\TfaHotp;
use Drupal\user\Entity\User;
use ParagonIE\ConstantTime\Encoding;

/**
 * Class TfaEca contain tests for ECA plugins provided by this module.
 *
 * @group tfa
 *
 * @ingroup tfa
 */
class TfaEca extends TfaTestBase {

  /**
   * Non-admin user account. Standard tfa user.
   *
   * @var \Drupal\user\Entity\User
   */
  public User $userAccount;

  /**
   * Validation plugin ID.
   *
   * @var string
   */
  public string $validationPluginId = 'tfa_hotp';

  /**
   * Instance of the validation plugin for the $validationPluginId.
   *
   * @var \Drupal\tfa\Plugin\Tfa\TfaHotp
   */
  public TfaHotp $validationPlugin;

  /**
   * The secret.
   *
   * @var string
   */
  public string $seed;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'tfa',
    'encrypt',
    'encrypt_test',
    'key',
    'eca',
    'eca_misc',
    'tfa_test_eca',
  ];

  /**
   * {@inheritdoc}
   */
  public function setUp(): void {
    parent::setUp();
    $this->canEnableValidationPlugin($this->validationPluginId);
    $this->userAccount = $this->drupalCreateUser([
      'setup own tfa',
      'disable own tfa',
    ]);
    $this->setupPlugin = \Drupal::service('plugin.manager.tfa')->createInstance($this->validationPluginId, ['uid' => $this->userAccount->id()]);
    $this->validationPlugin = \Drupal::service('plugin.manager.tfa')->createInstance($this->validationPluginId, ['uid' => $this->userAccount->id()]);
  }

  /**
   * Setup the user's Validation plugin.
   *
   * @todo Duplicated from TfaHotpValidationPluginTest, turn into trait or move to base?
   */
  public function setupUserHotp(): void {
    $edit = [
      'current_pass' => $this->userAccount->passRaw,
    ];
    $this->drupalGet('user/' . $this->userAccount->id() . '/security/tfa/' . $this->validationPluginId);
    $this->submitForm($edit, 'Confirm');

    // Fetch seed.
    $result = $this->xpath('//input[@name="seed"]');
    if (empty($result)) {
      $this->fail('Unable to extract seed from page. Aborting test.');
      return;
    }

    $this->seed = $result[0]->getValue();
    $this->validationPlugin->storeSeed($this->seed);
    $edit = [
      'code' => $this->validationPlugin->auth->otp->hotp(Encoding::base32DecodeUpper($this->seed), $this->validationPlugin->getHotpCounter()),
    ];
    $this->submitForm($edit, 'Verify and save');
  }

  /**
   * Test ECA conditions provided by TFA.
   */
  public function testEcaTfaUserSetupCondition(): void {
    $this->drupalLogin($this->userAccount);
    $assert = $this->assertSession();
    $assert->pageTextContains('[ECA] TFA is not ready');
    $this->setupUserHotp();
    $assert->pageTextContains('[ECA] TFA is ready');
  }

}
