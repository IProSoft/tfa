<?php

namespace Drupal\tfa\Plugin\EmailBuilder;

use Drupal\symfony_mailer\EmailFactoryInterface;
use Drupal\symfony_mailer\EmailInterface;
use Drupal\symfony_mailer\Entity\MailerPolicy;
use Drupal\symfony_mailer\MailerHelperTrait;
use Drupal\symfony_mailer\Processor\EmailBuilderBase;
use Drupal\symfony_mailer\Processor\TokenProcessorTrait;
use Drupal\user\UserInterface;

/**
 * Defines the Email Builder plug-in for TFA module.
 *
 * @EmailBuilder(
 *   id = "tfa",
 *   sub_types = {
 *     "tfa_enabled_configuration" = @Translation("Enabled TFA"),
 *     "tfa_disabled_configuration" = @Translation("Disabled TFA"),
 *   },
 *   override = TRUE,
 *   common_adjusters = {"email_subject", "email_body"},
 *   import = @Translation("TFA mail settings"),
 *   form_alter = {
 *     "tfa_settings_form" = {
 *       "remove" = {
 *         "tfa_enabled_configuration" ,
 *         "tfa_disabled_configuration",
 *       },
 *     },
 *   },
 * )
 */
class TfaEmailBuilder extends EmailBuilderBase {

  use MailerHelperTrait;
  use TokenProcessorTrait;

  /**
   * {@inheritdoc}
   */
  public function fromArray(EmailFactoryInterface $factory, array $message) {
    return $factory->newTypedEmail('tfa', $message['key'], $message['params']['account']);
  }

  /**
   * {@inheritDoc}
   */
  public function createParams(EmailInterface $email, UserInterface $account = NULL) {
    assert($account !== NULL);

    $email->setParam('account', $account);
  }

  /**
   * {@inheritDoc}
   */
  public function build(EmailInterface $email) {
    $email->setTo($email->getParam('account'));

    $this->tokenData(['user' => $email->getParam('account')]);
    $this->tokenOptions(['clear' => TRUE]);
  }

  /**
   * {@inheritdoc}
   */
  public function import() {
    $config = $this->helper()->config()->get('tfa.settings')->get('mail');

    foreach ($config as $key => $value) {
      $config = [
        'email_subject' => ['value' => $value["subject"]],
        'email_body' => [
          'content' => [
            'value' => $value["body"],
            'format' => 'plain_text',
          ],
        ],
      ];
      MailerPolicy::import("tfa.$key", $config);
    }
  }

}
