<?php

namespace Drupal\Tests\tfa\Unit;

use Drupal\tfa\Plugin\TfaLoginInterface;
use Drupal\user\UserStorageInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Tests\UnitTestCase;
use Drupal\tfa\Plugin\TfaValidationInterface;
use Drupal\tfa\TfaLoginContextTrait;
use Drupal\tfa\TfaPluginManager;
use Drupal\user\UserDataInterface;
use Drupal\user\UserInterface;

/**
 * @coversDefaultClass \Drupal\tfa\TfaLoginContextTrait
 *
 * @group tfa
 */
class TfaContextTest extends UnitTestCase {

  /**
   * The user storage.
   *
   * @var \Drupal\user\UserStorageInterface
   */
  protected $userStorage;

  /**
   * Tfa plugin manager.
   *
   * @var \Drupal\tfa\TfaPluginManager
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
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Setup default mocked services. These can be overridden by
    // re-instantiating them as needed prior to calling ::getFixture().
    $validation_plugin = $this->createMock(TfaValidationInterface::class);
    $login_plugin = $this->createMock(TfaLoginInterface::class);
    $this->tfaPluginManager = $this->createMock(TfaPluginManager::class);
    $this->tfaPluginManager->method('getLoginDefinitions')->willReturn(['bar' => 'bar']);
    $this->tfaPluginManager->method('createInstance')->willReturnMap(
      [
        ['foo', ['uid' => 3], $validation_plugin],
        ['bar', ['uid' => 3], $login_plugin],
      ],
    );
    $this->configFactory = $this->getConfigFactoryStub(['tfa.settings' => []]);

    $this->user = $this->createMock(UserInterface::class);
    $this->user->method('id')->willReturn(3);

    $this->userStorage = $this->createMock(UserStorageInterface::class);
    $this->userStorage->method('load')->with(3)->willReturnReference($this->user);

    $this->userData = $this->createMock(UserDataInterface::class);
  }

  /**
   * Helper method to instantiate the test fixture.
   *
   * @return object
   *   TFA context.
   */
  protected function getFixture() {
    // Use simple anonymous class to add the TfaLoginContextTrait.
    return new class($this->tfaPluginManager, $this->configFactory, $this->userData, $this->userStorage) {
      use TfaLoginContextTrait;

      /**
       * Constructor.
       *
       * @param \Drupal\tfa\TfaPluginManager $tfa_plugin_manager
       *   The plugin manager for TFA plugins.
       * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
       *   The configuration service.
       * @param \Drupal\user\UserDataInterface $user_data
       *   The user data service.
       * @param \Drupal\user\UserStorageInterface $user_storage
       *   The user storage.
       */
      public function __construct(TfaPluginManager $tfa_plugin_manager, ConfigFactoryInterface $config_factory, UserDataInterface $user_data, UserStorageInterface $user_storage) {
        $this->tfaPluginManager = $tfa_plugin_manager;
        $this->tfaSettings = $config_factory->get('tfa.settings');
        $this->userData = $user_data;

        /** @var \Drupal\user\UserInterface $user */
        $user = $user_storage->load(3);
        $this->setUser($user);
      }

    };
  }

  /**
   * @covers ::getUser
   */
  public function testGetUser(): void {
    $fixture = $this->getFixture();
    $this->assertEquals(3, $fixture->getUser()->id());
  }

