<?php

namespace Drupal\Tests\tfa\Unit;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Component\Plugin\Exception\PluginException;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Tests\UnitTestCase;
use Drupal\tfa\Plugin\TfaLoginInterface;
use Drupal\tfa\Plugin\TfaValidationInterface;
use Drupal\tfa\TfaLoginContext;
use Drupal\tfa\TfaPluginManager;
use Drupal\user\UserDataInterface;
use Drupal\user\UserInterface;

/**
 * @coversDefaultClass \Drupal\tfa\TfaLoginContext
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
    $this->user->method('id')->willReturn("3");

    $this->userData = $this->createMock(UserDataInterface::class);
  }

  /**
   * Helper method to instantiate the test fixture.
   *
   * @return \Drupal\tfa\TfaLoginContext
   *   TFA context.
   */
  protected function getFixture(): TfaLoginContext {
    // Use simple anonymous class to add the TfaLoginContextTrait.
    return new TfaLoginContext($this->user, $this->tfaPluginManager, $this->configFactory, $this->userData);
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

    // Exception creating plugin.
    $this->tfaPluginManager = $this->createMock(TfaPluginManager::class);
    $this->tfaPluginManager->method('createInstance')->with('foo', ['uid' => 3])->willReturn($this->throwException(new PluginException()));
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

  /**
   * @covers ::hasSkipped
   */
  public function testHasSkipped(): void {
    $time_mock = $this->createMock(TimeInterface::class);
    $time_mock->method('getRequestTime')->willReturn('1600000000');
    $container = new ContainerBuilder();
    $container->set('datetime.time', $time_mock);
    \Drupal::setContainer($container);

    // Test Null..
    $this->userData = $this->createMock(UserDataInterface::class);
    $this->userData->method('get')->with('tfa', 3, 'tfa_user_settings')->willReturn(NULL);
    $this->userData
      ->expects($this->once())->method('set')
      ->with(
        'tfa',
        $this->identicalTo(3),
        'tfa_user_settings',
        [
          'saved' => '1600000000',
          'status' => 1,
          'data' => [
            'plugins' => [],
            'sms' => FALSE,
          ],
          'validation_skipped' => 1,
        ]
      );
    $fixture = $this->getFixture();
    $fixture->hasSkipped();

    // Test with 1 skip already present.
    $this->userData = $this->createMock(UserDataInterface::class);
    $this->userData->method('get')->with('tfa', 3, 'tfa_user_settings')->willReturn([
      'status' => 1,
      'saved' => FALSE,
      'data' => [],
      'validation_skipped' => 1,
    ]);
    $this->userData
      ->expects($this->once())->method('set')
      ->with(
        'tfa',
        $this->identicalTo(3),
        'tfa_user_settings',
        [
          'saved' => '1600000000',
          'status' => 1,
          'data' => [
            'plugins' => [],
            'sms' => FALSE,
          ],
          'validation_skipped' => 2,
        ]
      );
    $fixture = $this->getFixture();
    $fixture->hasSkipped();
  }

  /**
   * @covers ::pluginAllowsLogin
   */
  public function testPluginAllowsLogin(): void {
    // No enabled login plugins.
    $this->tfaPluginManager = $this->createMock(TfaPluginManager::class);
    $this->tfaPluginManager->method('getLoginDefinitions')->willReturn([]);
    $fixture = $this->getFixture();
    $this->assertFalse($fixture->pluginAllowsLogin());

    // Plugin allows login.
    $validator = $this->createMock(TfaLoginInterface::class);
    $validator->method('loginAllowed')->willReturn(TRUE);
    $this->tfaPluginManager = $this->createMock(TfaPluginManager::class);
    $this->tfaPluginManager->method('createInstance')->with('foo', ['uid' => 3])->willReturn($validator);
    $this->tfaPluginManager->method('getLoginDefinitions')->willReturn(['foo' => 'foo']);
    $fixture = $this->getFixture();
    $this->assertTrue($fixture->pluginAllowsLogin());

    // Plugin does not allow login.
    $validator = $this->createMock(TfaLogiNInterface::class);
    $validator->method('loginAllowed')->willReturn(FALSE);
    $this->tfaPluginManager = $this->createMock(TfaPluginManager::class);
    $this->tfaPluginManager->method('createInstance')->with('foo', ['uid' => 3])->willReturn($validator);
    $this->tfaPluginManager->method('getLoginDefinitions')->willReturn(['foo' => 'foo']);
    $fixture = $this->getFixture();
    $this->assertFalse($fixture->pluginAllowsLogin());

    // Exception during login.
    $this->tfaPluginManager->method('createInstance')->with('foo', ['uid' => 3])->willReturn($this->throwException(new PluginException()));
    $this->tfaPluginManager->method('getLoginDefinitions')->willReturn(['foo' => 'foo']);
    $fixture = $this->getFixture();
    $this->assertFalse($fixture->pluginAllowsLogin());
  }

}
