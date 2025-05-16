<?php

namespace Drupal\tfa_test_plugins\Plugin\Tfa;

use Drupal\tfa\Plugin\TfaSendInterface;

/**
 * TFA Test Send Plugin - FALSE.
 *
 * Provides a plugin that will return FALSE when interrogated.
 *
 * @package Drupal\tfa_test_plugins
 *
 * @Tfa(
 *    id = "tfa_test_plugins_send_false",
 *    label = @Translation("TFA Test Send Plugin - FALSE Response"),
 *    description = @Translation("TFA Test Send Plugin - FALSE Response"),
 *    helpLinks = {},
 *    setupMessages = {}
 *  )
 */
class TfaTestSendPluginFalse extends TfaTestValidationFalsePlugin implements TfaSendInterface {

  /**
   * {@inheritdoc}
   */
  public function begin(): void {
    // NOOP.
  }

}
