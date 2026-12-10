<?php
declare(strict_types=1);

namespace Crm\ScenariosModule\Scenarios\TriggerHandlers;

use Crm\ApplicationModule\Models\Scenario\SkipTriggerException;
use Crm\ApplicationModule\Models\Scenario\TriggerData;
use Crm\ApplicationModule\Models\Scenario\TriggerHandlerInterface;
use Crm\UsersModule\Repositories\LoginAttemptsRepository;
use Exception;

class UserSignedInTriggerHandler implements TriggerHandlerInterface
{
    private const array NEW_SIGN_IN_STATUSES = [
        LoginAttemptsRepository::STATUS_OK,
        LoginAttemptsRepository::STATUS_API_OK,
    ];

    public function getName(): string
    {
        return 'User signed in';
    }

    public function getKey(): string
    {
        return 'user_sign_in';
    }

    public function getEventType(): string
    {
        return 'login-attempt';
    }

    public function getOutputParams(): array
    {
        return ['user_id', 'source'];
    }

    public function handleEvent(array $data): TriggerData
    {
        if (!isset($data['status'])) {
            throw new Exception("'status' is missing");
        }

        if (!in_array($data['status'], self::NEW_SIGN_IN_STATUSES, true)) {
            throw new SkipTriggerException();
        }

        if (!isset($data['user_id'])) {
            throw new Exception("'user_id' is missing");
        }

        return new TriggerData($data['user_id'], [
            'user_id' => $data['user_id'],
            'source' => $data['source'] ?? null,
        ]);
    }
}
