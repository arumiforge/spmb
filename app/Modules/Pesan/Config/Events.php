<?php

use CodeIgniter\Events\Events;
use Modules\Pesan\Services\MessageHooks;

/**
 * Automatic WhatsApp messages (D-125, D-158). Module Events.php files are discovered by CodeIgniter
 * (Config\Modules::$aliases 'events'); the listeners themselves check that the module is on.
 */
Events::on('registration_created', [MessageHooks::class, 'registrationCreated']);
Events::on('results_published', [MessageHooks::class, 'resultsPublished']);
