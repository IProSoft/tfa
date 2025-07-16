<?php

namespace Drupal\tfa\EventSubscriber;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;
use Drupal\tfa\TfaValidationPluginManager;
use Drupal\tfa\TfaLoginPluginManager;
use Drupal\tfa\TfaLoginContextTrait;
use Drupal\user\UserDataInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Event subscriber for enforcing TFA.
 */
class ForceTfaSetup implements EventSubscriberInterface {
    use TfaLoginContextTrait;

    /**
     * The route match.
     *
     * @var \Drupal\Core\Routing\RouteMatchInterface
     */
    protected $routeMatch;

    /**
     * The messenger.
     *
     * @var \Drupal\Core\Messenger\MessengerInterface
     */
    protected $messenger;

    /**
     * The user account service.
     *
     * @var \Drupal\Core\Session\AccountInterface
     */
    protected $currentUser;

    /**
     * The user storage.
     *
     * @var \Drupal\user\UserStorageInterface
     */
    protected $userStorage;

    /**
     * Constructs an AutologoutSubscriber object.
     *
     * @param \Drupal\Core\Routing\RouteMatchInterface $route_match
     *   The route match.
     * @param \Drupal\Core\Messenger\MessengerInterface $messenger
     *   The messenger.
     * @param \Drupal\Core\Session\AccountProxyInterface $current_user
     *   The current user.
     * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
     *   The config factory.
     * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
     *   The entity type manager service.
     * @param \Drupal\user\UserDataInterface $user_data
     *   The user data service.
     * @param \Drupal\tfa\TfaValidationPluginManager $tfa_validation_manager
     *   The plugin manager for TFA validation plugins.
     * @param \Drupal\tfa\TfaLoginPluginManager $tfa_plugin_manager
     *   The plugin manager for TFA login plugins.
     */
    public function __construct(RouteMatchInterface $route_match, MessengerInterface $messenger, AccountProxyInterface $current_user, ConfigFactoryInterface $config_factory,
                                EntityTypeManagerInterface $entity_type_manager, UserDataInterface $user_data, TfaValidationPluginManager $tfa_validation_manager, TfaLoginPluginManager $tfa_plugin_manager) {
      $this->messenger = $messenger;
      $this->routeMatch = $route_match;
      $this->currentUser = $current_user;
      $this->userStorage = $entity_type_manager->getStorage('user');
      $this->tfaSettings = $config_factory->get('tfa.settings');
      $this->userData = $user_data;
      $this->tfaValidationManager = $tfa_validation_manager;
      $this->tfaLoginManager = $tfa_plugin_manager;
    }

    /**
     * Redirect users to TFA overview when no remaining skips.
     *
     * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
     *   The request event.
     */
    public function redirect(RequestEvent $event): void {
      /** @var \Drupal\user\UserInterface $user */
      $user = $this->userStorage->load($this->currentUser->id());
      $this->setUser($user);

      if ($this->isReady() || !$this->forceTFASetup()) {
        return;
      }

      $this->messenger->addWarning(t('You need to enable Two Factor Authentication.'));

      // Don't redirect the user if on password/profile edit page,
      // as it is possible the user used one-time login URL
      // and need to change the password.
      $ignored_route_names = [
        'user.login',
        'user.logout',
        'user.pass',
        'user.edit',
        'entity.user.edit_form',
        'user.reset.login',
        'user.reset',
        'user.reset.form',
        'user.well-known.change_password',
        'tfa.entry',
        'tfa.login',
        'tfa.overview',
        'tfa.validation.setup',
        'tfa.disable',
        'tfa.plugin.reset',
      ];
      if (in_array($this->routeMatch->getRouteName(), $ignored_route_names)) {
          return;
      }

      $tfa_overview_url = Url::fromRoute('tfa.overview', ['user' => $this->user->id()]);
      $event->setResponse(new RedirectResponse($tfa_overview_url->toString()));
    }

    /**
     * {@inheritdoc}
     */
    public static function getSubscribedEvents() {
      $events[KernelEvents::REQUEST][] = ['redirect', 32];
      return $events;
    }

}