<?php
 //paypal configuration

// api 
define('PAYPAL_CLIENT_ID', 'YOUR_CLIENT_ID');
define('PAYPAL_CLIENT_SECRET', 'YOUR_CLIENT_SECRET');

// sandbox
define('PAYPAL_ENVIRONMENT', 'sandbox');

// currency
define('PAYPAL_CURRENCY', 'GBP');

// url (for live launch)
define('PAYPAL_SUCCESS_URL', '');
define('PAYPAL_CANCEL_URL', '');
define('PAYPAL_WEBHOOK_URL', '');

// webhook
define('PAYPAL_WEBHOOK_ID', 'MY_WEBHOOK_ID');

// logging
define('PAYPAL_LOG_ENABLED', true);
define('PAYPAL_LOG_FILE', __DIR__ . '/../logs/paypal.log');

// this is  a sim of paypal for if website was live