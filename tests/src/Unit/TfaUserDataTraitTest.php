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
use Drupal\tfa\Plugin\TfaLoginInterface;
use Drupal\tfa\Plugin\TfaValidationInterface;
use Drupal\tfa\TfaLoginContext;
use Drupal\tfa\TfaPluginManager;
use Drupal\user\UserDataInterface;
use Drupal\user\UserInterface;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * @coversDefaultClass \Drupal\tfa\TfaLoginContext
 *
 * @group tfa
 */
class TfaUserDataTraitTest extends UnitTestCase {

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
   * User data service.
   *
   * @var \Drupal\user\UserDataInterface&\PHPUnit\Framework\MockObject\MockObject
   */
  protected $userData;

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

    // Setup default mocked services. These can be overridden by
    // re-instantiating them as needed prior to calling ::getFixture().
    $this->isValidationPluginReady = FALSE;
    $validation_plugin = $this->createMock(TfaValidationInterface::class);
    $validation_plugin->method('ready')->willReturnReference($this->isValidationPluginReady);
    $login_plugin = $this->createMock(TfaLoginInterface::class);
    $this->tfaPluginManager = $this->createMock(TfaPluginManager::class);
    $this->tfaPluginManager->method('getLoginDefinitions')->willReturn(['bar' => 'bar']);
    $this->tfaPluginManager->method('createInstance')->willReturnMap(
      [
        ['foo', ['uid' => "3"], $validation_plugin],
        ['bar', ['uid' => "3"], $login_plugin],
      ],
    );
    $this->configFactory = $this->getConfigFactoryStub(['tfa.settings' => []]);

    $this->user = $this->createMock(UserInterface::class);
    $this->user->method('id')->willReturn("3");
    $this->user->method('getAccountName')->willReturn('tfa_user');

    $this->userData = $this->createMock(UserDataInterface::class);
    $this->messengerMock = $this->createMock(MessengerInterface::class);
    $this->loggerChannelMock = $this->createMock(LoggerChannelInterface::class);
    $this->urlGeneratorMock = $this->createMock(UrlGeneratorInterface::class);
    $this->eventDispatcherMock = $this->createMock(EventDispatcherInterface::class);

    $container = new ContainerBuilder();
    \Drupal::setContainer($container);
  }

  /**
   * Helper method to instantiate the test fixture.
   *
   * @return \Drupal\tfa\TfaLoginContext
   *   TFA context.
   */
  protected function getFixture(): TfaLoginContext {
    // Use simple anonymous class to add the TfaLoginContextTrait.
    return new TfaLoginContext(
      $this->user,
      $this->tfaPluginManager,
      $this->configFactory,
      $this->userData,
      $this->getStringTranslationStub(),
      $this->messengerMock,
      $this->loggerChannelMock,
      $this->urlGeneratorMock,
      $this->eventDispatcherMock,
    );
  }

  /**
   * @covers ::tfaSaveTfaData
   * @covers \Drupal\tfa\Event\TfaEnabledEvent
   */
  public function testTfaEnabledEvent(): void {
    $time_mock = $this->createMock(TimeInterface::class);
    $time_mock->method('getRequestTime')->willReturn('1600000000');
    $container = \Drupal::getContainer();
    $container->set('datetime.time', $time_mock);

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

    $fixture = $this->getFixture();
    $fixture->setEventDispatcher($this->eventDispatcherMock);
    $fixture->tfaSaveTfaData($uid, $new_data);
  }

  /**
   * @covers ::tfaSaveTfaData
   * @covers \Drupal\tfa\Event\TfaDisabledEvent
   */
  public function testTfaDisabledEvent(): void {
    $time_mock = $this->createMock(TimeInterface::class);
    $time_mock->method('getRequestTime')->willReturn('1600000000');
    $container = \Drupal::getContainer();
    $container->set('datetime.time', $time_mock);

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

    $fixture = $this->getFixture();
    $fixture->setEventDispatcher($this->eventDispatcherMock);
    $fixture->tfaSaveTfaData($uid, $new_data);
  }

  /**
   * @covers ::tfaSaveTfaData
   */
  public function testTfaEventNotDispatchedWhenStatusIsUnchanged(): void {
    $time_mock = $this->createMock(TimeInterface::class);
    $time_mock->method('getRequestTime')->willReturn('1600000000');
    $container = \Drupal::getContainer();
    $container->set('datetime.time', $time_mock);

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

    $fixture = $this->getFixture();
    $fixture->setEventDispatcher($this->eventDispatcherMock);
    $fixture->tfaSaveTfaData($uid, $new_data);
  }

}
