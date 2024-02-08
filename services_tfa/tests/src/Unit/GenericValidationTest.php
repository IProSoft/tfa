<?php

namespace Drupal\Tests\tfa\Unit;

use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\services_tfa\Plugin\ServiceDefinition\GenericValidation;
use Drupal\Tests\UnitTestCase;
use Drupal\tfa\TfaValidationPluginManager;
use Drupal\tfa_test_plugins\Plugin\TfaValidation\TfaTestValidationPlugin;
use Drupal\user\UserDataInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Serializer\SerializerInterface;

/**
 * @coversDefaultClass \Drupal\services_tfa\Plugin\ServiceDefinition\GenericValidation
 *
 * @group tfa
 * @group services_tfa
 */
class GenericValidationTest extends UnitTestCase {

  /**
   * Tfa settings.
   *
   * @var array
   */
  protected $tfaSettings;

  /**
   * Validation plugin manager.
   *
   * @var \Drupal\tfa\TfaValidationPluginManager&\PHPUnit\Framework\MockObject\MockObject
   */
  protected $tfaValidationManagerMock;

  /**
   * User data service.
   *
   * @var \Drupal\user\UserDataInterface&\PHPUnit\Framework\MockObject\MockObject
   */
  protected $userDataMock;

  /**
   * Validation plugin mock.
   *
   * @var \Drupal\tfa\Plugin\TfaValidationInterface&\PHPUnit\Framework\MockObject\MockObject
   */
  protected $validationPluginMock;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    // Setup default mocked services. These can be overridden by
    // re-instantiating them as needed prior to calling ::getFixture().
    $this->userDataMock = $this->createMock(UserDataInterface::class);
    $this->tfaValidationManagerMock = $this->createMock(TfaValidationPluginManager::class);
    $this->tfaSettings = [];
    $this->configFactory =
    $this->validationPluginMock = $this->getMockBuilder(TfaTestValidationPlugin::class)
      ->disableOriginalConstructor()
      ->disableOriginalClone()
      ->disableArgumentCloning()
      ->addMethods(['validateRequest', 'isAlreadyAccepted'])
      ->getMock();
    $this->tfaValidationManagerMock->method('createInstance')->willReturn($this->validationPluginMock);

  }

  /**
   * Helper method to instantiate the test fixture.
   *
   * @return \Drupal\services_tfa\Plugin\ServiceDefinition\GenericValidation
   *   TFA GenericValidation services plugin.
   */
  protected function getFixture() {
    $lock_mock = $this->createMock(LockBackendInterface::class);
    $config_factory = $this->getConfigFactoryStub(['tfa.settings' => $this->tfaSettings]);
    return new GenericValidation([], 'tfa_login', [], $this->userDataMock, $this->tfaValidationManagerMock, $lock_mock, $config_factory);
  }

  /**
   * Ensure that plugins not enabled by Admin are prohibited.
   */
  public function testAdminDisabledPlugin() {
    $this->validationPluginMock->method('validateRequest')->willReturn(TRUE);
    $this->validationPluginMock->method('isAlreadyAccepted')->willReturn(FALSE);
    $this->tfaSettings = [
      'allowed_validation_plugins' => ['tfa_test_plugins_validation' => 'tfa_test_plugins_validation'],
    ];

    $plugin = $this->getFixture();
    $request_options = [
      'id' => 3,
      'code' => '12345',
      'plugin_id' => 'invalid_plugin',
    ];
    $request = new Request($request_options);
    $route_match = $this->createMock(RouteMatchInterface::class);
    $serializer_mock = $this->createMock(SerializerInterface::class);
    $this->expectException(AccessDeniedHttpException::class);
    $plugin->processRequest($request, $route_match, $serializer_mock);
    $this->fail('AccessDeniedHttpException not thrown');
  }

}
