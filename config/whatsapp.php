<?php

return [
      // Driver aktif: 'cloud_api', 'waha', atau 'disabled'
      'driver' => env('WA_DRIVER', 'disabled'),

      // Nomor WA bisnis warung dalam format internasional tanpa '+' (contoh: 6281234567890)
      'business_number' => env('WA_BUSINESS_NUMBER', ''),

      'cloud_api' => [
            'phone_number_id' => env('WA_CLOUD_PHONE_NUMBER_ID', ''),
            'access_token' => env('WA_CLOUD_ACCESS_TOKEN', ''),
            'verify_token' => env('WA_CLOUD_VERIFY_TOKEN', ''),
            'app_secret' => env('WA_CLOUD_APP_SECRET', ''),
            'graph_version' => env('WA_CLOUD_GRAPH_VERSION', 'v21.0'),
      ],

      'waha' => [
            'base_url' => rtrim((string) env('WA_WAHA_BASE_URL', 'http://127.0.0.1:3000'), '/'),
            'session' => env('WA_WAHA_SESSION', 'default'),
            'api_key' => env('WA_WAHA_API_KEY', ''),
            'webhook_secret' => env('WA_WAHA_WEBHOOK_SECRET', ''),
      ],

      // Aturan Reverse OTP & Batas Guest
      'otp_ttl_minutes' => (int) env('WA_OTP_TTL_MINUTES', 15),
      'circuit_breaker_cooldown_seconds' => (int) env('WA_CIRCUIT_COOLDOWN', 300),
      'unverified_max_cod_amount' => (float) env('WA_UNVERIFIED_MAX_COD', 100000),
      'unverified_max_active_orders' => (int) env('WA_UNVERIFIED_MAX_ACTIVE_ORDERS', 1),

      // Aturan tenggang waktu pesanan COD (menit setelah akhir slot jam ambil)
      'cod_grace_warning_minutes' => (int) env('COD_GRACE_WARNING_MINUTES', 60),
      'cod_auto_cancel_minutes' => (int) env('COD_AUTO_CANCEL_MINUTES', 180),

      // Retensi data pribadi (UU PDP) dalam hari
      'pdp_retention_days' => (int) env('PDP_RETENTION_DAYS', 365),
];