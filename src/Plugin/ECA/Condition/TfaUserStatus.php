<?php

declare(strict_types=1);

namespace Drupal\tfa\Plugin\ECA\Condition;

use Drupal\eca\Plugin\ECA\Condition\ConditionBase;
use Drupal\tfa\TfaLoginContextFactory;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * TFA User Status Condition for ECA.
 *
 * @EcaCondition(
 *   id = "tfa_user_status",
 *   label = @Translation("TFA Status of the current user"),
 *   description = @Translation("Checks whether the current user has operational TFA settings with nothing further to do.")
 * )
 */
final class TfaUserStatus extends ConditionBase {

  /**
   * TFA context factory.
   *
   * @var \Drupal\tfa\TfaLoginContextFactory
   */
  protected TfaLoginContextFactory $tfaLoginContextFactory;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->tfaLoginContextFactory = $container->get('tfa.login_context_factory');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function evaluate(): bool {
    $user = $this->entityTypeManager->getStorage('user')->load($this->currentUser->id());
    if ($user === NULL) {
      return FALSE;
    }
    $loginContext = $this->tfaLoginContextFactory->createContextFromUser($user);
    $result = $loginContext->isReady();
    return $this->negationCheck($result);
  }

}
