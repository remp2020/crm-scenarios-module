<?php

namespace Crm\ScenariosModule\Events;

use Crm\ApplicationModule\Hermes\HermesMessage;
use Crm\ScenariosModule\Models\CalendarInterval;
use Crm\ScenariosModule\Repositories\JobsRepository;
use DateTimeInterface;
use Nette\Utils\DateTime;
use Tomaj\Hermes\MessageInterface;

class FinishWaitEventHandler extends ScenariosJobsHandler
{
    public const HERMES_MESSAGE_CODE = 'scenarios-finish-wait';

    public function handle(MessageInterface $message): bool
    {
        $job = $this->getJob($message);

        if ($job->state !== JobsRepository::STATE_STARTED) {
            $this->jobError($job, "job in invalid state (expected '" . JobsRepository::STATE_STARTED . "', given '{$job->state}'");
            return true;
        }

        $element = $job->ref('scenarios_elements', 'element_id');
        if (!$element) {
            $this->jobError($job, 'no associated element');
            return true;
        }

        $this->jobsRepository->finishJob($job);
        return true;
    }

    public static function createHermesMessage($jobId, int $minutesDelay)
    {
        $executeAt = (float) self::waitUntil(new DateTime(), $minutesDelay)->getTimestamp();
        return new HermesMessage(self::HERMES_MESSAGE_CODE, ['job_id' => $jobId], null, null, $executeAt);
    }

    public static function waitUntil(DateTimeInterface $startedAt, int $minutes): DateTime
    {
        return DateTime::from($startedAt)->add(CalendarInterval::fromMinutes($minutes));
    }
}
