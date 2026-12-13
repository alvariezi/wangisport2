<?php
return [
 'enabled' => env('WANGISPORT_MIDTRANS_ENABLED', false),
 'signature_secret_key' => env('MIDTRANS_SIGNATURE_SECRET_KEY'),
 'server_key' => env('MIDTRANS_SERVER_KEY'),
 // Sandbox only until settlement/refund and production review are implemented.
 'channels' => ['other_qris','gopay','shopeepay','bca_va','bni_va','bri_va','permata_va'],
];
