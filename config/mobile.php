<?php
// config/mobile.php
declare(strict_types=1);
return [
// Key sent by the Flutter app in the X-App-Key header. No default on purpose.
'app_key' => env('MOBILE_APP_KEY'),
// The only account allowed into the Filament admin panel.
'admin_email' => env('ADMIN_EMAIL'),
// FCM topic that every registered device is subscribed to.
'topic' => 'all_devices',
];