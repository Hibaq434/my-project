<?php
/**
 * Email Configuration
 * SMTP settings for PHPMailer
 */

return [
    'smtp' => [
        'host' => 'smtp.gmail.com',
        'username' => 'hibaqabdim@gmail.com',
        'password' => 'mluytkajrjjyexpx',
        'port' => 587,
        'encryption' => 'tls', // 'tls' or 'ssl'
        'auth' => true
    ],
    'from' => [
        'email' => 'Echo@gmail.com',
        'name' => 'Eco Tracker'
    ],
    'admin' => [
        'email' => 'hibaqabdim@gmail.com',
        'name' => 'Eco Tracker Admin'
    ],
    'base_url' => 'http://localhost/echo'
];
