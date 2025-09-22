<?php

namespace Drupal\Tests\tfa\Functional\UpdateTests;

use Drupal\tfa\Plugin\Tfa\TfaRecoveryCode;

/**
 * Test tfa_post_update_hash_all_existing_recovery_codes().
 *
 * @group tfa
 *
 * @covers ::\tfa_post_update_hash_all_existing_recovery_codes()
 */
class HashAllExistingRecoveryCodesTest extends UpdateTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setDatabaseDumpFiles(): void {
    parent::setDatabaseDumpFiles();
    $this->databaseDumpFiles[] = __DIR__ . '/../../../fixtures/tfa_recovery_codes.php';
  }

  /**
   * Validate totp window set based on accepted codes.
   */
  public function testRecoveryCodeHashMigration(): void {
    $this->runUpdates();
    /** @var \Drupal\tfa\TfaPluginManager $plugin_manager */
    $plugin_manager = \Drupal::service('plugin.manager.tfa');
    /** @var \Drupal\user\UserDataInterface $user_data */
    $user_data = \Drupal::service('user.data');

    /** @var \Drupal\encrypt\EncryptionProfileManagerInterface $encryption_profile_manager */
    $encryption_profile_manager = \Drupal::service('encrypt.encryption_profile.manager');
    $encryption_profile = $encryption_profile_manager->getEncryptionProfile('test_encryption_method');

    /** @var \Drupal\encrypt\EncryptServiceInterface $encryption_service */
    $encryption_service = \Drupal::service('encryption');

    // Ensure an already hashed code still works.
    $user2_plugin = $plugin_manager->createInstance('tfa_recovery_code', ['uid' => 2]);
    $this->assertInstanceOf(TfaRecoveryCode::class, $user2_plugin);
    $this->assertTrue($user2_plugin->validateRequest('235 857 768'));

    // Validate a code was rotated.
    $stored_codes_user_3 = $user_data->get('tfa', 3, 'tfa_recovery_code');
    $this->assertIsArray($stored_codes_user_3);
    $this->assertNotEmpty($stored_codes_user_3);
    foreach ($stored_codes_user_3 as $code) {
      if (!is_string($code)) {
        continue;
      }
      $decrypted = $encryption_service->decrypt($code, $encryption_profile);
      $this->assertStringNotContainsString('772 961 821', $decrypted);
      $this->assertStringNotContainsString('772961821', $decrypted);
      $this->assertStringContainsString('pbkdf2', $decrypted);
    }
    $user3_plugin = $plugin_manager->createInstance('tfa_recovery_code', ['uid' => 3]);
    $this->assertInstanceOf(TfaRecoveryCode::class, $user3_plugin);
    $this->assertTrue($user3_plugin->validateRequest('772961821'));
  }

}
