<?php

return [
    'admin.products' => [
        'index' => 'product::permissions.index',
        'create' => 'product::permissions.create',
        'edit' => 'product::permissions.edit',
        'destroy' => 'product::permissions.destroy',
    ],

    'admin.stock' => [
        'index' => 'product::permissions.stock_index',
        'edit' => 'product::permissions.stock_edit',
    ],

    'admin.product_questions' => [
        'index' => 'product::permissions.questions_index',
        'edit' => 'product::permissions.questions_edit',
        'destroy' => 'product::permissions.questions_destroy',
    ],
];
