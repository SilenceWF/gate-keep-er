<?php

return [
    // Email + password login. Meant for first setup and testing; production normally uses Microsoft SSO.
    'local_auth' => (bool) env('ENABLE_LOCAL_AUTH', false),
];
