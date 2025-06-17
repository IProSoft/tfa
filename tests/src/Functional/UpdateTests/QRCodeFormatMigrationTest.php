<?php

namespace Drupal\Tests\tfa\Functional\UpdateTests;

/**
 * Test basic E2E operation of QR Code Format config migration.
 *
 * @group tfa
 *
 * @covers ::tfa_post_update_qr_code_label_formats()
 */
class QRCodeFormatMigrationTest extends UpdateTestBase {

  /**
   * Validate label formats converted to tokens.
   */
  public function testQrCodeFormatConversion(): void {
    $this->runUpdates();
    $plugin_config = \Drupal::config('tfa.settings')->get('validation_plugin_settings');
    $this->assertIsArray($plugin_config);

    $this->assertSame('site-install-[user:name]', $plugin_config['tfa_totp']['label_format']);
    $this->assertSame('Drupal', $plugin_config['tfa_totp']['issuer_format']);
    $this->assertSame('TFA-[user:name]', $plugin_config['tfa_hotp']['label_format']);
    $this->assertSame('Drupal', $plugin_config['tfa_hotp']['issuer_format']);
  }

}
