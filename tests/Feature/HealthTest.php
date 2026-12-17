<?php

declare(strict_types=1);

it('answers the health check at /up', function (): void {
    $this->get('/up')->assertOk();
});
