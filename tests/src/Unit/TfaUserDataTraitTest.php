<?php

namespace Drupal\Tests\tfa\Unit;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Routing\UrlGeneratorInterface;
use Drupal\Tests\UnitTestCase;
use Drupal\tfa\Event\TfaDisabledEvent;
use Drupal\tfa\Event\TfaEnabledEvent;
use Drupal\tfa\TfaUserDataTrait;
use Drupal\user\UserDataInterface;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * @coversDefaultClass \Drupal\tfa\TfaLoginContext
 *
 * @group tfa
 *
 * @property \Drupal\user\UserDataInterface&\PHPUnit\Framework\MockObject\MockObject $userData
 */
class TfaUserDataTraitTest extends UnitTestCase {
  use TfaUserDataTrait;

  /**
   * The user storage.
   *
   * @var \Drupal\user\UserStorageInterface
   */
  protected $userStorage;

  /**
   * Tfa plugin manager.
   *
   * @var \Drupal\tfa\TfaPluginManager&\PHPUnit\Framework\MockObject\MockObject
   */
  protected $tfaPluginManager;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface&\PHPUnit\Framework\MockObject\MockObject
   */
  protected $configFactory;

  /**
   * Entity for the user that is attempting to login.
   *
   * @var \Drupal\user\UserInterface&\PHPUnit\Framework\MockObject\MockObject
   */
  protected $user;

  /**
   * The logger channel mock.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface&\PHPUnit\Framework\MockObject\MockObject
   */
  protected LoggerChannelInterface&MockObject $loggerChannelMock;

  /**
   * The UrlGenerator mock.
   *
   * @var \Drupal\Core\Routing\UrlGeneratorInterface&\PHPUnit\Framework\MockObject\MockObject
   */
  protected UrlGeneratorInterface&MockObject $urlGeneratorMock;

  /**
   * The Messenger service mock.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface&\PHPUnit\Framework\MockObject\MockObject
   */
  protected MessengerInterface&MockObject $messengerMock;

  /**
   * Value that the validation plugin mock will return for ready().
   *
   * @var bool
   */
  protected bool $isValidationPluginReady;

  /**
   * The event dispatcher mock.
   *
   * @var \Symfony\Component\EventDispatcher\EventDispatcherInterface&\PHPUnit\Framework\MockObject\MockObject
   */
  protected EventDispatcherInterface $eventDispatcherMock;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->userData = $this->createMock(UserDataInterface::class);
    $this->eventDispatcherMock = $this->createMock(EventDispatcherInterface::class);
    $this->setEventDispatcher($this->eventDispatcherMock);

    $time_mock = $this->createMock(TimeInterface::class);
    $time_mock->method('getRequestTime')->willReturn('1600000000');
    $container = new ContainerBuilder();
    $container->set('datetime.time', $time_mock);
    \Drupal::setContainer($container);
  }

  /**
   * @covers ::tfaSaveTfaData
   * @covers \Drupal\tfa\Event\TfaEnabledEvent
   */
  public function testTfaEnabledEvent(): void {
    $uid = 3;
    $new_data = [
      'status' => TRUE,
    ];
    // Simulate changing status from disabled to enabled.
    $existing_data = [
      'status' => FALSE,
      'data' => [],
    ];

    $this->userData->method('get')
      ->with('tfa', $uid, 'tfa_user_settings')
      ->willReturn($existing_data);

    $this->eventDispatcherMock
      ->expects($this->once())
      ->method('dispatch')
      ->with($this->callback(function (TfaEnabledEvent $event) use ($uid) {
        $this->assertEquals($uid, $event->getUserId());
        return TRUE;
      }));

    $this->tfaSaveTfaData($uid, $new_data);
  }

  /**
   * @covers ::tfaSaveTfaData
   * @covers \Drupal\tfa\Event\TfaDisabledEvent
   */
  public function testTfaDisabledEvent(): void {
    $uid = 3;
    $new_data = [
      'status' => FALSE,
    ];
    // Simulate changing status from enabled to disabled.
    $existing_data = [
      'status' => TRUE,
      'data' => ['plugins' => ['some_plugin' => 'some_plugin']],
    ];

    $this->userData->method('get')
      ->with('tfa', $uid, 'tfa_user_settings')
      ->willReturn($existing_data);

    $this->eventDispatcherMock
      ->expects($this->once())
      ->method('dispatch')
      ->with($this->callback(function (TfaDisabledEvent $event) use ($uid) {
        $this->assertEquals($uid, $event->getUserId());
        return TRUE;
      }));

    $this->tfaSaveTfaData($uid, $new_data);
  }

  /**
   * @covers ::tfaSaveTfaData
   */
  public function testTfaEventNotDispatchedWhenStatusIsUnchanged(): void {
    $uid = 3;
    $new_data = [
      'status' => TRUE,
      'plugins' => 'another_plugin',
    ];
    $existing_data = [
      'status' => TRUE,
      'data' => ['plugins' => ['some_plugin' => 'some_plugin']],
    ];

    $this->userData->method('get')
      ->with('tfa', $uid, 'tfa_user_settings')
      ->willReturn($existing_data);

    // Ensure dispatch is never called because the status hasn't changed.
    $this->eventDispatcherMock
      ->expects($this->never())
      ->method('dispatch');

    $this->tfaSaveTfaData($uid, $new_data);
  }

  /**
   * @covers ::deleteUserData
   */
  public function testTfaEnabledEventDispatchedDeleteUserData(): void {
    $uid = 3;

    // Switch from enabled to deleting user data should result in disabled
    // event.
    $this->userData = $this->createMock(UserDataInterface::class);
    $this->userData->method('get')->willReturn(['status' => TRUE]);
    $this->eventDispatcherMock
      ->expects($this->once())
      ->method('dispatch')
      ->with($this->callback(function (TfaDisabledEvent $event) use ($uid) {
        $this->assertEquals($uid, $event->getUserId());
        return TRUE;
      }));
    $this->deleteUserData('tfa', 'tfa_user_settings', $uid);
  }

  /**
   * @covers ::deleteUserData
   */
  public function testTfaDisabledEventNotDispatchedDeleteUserData(): void {
    $uid = 3;

    // Switch from disabled to deleting user data should result in no event.
    $this->userData = $this->createMock(UserDataInterface::class);
    $this->userData->method('get')->willReturn(['status' => FALSE]);
    $this->eventDispatcherMock
      ->expects($this->never())
      ->method('dispatch');
    $this->deleteUserData('tfa', 'tfa_user_settings', $uid);
  }

  /**
   * @covers ::deleteUserData
   */
  public function testTfaEventDispatchedDeleteAllUserData(): void {
    $uid = 3;

    // Deleting all data should result in disabled event.
    $this->userData = $this->createMock(UserDataInterface::class);
    $this->userData->method('get')->willReturn(['status' => TRUE]);
    $this->eventDispatcherMock
      ->expects($this->once())
      ->method('dispatch')
      ->with($this->callback(function (TfaDisabledEvent $event) use ($uid) {
        $this->assertEquals($uid, $event->getUserId());
        return TRUE;
      }));
    $this->deleteUserData('tfa', NULL, $uid);
  }

  /**
   * @covers ::deleteUserData
   */
  public function testTfaEventNotDispatchedDeleteDifferentUserData(): void {
    $uid = 3;

    // Deleting other data should not result in a disabled event.
    $this->eventDispatcherMock
      ->expects($this->never())
      ->method('dispatch');
    $this->deleteUserData('tfa', 'tfa_another_data', $uid);
  }

}
