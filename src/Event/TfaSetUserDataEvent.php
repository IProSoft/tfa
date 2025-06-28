<?php

declare(strict_types=1);

namespace Drupal\tfa\Event;

use Drupal\Component\EventDispatcher\Event;

/**
 * Provides the event class for the TFA setting of user data.
 */
final class TfaSetUserDataEvent extends Event {

  /**
   * Constructs the event.
   *
   * @param int $uid
   *   The User ID being set.
   * @param array $data
   *   The TFA data that has been set in user data.
   * @param array $originalData
   *   The original TFA user data.
   */
  public function __construct(
    protected int $uid,
    protected array $data,
    protected array $originalData,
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

  /**
   * Gets the original TFA user data.
   *
   * @return array
   *   The original TFA user data.
   */
  public function getData(): array {
    return $this->data;
  }

  /**
   * Gets the TFA data being set in user data.
   *
   * @return array
   *   The TFA data that has been set in user data.
   */
  public function getOriginalData(): array {
    return $this->originalData;
  }

}
