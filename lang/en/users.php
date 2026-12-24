<?php

declare(strict_types=1);

return [
    'title' => 'Users',
    'subtitle' => 'Manage user accounts, roles, and work units.',
    'empty_title' => 'No matching users.',
    'locked_until' => 'Temporarily locked until :time',
    'must_change_password' => 'Must change password',

    'status' => [
        'active' => 'Active',
        'locked' => 'Locked',
        'inactive' => 'Inactive',
    ],

    'roles' => [
        'super-admin' => 'Super Admin',
        'risk-admin' => 'Risk Admin',
        'risk-owner' => 'Risk Owner',
        'risk-officer' => 'Risk Officer / Risk Champion',
        'direksi' => 'Board of Directors',
        'dewan-pengawas' => 'Supervisory Board',
        'spi' => 'Internal Audit (SPI)',
        'ketua-tim-mr' => 'Head of the Risk Management Team',
    ],

    'fields' => [
        'name' => 'Full name',
        'username' => 'Username',
        'email' => 'Email',
        'roles' => 'Roles',
        'org_units' => 'Work units',
        'status' => 'Status',
        'last_login' => 'Last login',
        'actions' => 'Actions',
    ],

    'filters' => [
        'search' => 'Search name, username, or email',
        'all_status' => 'All statuses',
        'all_roles' => 'All roles',
    ],

    'help' => [
        'username' => 'Lowercase letters, digits, dots, underscores, or hyphens.',
        'no_org_units' => 'No work units yet. Work units are managed under Master Data.',
        'initial_password' => 'The initial password is generated automatically and shown once after saving.',
    ],

    'actions' => [
        'create' => 'Add user',
        'edit' => 'Edit user',
        'save' => 'Save',
        'cancel' => 'Cancel',
        'close' => 'Close',
        'reset_password' => 'Reset password',
        'lock' => 'Lock account',
        'unlock' => 'Unlock',
        'deactivate' => 'Deactivate',
        'activate' => 'Reactivate',
    ],

    'confirm' => [
        'reset_password' => 'Reset the password for :name? The old password stops working and active sessions end.',
        'lock' => 'Lock the account of :name? The user cannot sign in until it is unlocked.',
        'deactivate' => 'Deactivate the account of :name?',
    ],

    'credentials' => [
        'title' => 'User credentials',
        'intro' => 'Hand the following credentials to :name.',
        'warning' => 'The password is shown only once. The user must change it on first login.',
        'done' => 'Noted',
    ],

    'flash' => [
        'updated' => 'User saved.',
        'status_changed' => 'Account status for :name updated.',
    ],
];
