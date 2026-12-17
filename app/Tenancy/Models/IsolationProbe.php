<?php

declare(strict_types=1);

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/**
 * A row in the school database written by the isolation suite (tests/Isolation). Holds no real data.
 *
 * @property int $id
 * @property string $label
 */
#[Connection('tenant')]
#[Fillable(['label'])]
#[WithoutTimestamps]
final class IsolationProbe extends Model {}
