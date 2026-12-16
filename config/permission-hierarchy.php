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
     * Rank 0 is the top of the hierarchy: a greater value
     * means a less privileged role.
     */
    'column' => 'hierarchy_rank',

    /*
     * Set to false to skip the Gate registration and rely solely on the
     * HasRoleHierarchy trait methods.
     */
    'register_gate' => true,

    /*
     * The name of the super admin role. Its users hold every Gate ability, and
     * neither they nor the role can be managed by anyone, whatever the ranks.
     * Set to null to disable the feature.
     */
    'super_admin_role' => 'superAdmin',

];
