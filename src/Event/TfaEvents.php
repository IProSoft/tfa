<?php

namespace Drupal\tfa\Event;

/**
 * Defines TFA Events constants.
 */
final class TfaEvents {

  /**
   * Dispatched event when TFA is setting user data.
   *
   * @Event
   *
   * @see \Drupal\tfa\Event\TfaSetUserDataEvent
   *
   * @var string
   */
  const SET_USER_DATA = 'tfa.set_user_data';

}
