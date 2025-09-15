<?php

namespace Drupal\Tests\tfa\Functional;

/**
 * Tests for the tfa setup enforcement.
 *
 * @group Tfa
 */
class ForceTfaSetupTest extends TfaTestBase {

  /**
   * User doing the TFA Validation.
   *
   * @var \Drupal\user\Entity\User
   */
  protected $webUser;

  /**
   * Administrator to handle configurations.
   *
   * @var \Drupal\user\Entity\User
   */
  protected $adminUser;

  /**
   * TFA settings.
   *
   * @var \Drupal\Core\Config\Config
   */
  protected $config;

  /**
   * {@inheritdoc}
   */
  public function setUp() : void {
    parent::setUp();
    $this->webUser = $this->drupalCreateUser(['setup own tfa']);
    $this->adminUser = $this->drupalCreateUser(['admin tfa settings']);
    $this->config = $this->config('tfa.settings');
    $this->config->set('validation_skip', 2)
      ->set('enabled', 1)
      ->set('forced', 1)
      ->set('default_validation_plugin', 'tfa_recovery_code')
      ->set('allowed_validation_plugins', ['tfa_recovery_code' => 'tfa_recovery_code'])
      ->set('encryption', $this->encryptionProfile->id())
      ->save();
  }

  /**
   * Tests the tfa login process.
   */
  public function testTfaLogin() {
    $assert_session = $this->assertSession();

    // Setup enforcement is not active when the user roles are not required.
    $this->drupalLogin($this->webUser);
    $assert_session->statusCodeEquals(200);
    $assert_session->addressEquals('user/' . $this->webUser->id());

    // Make it required.
    $web_user_roles = $this->webUser->getRoles(TRUE);
    $this->config->set('required_roles', [$web_user_roles[0] => $web_user_roles[0]])
      ->save();

    // The User is redirected to the tfa page.
    $this->drupalLogout();
    $this->drupalLogin($this->webUser);
    $assert_session->statusCodeEquals(200);
    $assert_session->addressEquals('user/' . $this->webUser->id() . '/security/tfa');

    // Disable again.
    $this->config->set('forced', 0)->save();
    $this->drupalGet('user/' . $this->webUser->id());
    $assert_session->statusCodeEquals(200);
    $assert_session->addressEquals('user/' . $this->webUser->id());

    // Re-enable.
    $this->config->set('forced', 1)->save();
    $this->drupalGet('user/' . $this->webUser->id());
    $assert_session->statusCodeEquals(200);
    $assert_session->addressEquals('user/' . $this->webUser->id() . '/security/tfa');

    $this->clickLink('Generate codes');
    $assert_session->statusCodeEquals(200);
    $assert_session->pageTextContains('Enter your current password to continue.');
    $edit = [
      'current_pass' => $this->webUser->passRaw,
    ];
    $this->submitForm($edit, 'Confirm');
    $this->submitForm([], 'Save codes to account');

    // Other pages can be visited now.
    $this->drupalGet('user/' . $this->webUser->id());
    $assert_session->statusCodeEquals(200);
    $assert_session->addressEquals('user/' . $this->webUser->id());
  }

}
