<?php

return [

    /*
    |--------------------------------------------------------------------------
    | IVISION Super Administrators
    |--------------------------------------------------------------------------
    |
    | Super Administrator access must be explicitly authorised.
    |
    | An ordinary administrator is not automatically considered
    | a Super Administrator.
    |
    */

    'super_administrator_ids' => array_values(
        array_filter(
            array_map(
                'trim',
                explode(
                    ',',
                    (string) env(
                        'IVISION_SUPER_ADMINISTRATOR_IDS',
                        ''
                    )
                )
            ),
            static fn ($id) =>
                ctype_digit($id)
                && (int) $id > 0
        )
    ),

];