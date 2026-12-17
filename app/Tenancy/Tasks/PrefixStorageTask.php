<?php

declare(strict_types=1);

namespace App\Tenancy\Tasks;

use App\Central\Models\School;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;

/**
 * Roots the `school` disk at `schools/<school uuid>/` (rewrite plan §2.5). Without a current school the disk
 * points at an empty placeholder folder (`filesystems.disks.school.root`), never at the parent of all schools.
 */
final readonly class PrefixStorageTask implements SwitchTenantTask
{
    public const string DISK = 'school';

    private string $placeholderRoot;

    public function __construct()
    {
        $root = config('filesystems.disks.'.self::DISK.'.root');
        $this->placeholderRoot = is_string($root) ? $root : '';
    }

    public function makeCurrent(IsTenant $tenant): void
    {
        if (! $tenant instanceof School) {
            throw new InvalidArgumentException('Expected a '.School::class.'.');
        }

        $this->setRoot(self::schoolRoot($tenant->id));
    }

    public function forgetCurrent(): void
    {
        $this->setRoot($this->placeholderRoot);
    }

    public static function schoolRoot(string $schoolId): string
    {
        $base = config('filesystems.disks.'.self::DISK.'.schools_root');

        return rtrim(is_string($base) ? $base : '', '/').'/'.$schoolId;
    }

    private function setRoot(string $root): void
    {
        config(['filesystems.disks.'.self::DISK.'.root' => $root]);

        Storage::forgetDisk(self::DISK);
    }
}
