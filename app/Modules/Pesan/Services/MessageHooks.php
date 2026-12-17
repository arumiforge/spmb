<?php

declare(strict_types=1);

namespace Modules\Pesan\Services;

use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Models\NotificationTemplateModel;
use Throwable;

/**
 * Automatic WhatsApp messages (D-125, D-158), registered in Config/Events.php:
 * - `registration_created` (RegistrationService::register, after the commit): the active "registration received"
 *   template for that child;
 * - `results_published` (ResultPublisher::announce, after the publication's transaction commits): the active "result
 *   published" template for every child whose result was published.
 *
 * A hook queues only while the Pesan module is on, a provider is connected and the event's template is active.
 * Nothing here ever throws into the registration or the publication: every error is logged and swallowed. The
 * dedupe key per child and event makes a second call harmless.
 */
final class MessageHooks
{
    private static ?MessageQueue $queue = null;

    /**
     * Tests only: the queue the hooks use (null = a new MessageQueue).
     */
    public static function useQueue(?MessageQueue $queue): void
    {
        self::$queue = $queue;
    }

    /**
     * @param array<string, mixed>|null $registration withStudent() row
     */
    public static function registrationCreated(?array $registration = null): void
    {
        try {
            if (! is_array($registration) || ! isset($registration['id'])) {
                return;
            }

            $template = self::template(NotificationTemplateModel::EVENT_REGISTRATION);

            if ($template === null || ($registration['status'] ?? '') === 'cancelled') {
                return;
            }

            self::queue()->queueEvent($template, NotificationTemplateModel::EVENT_REGISTRATION, [$registration]);
        } catch (Throwable $e) {
            log_message('error', 'Pesan: registration_received message for registration {id} not queued: {message}', [
                'id' => is_array($registration) ? ($registration['id'] ?? '?') : '?', 'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param list<int|string> $registrationIds
     */
    public static function resultsPublished(int|string|null $announcementId = null, array $registrationIds = []): void
    {
        try {
            $ids = array_values(array_unique(array_filter(array_map('intval', $registrationIds), static fn (int $id): bool => $id > 0)));

            if ($ids === []) {
                return;
            }

            $template = self::template(NotificationTemplateModel::EVENT_RESULT);

            if ($template === null) {
                return;
            }

            $rows = model(RegistrationModel::class, false)->listing()
                ->whereIn('r.id', $ids)
                ->where('r.status <>', 'cancelled')
                ->orderBy('r.id', 'ASC')
                ->get()
                ->getResultArray();

            self::queue()->queueEvent($template, NotificationTemplateModel::EVENT_RESULT, $rows);
        } catch (Throwable $e) {
            log_message('error', 'Pesan: result_published messages for announcement {id} not queued: {message}', [
                'id' => (string) $announcementId, 'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * The event's active template while the module is on and a provider is connected, else null.
     *
     * @return array<string, mixed>|null
     */
    private static function template(string $event): ?array
    {
        if (! service('modules')->isEnabled('Pesan') || ! Drivers::connected()) {
            return null;
        }

        return model(NotificationTemplateModel::class, false)->activeFor($event);
    }

    private static function queue(): MessageQueue
    {
        return self::$queue ?? new MessageQueue();
    }
}
