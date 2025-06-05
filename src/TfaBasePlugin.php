<?php

namespace Drupal\tfa;

use Drupal\Component\Plugin\PluginBase;
use Drupal\Component\Utility\Crypt;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\DependencyInjection\DependencySerializationTrait;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Site\Settings;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Base class for tfa plugins.
 */
abstract class TfaBasePlugin extends PluginBase implements TfaPluginInterface, ContainerFactoryPluginInterface {
  use DependencySerializationTrait;
  use StringTranslationTrait;
  use TfaUserDataTrait;

  /**
   * The error for the current validation.
   *
   * @var string[]
   */
  protected array $errorMessages = [];

  /**
   * The allowed code length.
   *
   * @var int
   */
  protected int $codeLength;

  /**
   * The user id.
   *
   * @var int
   */
  protected int $uid;

  /**
   * Whether the code has been used before.
   *
   * @var bool
   */
  protected bool $alreadyAccepted;

  /**
   * The TFA plugin manager.
   *
   * @var \Drupal\tfa\TfaPluginManager
   */
  protected TfaPluginManager $tfaPluginManager;

  /**
   * The default validation plugin.
   *
   * @var string
   */
  protected string $defaultValidationPlugin;

  /**
   * {@inheritdoc}
   */
  public function __construct(array $configuration, string $plugin_id, $plugin_definition, TfaPluginManager $tfa_plugin_manager, ConfigFactoryInterface $config_factory) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);

    // Default code length is 6.
    $this->codeLength = 6;

    $this->uid = $this->configuration['uid'];
    $this->alreadyAccepted = FALSE;
    $this->tfaPluginManager = $tfa_plugin_manager;
    $this->defaultValidationPlugin = $config_factory->get('tfa.settings')->get('default_validation_plugin');
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getLabel(): string {
    // Cast the label to a string since it is a TranslatableMarkup object.
    return (string) $this->pluginDefinition['label'];
  }

  /**
   * {@inheritdoc}
   */
  public function getHelpLinks(): array {
    return $this->pluginDefinition['helpLinks'];
  }

  /**
   * {@inheritdoc}
   */
  public function getSetupMessages(): array {
    return ($this->pluginDefinition['setupMessages']) ?: '';
  }

  /**
   * Get error messages suitable for form_set_error().
   *
   * @return array
   *   An array of error strings.
   */
  public function getErrorMessages(): array {
    return $this->errorMessages;
  }

  /**
   * Returns whether code has already been used or not.
   *
   * @return bool
   *   True is code already used otherwise false.
   */
  public function isAlreadyAccepted(): bool {
    return $this->alreadyAccepted;
  }

  /**
   * Store validated code to prevent replay attack.
   *
   * @param string $code
   *   The validated code.
   */
  protected function storeAcceptedCode(string $code): void {
    $code = preg_replace('/\s+/', '', $code);
    $hash = Crypt::hashBase64($code);

    // Store the hash made using the code in users_data.
    $store_data = ['tfa_accepted_code_' . $hash => \Drupal::time()->getRequestTime()];
    $this->setUserData('tfa', $store_data, $this->uid);
  }

  /**
   * Whether code has already been used.
   *
   * @param string $code
   *   The code to be checked.
   *
   * @return bool
   *   TRUE if already used otherwise FALSE
   */
  protected function alreadyAcceptedCode(string $code): bool {
    $hash = Crypt::hashBase64($code);
    // Check if the code has already been used or not.
    $key = 'tfa_accepted_code_' . $hash;
    $result = $this->getUserData('tfa', $key, $this->uid);
    if (!empty($result)) {
      $this->alreadyAccepted = TRUE;
      return TRUE;
    }

    // Check historical hash keys.
    $hash_keys[] = Settings::getHashSalt();
    $older_hashes = Settings::get('tfa.previous_hash_salts');
    if (is_array($older_hashes)) {
      $hash_keys = array_merge($hash_keys, $older_hashes);
    }

    foreach ($hash_keys as $salt) {
      $hash = Crypt::hashBase64($salt . $code);
      $key = 'tfa_accepted_code_' . $hash;
      $result = $this->getUserData('tfa', $key, $this->uid);
      if (!empty($result)) {
        $this->alreadyAccepted = TRUE;
        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function tokenLength(#[\SensitiveParameter] string $password): int {
    return $this->codeLength;
  }

  /**
   * Check if the default validation plugin is enabled.
   *
   * @return bool
   *   TRUE if the default plugin is enabled.
   */
  public function getDefaultPluginEnabled(): bool {
    $user_data = $this->getUserData('tfa', 'tfa_user_settings', $this->uid);

    if (in_array($this->tfaPluginManager->getDefaultPluginDefinitions(), $user_data['data']['plugins'])) {
      return TRUE;
    }
    else {
      return FALSE;
    }
  }

  public function setLinkText(array $params, array $user_data): array {
    if (
      ($params['plugin_id'] === $this->defaultValidationPlugin && !in_array($this->defaultValidationPlugin, $user_data['data']['plugins']))
      || $params['plugin_id'] !== $this->defaultValidationPlugin && $this->getDefaultPluginEnabled() === TRUE
    ) {
      if ($params['plugin_id'] === 'tfa_recovery_code') {
        return [
          '#theme' => 'links',
          '#links' => [
            'reset' => [
              'title' => !$params['enabled'] ? $this->t('Generate codes') : $this->t('Reset codes'),
              'url' => Url::fromRoute('tfa.plugin.reset', [
                'user' => $params['account']->id(),
                'method' => $params['plugin_id'],
                'reset' => 1,
              ]),
            ],
          ],
        ];
      }
      else {
        return [
          '#theme' => 'links',
          '#links' => [
            'admin' => [
              'title' => !$params['enabled'] ? $this->t('Set up application') : $this->t('Reset application'),
              'url' => Url::fromRoute('tfa.validation.setup', [
                'user' => $params['account']->id(),
                'method' => $params['plugin_id'],
              ]),
            ],
          ],
        ];
      }
    }
    else {
      return [
        '#type' => 'markup',
        '#markup' => $this->t('<p>Please set up <strong>@default_validation_plugin</strong> before setting up this authentication method.</p>',
          [
            '@default_validation_plugin' => $this->tfaPluginManager->getDefaultPluginDefinitions()['label'],
          ]),
      ];
    }
  }

}
