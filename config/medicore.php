<?php

return [
    'public_registration' => (bool) env('MEDICORE_PUBLIC_REGISTRATION', false),
    'invitation_expiry_days' => (int) env('MEDICORE_INVITATION_EXPIRY_DAYS', 7),
];
