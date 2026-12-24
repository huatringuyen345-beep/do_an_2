<?php

$mailConfig = [
    'host' => getenv('WEBSITE_SMTP_HOST') ?: '',
    'port' => (int) (getenv('WEBSITE_SMTP_PORT') ?: 587),
    'username' => getenv('WEBSITE_SMTP_USERNAME') ?: '',
    'password' => getenv('WEBSITE_SMTP_PASSWORD') ?: '',
    'from_email' => getenv('WEBSITE_MAIL_FROM') ?: ($company['email'] ?? ''),
    'from_name' => getenv('WEBSITE_MAIL_FROM_NAME') ?: ($company['ten'] ?? SITE_NAME),
    'encryption' => strtolower((string) (getenv('WEBSITE_SMTP_ENCRYPTION') ?: 'tls')),
];