  /**
   * @covers ::isTfaDisabled
   */
  public function testIsTfaDisabled(): void {
    // Defaults to true with empty mocked services.
    $fixture = $this->getFixture();
    $this->assertTrue($fixture->isTfaDisabled());

    // User has setup TFA.
    $this->userData = $this->createMock(UserDataInterface::class);
    $this->userData->method('get')->with('tfa', 3, 'tfa_user_settings')->willReturn([
      'status' => 1,
      'saved' => FALSE,
      'data' => ['plugins' => ['foo']],
      'validation_skipped' => 1,
    ]);
    $settings = [
      'enabled' => TRUE,
      'default_validation_plugin' => 'foo',
    ];
    $this->configFactory = $this->getConfigFactoryStub(['tfa.settings' => $settings]);
    $fixture = $this->getFixture();
    $this->assertFalse($fixture->isTfaDisabled());

    // Not setup, no required roles matching the user.
    $this->userData = $this->createMock(UserDataInterface::class);
    $this->userData->method('get')->with('tfa', 3, 'tfa_user_settings')->willReturn([
      'status' => 0,
      'saved' => FALSE,
      'data' => ['plugins' => ['foo']],
      'validation_skipped' => 1,
    ]);
    $settings = [
      'enabled' => TRUE,
      'default_validation_plugin' => 'foo',
      'required_roles' => ['foo' => 'foo'],
    ];
    $this->configFactory = $this->getConfigFactoryStub(['tfa.settings' => $settings]);
    $this->user = $this->createMock(UserInterface::class);
    $this->user->method('id')->willReturn(3);
    $this->user->method('getRoles')->willReturn(['bar' => 'bar']);
    $fixture = $this->getFixture();
    $this->assertTrue($fixture->isTfaDisabled());

    // Setup, matching roles.
    $this->userData = $this->createMock(UserDataInterface::class);
    $this->userData->method('get')->with('tfa', 3, 'tfa_user_settings')->willReturn([
      'status' => 1,
      'saved' => FALSE,
      'data' => ['plugins' => ['foo']],
      'validation_skipped' => 1,
    ]);
    $this->user = $this->createMock(UserInterface::class);
    $this->user->method('id')->willReturn(3);
    $this->user->method('getRoles')->willReturn(['foo' => 'foo', 'bar' => 'bar']);
    $fixture = $this->getFixture();
    $this->assertFalse($fixture->isTfaDisabled());
  }

  /**
   * @covers ::isReady
   */
  public function testIsReady(): void {
    // Not ready.
    $settings = [
      'default_validation_plugin' => FALSE,
    ];
    $this->configFactory = $this->getConfigFactoryStub(['tfa.settings' => $settings]);
    $fixture = $this->getFixture();
    $this->assertFalse($fixture->isReady());

    // Is ready.
    $settings = [
      'default_validation_plugin' => 'foo',
    ];
    $this->configFactory = $this->getConfigFactoryStub(['tfa.settings' => $settings]);
    $validator = $this->createMock(TfaValidationInterface::class);
    $validator->method('ready')->willReturn(TRUE);
    $this->tfaPluginManager = $this->createMock(TfaPluginManager::class);
    $this->tfaPluginManager->method('createInstance')->with('foo', ['uid' => 3])->willReturn($validator);
    $this->tfaPluginManager->method('getLoginDefinitions')->willReturn([]);
    $fixture = $this->getFixture();
    $this->assertTrue($fixture->isReady());

    // Plugin set, but not ready.
    $validator = $this->createMock(TfaValidationInterface::class);
    $validator->method('ready')->willReturn(FALSE);
    $this->tfaPluginManager = $this->createMock(TfaPluginManager::class);
    $this->tfaPluginManager->method('createInstance')->with('foo', ['uid' => 3])->willReturn($validator);
    $this->tfaPluginManager->method('getLoginDefinitions')->willReturn([]);
    $fixture = $this->getFixture();
    $this->assertFalse($fixture->isReady());
  }

  /**
   * @covers ::remainingSkips
   */
  public function testRemainingSkips(): void {
    // No allowed skips.
    $settings = [
      'default_validation_plugin' => FALSE,
      'validation_skip' => 0,
    ];
    $this->configFactory = $this->getConfigFactoryStub(['tfa.settings' => $settings]);
    $fixture = $this->getFixture();
    $this->assertFalse($fixture->remainingSkips());

    // 3 allowed skips, user hasn't skipped any.
    $settings['validation_skip'] = 3;
    $this->configFactory = $this->getConfigFactoryStub(['tfa.settings' => $settings]);
    $fixture = $this->getFixture();
    $this->assertEquals(3, $fixture->remainingSkips());

    // 3 allowed skips, user has skipped 2.
    $this->userData = $this->createMock(UserDataInterface::class);
    $this->userData->method('get')->with('tfa', 3, 'tfa_user_settings')->willReturn([
      'status' => 1,
      'saved' => FALSE,
      'data' => ['plugins' => ['foo']],
      'validation_skipped' => 2,
    ]);
    $fixture = $this->getFixture();
    $this->assertEquals(1, $fixture->remainingSkips());

    // User has exceeded attempts, check for 0 return.
    $this->userData = $this->createMock(UserDataInterface::class);
    $this->userData->method('get')->with('tfa', 3, 'tfa_user_settings')->willReturn([
      'status' => 1,
      'saved' => FALSE,
      'data' => ['plugins' => ['foo']],
      'validation_skipped' => 9,
    ]);
    $fixture = $this->getFixture();
    $this->assertEquals(0, $fixture->remainingSkips());
  }

}
