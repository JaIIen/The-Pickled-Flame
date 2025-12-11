<?php
// stripe API config
// to be filled with API keys
define('STRIPE_PUBLISHABLE_KEY', 'pk_test');
define('STRIPE_SECRET_KEY', 'sk_test');

// environment setting
define('STRIPE_ENVIRONMENT', 'test'); // would go live


// webhook for handling events
define('STRIPE_WEBHOOK_SECRET', 'whsec');

// currency settings
define('STRIPE_CURRENCY', 'gbp');
define('STRIPE_CURRENCY_SYMBOL', '£');


// error logs
error_reporting(E_ALL);
ini_set('display_errors', 1);

// logging config
define('STRIPE_LOG_FILE', __DIR__ . '/../logs/stripe.log'); 