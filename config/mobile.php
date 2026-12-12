<?php
// config/mobile.php
declare(strict_types=1);
return [
// Key sent by the Flutter app in the X-App-Key header. No default on purpose.
'app_key' => env('MOBILE_APP_KEY'),
// The only account allowed into the Filament admin panel.
'admin_email' => env('ADMIN_EMAIL'),
// Admin credentials for the seeder only, not used anywhere else.
'admin_password' => env('ADMIN_PASSWORD'),
// FCM topic that every registered device is subscribed to.
'topic' => 'all_devices',
];