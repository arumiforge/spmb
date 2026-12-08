<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Controllers\Admin\Concerns;

use App\Libraries\Locales;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Model;
use DateTimeImmutable;

/**
 * Helpers shared by the registration settings pages (overhaul stage 4): breadcrumbs, the website
 * languages that take translations, redirects with field errors and the conversion between
 * datetime-local values and DATETIME columns (WIB, the app time zone).
 */
trait SettingsPage
{
    /**
     * @return list<array{label: string, url?: string}>
     */
    protected function breadcrumbs(string $label): array
    {
        return [
            ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
            ['label' => 'Pengaturan'],
            ['label' => $label],
        ];
    }

    /**
     * Website languages besides Indonesian that are switched on (their translation fields show).
     *
     * @return list<string>
     */
    protected function translationLocales(): array
    {
        return array_values(array_diff(Locales::enabled(), [Locales::DEFAULT]));
    }

    /**
     * @param array<string, string> $errors field => message
     */
    protected function backWithErrors(array $errors): RedirectResponse
    {
        return redirect()->back()->withInput()->with('errors', $errors);
    }

    /**
     * Trimmed text, or null when empty.
     */
    protected function text(string $key): ?string
    {
        $value = trim(str_replace("\r\n", "\n", (string) $this->request->getPost($key)));

        return $value === '' ? null : $value;
    }

    protected function flag(string $key): int
    {
        return in_array($this->request->getPost($key), ['1', 'true', 'on', 1, true], true) ? 1 : 0;
    }

    /**
     * "2027-01-10T08:00" → "2027-01-10 08:00:00" ($endOfMinute: "…:59", so a wave closing at 23:59 takes
     * registrations until the minute ends); '' when empty, null when not a date and time.
     */
    protected static function fromDateTimeLocal(?string $value, bool $endOfMinute = false): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        $time = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', substr($value, 0, 16));

        if ($time === false || $time->format('Y-m-d\TH:i') !== substr($value, 0, 16)) {
            return null;
        }

        return $time->format('Y-m-d H:i') . ($endOfMinute ? ':59' : ':00');
    }

    /**
     * DATETIME column → datetime-local value ("2027-01-10T08:00"); '' when empty.
     */
    protected static function toDateTimeLocal(?string $value): string
    {
        return $value === null || $value === '' ? '' : str_replace(' ', 'T', substr($value, 0, 16));
    }

    /**
     * "10 Januari 2027, 08.00 WIB" (tanggal_indo); '' when empty.
     */
    protected static function displayDateTime(?string $value): string
    {
        return $value === null || $value === '' ? '' : tanggal_indo($value, true);
    }

    /**
     * "10 Januari 2027"; '' when empty.
     */
    protected static function displayDate(?string $value): string
    {
        return $value === null || $value === '' ? '' : tanggal_indo($value);
    }

    /**
     * Moves row $id one place up or down among $rows (already in display order) and numbers the
     * sort_order of the list 1, 2, 3… Changes go through the model (audited). False when it cannot move.
     *
     * @param list<array<string, mixed>> $rows
     */
    protected function moveRow(Model $model, array $rows, int $id, string $direction): bool
    {
        $ids   = array_map(static fn (array $row): int => (int) $row['id'], $rows);
        $index = array_search($id, $ids, true);
        $other = $index === false ? false : ($direction === 'up' ? $index - 1 : ($direction === 'down' ? $index + 1 : false));

        if ($other === false || $other < 0 || $other >= count($ids)) {
            return false;
        }

        [$ids[$index], $ids[$other]] = [$ids[$other], $ids[$index]];
        $orders                      = array_column($rows, 'sort_order', 'id');

        foreach ($ids as $position => $rowId) {
            if ((int) $orders[$rowId] !== $position + 1) {
                $model->update($rowId, ['sort_order' => $position + 1]);
            }
        }

        return true;
    }
}
