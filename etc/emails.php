<?php

return [
    'customer_reset_password' => [
        'label' => 'Customer: reset password',
        'subject' => 'Reset your password',
        'template' => 'Cosmos_Customer::email/reset-password',
        'variables' => ['name', 'reset_url', 'minutes'],
        'required' => ['reset_url'],
    ],
];
