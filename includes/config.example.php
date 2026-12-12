<?php
/**
 * BEACON — database settings.
 * Copy this file to includes/config.php and enter the password you gave
 * beacon_app (see database/5_roles.sql). config.php is never uploaded to GitHub.
 *
 * Two servers (high availability): list both, e.g.
 *   'db_host' => 'localhost,localhost', 'db_port' => '5432,5433'
 * BEACON then connects to whichever one is the primary.
 */
return [
    'db_host'     => 'localhost',
    'db_port'     => '5432',
    'db_name'     => 'beacon',
    'db_user'     => 'beacon_app',
    'db_password' => '194600',
];
