<?php

declare(strict_types=1);

namespace Drupal\tfa\Event;

use Drupal\Component\EventDispatcher\Event;

/**
 * Provides the event class for the enabling of TFA for a user.
 */
final class TfaEnabledEvent extends Event {

  /**
   * Constructs the event.
   *
   * @param int $uid
   *   The User ID for which TFA was enabled.
   *
   * @internal
   */
  public function __construct(
    protected int $uid,
  ) {
  }

  /**
   * Gets the User ID.
   *
   * @return int
   *   The User ID.
   */
  public function getUserId(): int {
    return $this->uid;
  }

}
