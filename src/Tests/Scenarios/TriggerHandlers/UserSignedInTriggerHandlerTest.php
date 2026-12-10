<?php
declare(strict_types=1);

namespace Crm\ScenariosModule\Tests\Scenarios\TriggerHandlers;

use Crm\ApplicationModule\Models\Scenario\SkipTriggerException;
use Crm\ScenariosModule\Scenarios\TriggerHandlers\UserSignedInTriggerHandler;
use Crm\ScenariosModule\Tests\BaseTestCase;
use Crm\UsersModule\Repositories\LoginAttemptsRepository;
use Exception;
use PHPUnit\Framework\Attributes\DataProvider;

class UserSignedInTriggerHandlerTest extends BaseTestCase
{
    public function testKey(): void
    {
        /** @var UserSignedInTriggerHandler $handler */
        $handler = $this->inject(UserSignedInTriggerHandler::class);
        $this->assertSame('user_sign_in', $handler->getKey());
    }

    public function testEventType(): void
    {
        /** @var UserSignedInTriggerHandler $handler */
        $handler = $this->inject(UserSignedInTriggerHandler::class);
        $this->assertSame('login-attempt', $handler->getEventType());
    }

    public static function signInStatusesDataProvider(): array
    {
        return [
            [LoginAttemptsRepository::STATUS_OK],
            [LoginAttemptsRepository::STATUS_API_OK],
        ];
    }

    #[DataProvider('signInStatusesDataProvider')]
    public function testHandleEvent(string $status): void
    {
        /** @var UserSignedInTriggerHandler $handler */
        $handler = $this->inject(UserSignedInTriggerHandler::class);
        $triggerData = $handler->handleEvent([
            'status' => $status,
            'source' => 'api+dennikn_app',
            'date' => 1762866000,
            'browser_id' => 'browser_id',
            'user_id' => 1,
        ]);

        $this->assertSame(1, $triggerData->userId);
        $this->assertSame(array_keys($triggerData->payload), $handler->getOutputParams());
        $this->assertSame([
            'user_id' => 1,
            'source' => 'api+dennikn_app',
        ], $triggerData->payload);
    }

    public static function skippedStatusesDataProvider(): array
    {
        return [
            'autologin' => [LoginAttemptsRepository::STATUS_ACCESS_TOKEN_OK],
            'autologin_token' => [LoginAttemptsRepository::STATUS_TOKEN_OK],
            'login_after_sign_up' => [LoginAttemptsRepository::STATUS_LOGIN_AFTER_SIGN_UP],
            'wrong_pass' => [LoginAttemptsRepository::STATUS_WRONG_PASS],
            'not_found_email' => [LoginAttemptsRepository::STATUS_NOT_FOUND_EMAIL],
            'inactive_user' => [LoginAttemptsRepository::STATUS_INACTIVE_USER],
        ];
    }

    #[DataProvider('skippedStatusesDataProvider')]
    public function testHandleEventSkippedStatus(string $status): void
    {
        $this->expectException(SkipTriggerException::class);

        /** @var UserSignedInTriggerHandler $handler */
        $handler = $this->inject(UserSignedInTriggerHandler::class);
        $handler->handleEvent([
            'status' => $status,
            'source' => 'web',
            'user_id' => 1,
        ]);
    }

    public function testHandleEventMissingStatus(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("'status' is missing");

        /** @var UserSignedInTriggerHandler $handler */
        $handler = $this->inject(UserSignedInTriggerHandler::class);
        $handler->handleEvent([
            'source' => 'web',
            'user_id' => 1,
        ]);
    }

    public function testHandleEventMissingUserId(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("'user_id' is missing");

        /** @var UserSignedInTriggerHandler $handler */
        $handler = $this->inject(UserSignedInTriggerHandler::class);
        $handler->handleEvent([
            'status' => LoginAttemptsRepository::STATUS_OK,
            'source' => 'web',
            'user_id' => null,
        ]);
    }
}
