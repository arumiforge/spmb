<?php

declare(strict_types=1);

namespace App\Central\Billing\Reminders;

use App\Auth\Roles\SchoolRole;
use App\Central\Models\Domain;
use App\Central\Models\School;
use App\Models\User;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Contracts\Database\Eloquent\Builder;

/**
 * Who hears about one school's subscription (D-234): the school's active Super Admin accounts with an email (read in
 * that school's own database), the school's email and WhatsApp number (`school.identity.*`), its name, and the link
 * to its Langganan page on its primary domain. Read with the school current only for that moment; the previously
 * current school (or none) comes back afterwards.
 */
final readonly class ReminderRecipients
{
    /**
     * @param  array<string, string>  $emails  address (lower case) => name ('' for the school's own address)
     */
    public function __construct(
        public string $schoolName,
        public array $emails,
        public ?string $whatsapp,
        public ?string $url,
    ) {}

    public static function for(School $school): self
    {
        /** @var array{0: string, 1: array<string, string>, 2: string|null} $read */
        $read = $school->execute(static function () use ($school): array {
            $settings = resolve(SchoolSettings::class);
            $emails = [];

            $admins = User::query()
                ->whereNull('deactivated_at')
                ->whereNull('support_platform_user_id')
                ->whereNotNull('email')
                ->whereHas('roles', static function (Builder $query): void {
                    $query->where('name', SchoolRole::SuperAdmin->value);
                })
                ->orderBy('id')
                ->get(['id', 'name', 'email']);

            foreach ($admins as $admin) {
                $emails[mb_strtolower((string) $admin->email)] = $admin->name;
            }

            $own = self::text($settings->get('school.identity.email'));

            if ($own !== null && ! array_key_exists(mb_strtolower($own), $emails)) {
                $emails[mb_strtolower($own)] = '';
            }

            return [
                self::text($settings->get('school.identity.name')) ?? $school->name,
                $emails,
                self::text($settings->get('school.identity.whatsapp')),
            ];
        });

        $host = $school->domains()->where('is_primary', true)->value('host');

        return new self($read[0], $read[1], $read[2], is_string($host) ? self::langgananUrl($host) : null);
    }

    /**
     * The school's Langganan page, with the scheme of APP_URL (https unless the app runs on http).
     */
    public static function langgananUrl(string $host): string
    {
        $scheme = parse_url(config()->string('app.url', ''), PHP_URL_SCHEME);

        return (is_string($scheme) && $scheme !== '' ? $scheme : 'https').'://'.Domain::normalizeHost($host).'/langganan';
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && mb_trim($value) !== '' ? mb_trim($value) : null;
    }
}
