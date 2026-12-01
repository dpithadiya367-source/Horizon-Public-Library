<?php
/**
 * LOCAL DEVELOPMENT EMAIL SETTINGS
 *
 * Configure Gmail SMTP with a Google App Password (not your normal Gmail password).
 * Keep this file private. Do not upload it to a public repository.
 */
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'encryption' => 'tls', // Gmail: STARTTLS on port 587

    // Use the Gmail address that will send the emails.
    'username' => 'pithadiyadev2008@gmail.com',
    'password' => '',

    // For Gmail, use the same address as username unless you configured an alias.
    'from_email' => 'pithadiyadev2008@gmail.com',
    'from_name' => 'Horizon Public Library',

    // Update this if you change the project folder name or local server address.
    'base_url' => 'http://localhost/Horizon%20Public%20Library',

    // Helpful for XAMPP troubleshooting. Set to false before any public deployment.
    'show_smtp_errors' => true,

    'admin_email' => 'pithadiyadev2008@gmail.com',
    'admin_name' => 'Library Administrator',
];
