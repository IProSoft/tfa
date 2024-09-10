<?php

namespace Drupal\tfa\EventSubscriber;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Drupal\tfa\TfaLoginContextFactory;

/**
 * Event subscriber for enforcing TFA.
 */
class ForceTfaSetup implements EventSubscriberInterface {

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
   * Current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The user storage.
   *
   * @var \Drupal\user\UserStorageInterface
   */
  protected $userStorage;

  /**
   * @var TfaLoginContextFactory
   */
  protected $tfaLoginContextFactory;

  /**
   * @var \Drupal\tfa\TfaLoginContext
   */
  protected $loginContext;

  /**
   * Constructs an AutologoutSubscriber object.
   *
   * @param RouteMatchInterface $route_match
   *   The route match.
   * @param MessengerInterface $messenger
   *   The messenger.
   * @param AccountProxyInterface $current_user
   *   The current user.
   * @param EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param TfaLoginContextFactory $tfa_login_context_factory
   *   The TfaLoginContextFactory
   */
  public function __construct(RouteMatchInterface $route_match, MessengerInterface $messenger, AccountProxyInterface $current_user, EntityTypeManagerInterface $entity_type_manager, TfaLoginContextFactory $tfa_login_context_factory)
  {
    $this->routeMatch = $route_match;
    $this->messenger = $messenger;
    $this->currentUser = $current_user;
    $this->userStorage = $entity_type_manager->getStorage('user');
    $this->tfaLoginContextFactory = $tfa_login_context_factory;
  }

  /**
   * Redirect users to TFA overview when no remaining skips.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   The request event.
   */
  public function redirect(RequestEvent $event): void
  {
    if ($event->getRequest()->getMethod() === Request::METHOD_POST) {
      return;
    }
    $route_name = $this->routeMatch->getRouteName();
    // Don't redirect the user if on password/profile edit page,
    // as it is possible the user used one-time login URL
    // and need to change the password.
    $ignored_route_names = [
      'system.403',
      'system.run_cron',
      'system.ajax',
      'user.logout.confirm',
      'admin_toolbar_tools.flush',
      'system.css_asset',
      'system.js_asset',
      'image.style_public',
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

    // Ignore route for jsonapi calls.
    if (str_contains($route_name, 'jsonapi')) {
      return;
    }

    // There needs to be an explicit check for non-anonymous or else
    // this will be tripped and a forced redirect will occur.
    if ($this->currentUser->isAuthenticated()) {
      /** @var \Drupal\user\UserInterface $user */
      $user = $this->userStorage->load($this->currentUser->id());
      $this->loginContext = $this->tfaLoginContextFactory->createContextFromUser($user);

      if ($this->loginContext->isReady() || !$this->loginContext->forceTFASetup()) {
        return;
      }

      // even on ignored routes, we still show the warning message
      $this->messenger->addWarning(t('You need to enable Two Factor Authentication.'));

      $is_ajax = $event->getRequest()->isXmlHttpRequest();
      // does not have tfa setup, and settings force it.
      if (!$is_ajax && !in_array($route_name, $ignored_route_names, true)) {
        $tfa_overview_url = Url::fromRoute('tfa.overview', ['user' => $user->id()]);
        $event->setResponse(new RedirectResponse($tfa_overview_url->toString()));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array
  {
    $events[KernelEvents::REQUEST][] = ['redirect', 32];
    return $events;
  }

}
