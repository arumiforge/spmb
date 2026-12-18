<?php

declare(strict_types=1);

namespace App\Platform\Settings\Contracts;

/**
 * Settings of the current school (tenant `settings`). Using it without a current school throws.
 */
interface SchoolSettings extends Settings {}
