<?php

namespace Drupal\tfa;

use Drupal\tfa\Event\TfaDisabledEvent;
use Drupal\tfa\Event\TfaEnabledEvent;
use Drupal\user\UserDataInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Provides methods to save tfa user settings.
 *
 * @api
 */
trait TfaUserDataTrait {

  /**
   * The user data service.
   *
   * @var \Drupal\user\UserDataInterface
   */
  protected UserDataInterface $userData;

  /**
   * The event dispatcher service.
   *
   * @var \Symfony\Component\EventDispatcher\EventDispatcherInterface
   */
  protected EventDispatcherInterface $eventDispatcher;

  /**
   * Store user specific information.
   *
   * @param string $module
   *   The name of the module the data is associated with.
   * @param array $data
   *   The value to store. Non-scalar values are serialized automatically.
   * @param int $uid
   *   The user id.
   */
  protected function setUserData(string $module, array $data, int $uid): void {
    $this->userData->set(
      $module,
      $uid,
      (string) key($data),
      current($data)
    );
  }

  /**
   * Returns data stored for the current validated user account.
   *
   * @param string $module
   *   The name of the module the data is associated with.
   * @param string $key
   *   The name of the data key.
   * @param int $uid
   *   The user id.
   *
   * @return mixed|array
   *   The stored value is returned, or NULL if no value was found.
   */
  protected function getUserData(string $module, string $key, int $uid): mixed {
    return $this->userData->get($module, $uid, $key);
  }

  /**
   * Deletes data stored for the current validated user account.
   *
   * Note that <code>setEventDispatcher()</code> should be called first if there
   * is a chance of status change.
   *
   * @param string $module
   *   The name of the module the data is associated with.
   * @param string|null $key
   *   The name of the data key.
   * @param int $uid
   *   The user id.
   */
  protected function deleteUserData(string $module, ?string $key, int $uid): void {

    // Removing user data when TFA is enabled should send the disabled event. If
    // the key is null, or specifically where the status is stored, TFA might be
    // getting disabled.
    if (!$key || $key === 'tfa_user_settings') {
      $existing = $this->tfaGetTfaData($uid);
      $original_status = $existing['status'] ?? 0;
      if ((int) $original_status === 1) {
        $this->getEventDispatcher()->dispatch(new TfaDisabledEvent($uid));
      }
    }

    $this->userData->delete($module, $uid, $key);
  }

  /**
   * Save TFA data for an account.
   *
   * The data like status of tfa, timestamp of last activation
   * or deactivation etc. is stored here. Note that
   * <code>setEventDispatcher()</code> should be called first if there is a
   * chance of status change.
   *
   * @param int $uid
   *   The user id.
   * @param array $data
   *   Data to be saved.
   */
  public function tfaSaveTfaData(int $uid, array $data = []): void {
    // Check if existing data and update.
    $existing = $this->tfaGetTfaData($uid);

    if (isset($existing['validation_skipped']) && !isset($data['validation_skipped'])) {
      $validation_skipped = $existing['validation_skipped'];
    }
    else {
      $validation_skipped = $data['validation_skipped'] ?? 0;
    }

    // Default the status to 0.
    $status = 0;
    if (!empty($existing['data'])) {
      $tfa_data = $existing['data'];
    }
    else {
      $tfa_data = [
        'plugins' => [],
      ];
    }
    if (isset($data['plugins'])) {
      $tfa_data['plugins'][$data['plugins']] = $data['plugins'];
    }

    // If there is at least 1 plugin enabled, status should be 1.
    if (!empty($tfa_data['plugins']) && !empty(array_filter($tfa_data['plugins']))) {
      $status = 1;
    }

    // If the status is being explicitly disabled in the data passed, we are
    // removing the plugins and should reset the status back to 0 for disabled.
    if (isset($data['status']) && $data['status'] === FALSE) {
      $tfa_data = [
        'plugins' => [],
      ];
      $status = 0;
    }

    $record = [
      'saved' => \Drupal::time()->getRequestTime(),
      'status' => $status,
      'data' => $tfa_data,
      'validation_skipped' => $validation_skipped,
    ];

    $this->userData->set('tfa', $uid, 'tfa_user_settings', $record);

    // Dispatch an event to let other modules respond to enabling or disabling
    // of TFA for the user.
    $original_status = $existing['status'] ?? 0;
    if ($status !== (int) $original_status) {
      if ($status === 1) {
        $this->getEventDispatcher()->dispatch(new TfaEnabledEvent($uid));
      }
      else {
        $this->getEventDispatcher()->dispatch(new TfaDisabledEvent($uid));
      }
    }
  }

  /**
   * Get TFA data for an account.
   *
   * @param int $uid
   *   User account id.
   *
   * @return array
   *   TFA data.
   */
  protected function tfaGetTfaData(int $uid): array {
    $result = $this->userData->get('tfa', $uid, 'tfa_user_settings');

    if (!empty($result) && is_array($result)) {
      $result['status'] = ($result['status'] == '1');
      return $result;
    }
    return [];
  }

  /**
   * Returns the event dispatcher service.
   *
   * @return \Symfony\Component\EventDispatcher\EventDispatcherInterface
   *   The event dispatcher.
   */
  protected function getEventDispatcher(): EventDispatcherInterface {
    return $this->eventDispatcher;
  }

  /**
   * Sets the event dispatcher service.
   *
   * @param \Symfony\Component\EventDispatcher\EventDispatcherInterface $eventDispatcher
   *   The event dispatcher.
   */
  public function setEventDispatcher(EventDispatcherInterface $eventDispatcher): void {
    $this->eventDispatcher = $eventDispatcher;
  }

}
