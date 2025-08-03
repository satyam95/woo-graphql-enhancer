<?php

add_filter('retrieve_password_message', function ($message, $key, $user_login) {
    $custom_reset_url = 'http://localhost:3000/reset-password';
    $reset_link = $custom_reset_url . '?key=' . $key . '&login=' . rawurlencode($user_login);

    $message = sprintf(
        "Someone has requested a password reset for the following account:\n\n%s\n\nIf this was a mistake, just ignore this email and nothing will happen.\n\nTo reset your password, visit the following address:\n\n%s",
        $user_login,
        $reset_link
    );

    return $message;
}, 10, 3);