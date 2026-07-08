<?php

// config for Scrapkit/PermissionHierarchy
return [

    /*
     * The Gate ability name registered by the package. Consumers can check it
     * via $user->can('users.manage', $target) or the can: route middleware.
     */
    'gate' => 'users.manage',

    /*
     * The column added to the roles table that holds the hierarchy rank.
     * A higher value means a more privileged role.
     */
    'column' => 'hierarchy_rank',

    /*
     * Set to false to skip the Gate registration and rely solely on the
     * HasRoleHierarchy trait methods.
     */
    'register_gate' => true,

    /*
     * Namespaces searched, in order, when the BaseController deduces the
     * model class from the controller name (UserController -> User). The
     * first existing class wins. A controller's $model property takes
     * precedence over the deduction.
     */
    'model_namespaces' => ['App\\Models'],

];
