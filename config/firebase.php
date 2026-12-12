<?php

// config/firebase.php
declare(strict_types=1);

return [
    // Firebase credentials file path. Absolute, relative to the project root,
    // or relative to storage/ (e.g. app/private/firebase_credentials.json).
    'credentials' => env('FIREBASE_CREDENTIALS', 'app/private/firebase_credentials.json'),
];
