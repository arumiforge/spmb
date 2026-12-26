<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Support;

use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimits;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Daily limits of AI answers (D-110, D-279): per visitor (`asisten.visitor_daily_limit`) and per school (the plan). An
 * answer is reserved before the AI is asked, in one conditional upsert per row, so parallel questions cannot pass the
 * limit; a failed AI call gives it back.
 */
final readonly class UsageLimiter
{
    /** Row of the whole school; never a visitor key (those are hexadecimal). */
    public const string SITE = '_site';

    public const string BY_VISITOR = 'visitor';

    public const string BY_SCHOOL = 'school';

    public function __construct(private PlanLimits $limits, private SchoolSettings $settings) {}

    /** Null when reserved, else which limit is reached. */
    public function reserve(string $visitor, string $date): ?string
    {
        $connection = DB::connection('tenant');
        $connection->beginTransaction();

        try {
            // School row last: it is shared by everyone, so its lock is held as short as possible.
            $refused = match (false) {
                $this->add($visitor, $date, $this->visitorLimit()) => self::BY_VISITOR,
                $this->add(self::SITE, $date, $this->schoolLimit()) => self::BY_SCHOOL,
                default => null,
            };
        } catch (Throwable $exception) {
            $connection->rollBack();

            throw $exception;
        }

        $refused === null ? $connection->commit() : $connection->rollBack();

        return $refused;
    }

    public function refund(string $visitor, string $date): void
    {
        DB::connection('tenant')->table('asisten_usage')
            ->where('date', $date)->whereIn('visitor', [$visitor, self::SITE])->where('ai_count', '>', 0)
            ->decrement('ai_count');
    }

    public function visitorLimit(): int
    {
        $limit = $this->settings->get('asisten.visitor_daily_limit');

        return is_int($limit) ? max(0, $limit) : 10;
    }

    /** Null: the plan has no limit. */
    public function schoolLimit(): ?int
    {
        $limit = $this->limits->limit(PlanLimitKey::AiAnswersPerDay);

        return is_numeric($limit) ? max(0, (int) $limit) : null;
    }

    public function usedToday(string $date): int
    {
        $count = DB::connection('tenant')->table('asisten_usage')->where('date', $date)->where('visitor', self::SITE)->value('ai_count');

        return is_numeric($count) ? (int) $count : 0;
    }

    private function add(string $visitor, string $date, ?int $limit): bool
    {
        if ($limit === 0) {
            return false;
        }

        return DB::connection('tenant')->affectingStatement(
            'INSERT INTO asisten_usage (date, visitor, ai_count) VALUES (?, ?, 1)
             ON CONFLICT (date, visitor) DO UPDATE SET ai_count = asisten_usage.ai_count + 1
             WHERE asisten_usage.ai_count < ?',
            [$date, $visitor, $limit ?? PHP_INT_MAX],
        ) > 0;
    }
}
