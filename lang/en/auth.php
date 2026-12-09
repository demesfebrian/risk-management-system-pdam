<?php

declare(strict_types=1);

return [
    'failed' => 'Incorrect username or password.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',
    'locked_out' => 'Your account is temporarily locked after too many failed attempts. Try again in :minutes minutes or contact the Super Admin.',
    'account_locked' => 'Your account has been locked. Contact the Super Admin.',
    'account_inactive' => 'Your account is inactive. Contact the Super Admin.',
    'password_changed' => 'Password changed.',
    'logout' => 'Log out',
    'show_password' => 'Show password',

    'fields' => [
        'username' => 'Username',
        'password' => 'Password',
        'current_password' => 'Current password',
        'new_password' => 'New password',
        'password_confirmation' => 'Confirm new password',
    ],

    'login' => [
        'title' => 'Sign in',
        'subtitle' => 'Use the username and password provided by the Super Admin.',
        'submit' => 'Sign in',
        'help' => 'Forgot your password or locked out? Ask the Super Admin for a reset.',
    ],

    'change_password' => [
        'title' => 'Change Password',
        'subtitle' => 'Update your account password.',
        'reason_first_login' => 'You signed in with an initial password. Change it before continuing.',
        'reason_expired' => 'Your password is older than 90 days. Change it before continuing.',
        'rules' => 'At least 12 characters and different from your current password.',
        'submit' => 'Save password',
    ],

    'profile' => [
        'title' => 'My Profile',
        'subtitle' => 'Your photo appears in the account menu and sidebar. Without one, the app shows colored initials from your name.',
        'menu' => 'My profile',
        'account' => 'Account',
        'fields' => ['photo' => 'Profile photo', 'name' => 'Name', 'username' => 'Username', 'email' => 'Email'],
        'help' => 'PNG or JPG, up to :max KB. Only a Super Admin can change your name and username.',
        'save' => 'Save photo',
        'remove' => 'Remove photo',
        'confirm_remove' => 'Your profile photo will be removed and replaced with colored initials.',
        'flash' => ['saved' => 'Profile photo updated.', 'removed' => 'Profile photo removed.'],
    ],
];
