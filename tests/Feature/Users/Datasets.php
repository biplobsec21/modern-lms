<?php

declare(strict_types=1);

/**
 * Ways an account can be more than one organization's to recover (ACC-03).
 * shareBeyondOrganization() in Support.php sets each one up.
 */
dataset('accounts shared beyond the organization', [
    'member of another organization',
    'suspended member of another organization',
    'invited to another organization',
    'platform staff',
]);
