<?php

declare(strict_types=1);

namespace Drupal\Tests\tfa\Unit\Plugin\ECA;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Entity\EntityTypeBundleInfoInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\eca\EcaState;
use Drupal\eca\Token\TokenInterface;
use Drupal\Tests\UnitTestCase;
use Drupal\tfa\Plugin\ECA\Condition\TfaUserStatus;
use Drupal\tfa\TfaLoginContext;
use Drupal\tfa\TfaLoginContextFactory;
use Drupal\user\UserInterface;
use Drupal\user\UserStorageInterface;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @covers \Drupal\tfa\Plugin\ECA\Condition\TfaUserStatus
 *
 * @group tfa
 */
class TfaUserStatusConditionTest extends UnitTestCase {

  /**
   * Mock UserEntity for uid 3.
   *
   * phpcs:ignore Drupal.Commenting.VariableComment.IncorrectVarType,Drupal.Commenting.DocComment.SpacingBeforeTags
   * @var (UserInterface&MockObject)|null
   */
  protected $userMock;

  /**
   * Mock loginContext.
   *
   * @var \Drupal\tfa\TfaLoginContext&\PHPUnit\Framework\MockObject\MockObject
   */
  protected TfaLoginContext&MockObject $loginContextMock;

  /**
   * Plugin Configuration settings.
   *
   * @var array
   */
  protected array $pluginConfiguration = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Stub out default mocked services. These can be overridden prior to
    // calling ::getFixture().
    $this->userMock = $this->createMock(UserInterface::class);
    $this->loginContextMock = $this->createMock(TfaLoginContext::class);

  }

  /**
   * Helper method to construct the test fixture.
   *
   * @return \Drupal\tfa\Plugin\ECA\Condition\TfaUserStatus
   *   User condition status plugin.
   */
  protected function getFixture(): TfaUserStatus {

    // ECA forces a ::create() using the container.
    $container = new ContainerBuilder();

    // Mock our services.
    $login_context_factory_mock = $this->createMock(TfaLoginContextFactory::class);
    $login_context_factory_mock->method('createContextFromUser')
      ->with($this->userMock)
      ->willReturn($this->loginContextMock);
    $container->set('tfa.login_context_factory', $login_context_factory_mock);

    // Mock all the services required by ECA ConditionBase.
    $user_storage_mock = $this->createMock(UserStorageInterface::class);
    $user_storage_mock->method('load')
      ->with('3')
      ->willReturnReference($this->userMock);

    $entity_type_manager_mock = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager_mock->method('getStorage')
      ->with('user')
      ->willReturn($user_storage_mock);
    $container->set('entity_type.manager', $entity_type_manager_mock);

    $entity_type_bundle_info_mock = $this->createMock(EntityTypeBundleInfoInterface::class);
    $container->set('entity_type.bundle.info', $entity_type_bundle_info_mock);

    $request_stack_mock = $this->createMock(RequestStack::class);
    $container->set('request_stack', $request_stack_mock);

    $eca_token_mock = $this->createMock(TokenInterface::class);
    $container->set('eca.token_services', $eca_token_mock);

    $current_user_mock = $this->createMock(AccountProxyInterface::class);
    $current_user_mock->method('id')->willReturn('3');
    $container->set('current_user', $current_user_mock);

    $time_mock = $this->createMock(TimeInterface::class);
    $container->set('datetime.time', $time_mock);

    $eca_state_mock = $this->createMock(EcaState::class);
    $container->set('eca.state', $eca_state_mock);

    return TfaUserStatus::create($container, $this->pluginConfiguration, 'tfa_user_status', []);
  }

  /**
   * Tests the evaluate() method.
   *
   * @param bool $expected_result
   *   Expected Result.
   * @param callable|null $setup
   *   Function to help setup test. Provided $this as first argument.
   *
   * @dataProvider providerTestConditionResult
   */
  public function testConditionResult(bool $expected_result, ?callable $setup = NULL): void {

    if ($setup !== NULL) {
      $setup($this);
    }
    $this->loginContextMock->method('isReady')->willReturn(TRUE);
    $plugin = $this->getFixture();
    $this->assertSame($expected_result, $plugin->evaluate());
  }

  /**
   * Provider for testConditionResult().
   */
  public function providerTestConditionResult(): \Generator {

    yield 'User has TFA Ready' => [
      'expected_result' => TRUE,
      'setup' => function (self $context) {
        $context->loginContextMock->method('isReady')->willReturn(TRUE);
      },
    ];

    yield 'User does not have TFA Ready' => [
      'expected_result' => FALSE,
      'setup' => function (self $context) {
        $context->loginContextMock->method('isReady')->willReturn(FALSE);
      },
    ];

    yield 'User does not exist' => [
      'expected_result' => FALSE,
      'setup' => function (self $context) {
        $context->userMock = NULL;
      },
    ];

    yield 'User has TFA Ready Negated' => [
      'expected_result' => FALSE,
      'setup' => function (self $context) {
        $context->loginContextMock->method('isReady')->willReturn(TRUE);
        $context->pluginConfiguration['negate'] = TRUE;
      },
    ];
  }

}
