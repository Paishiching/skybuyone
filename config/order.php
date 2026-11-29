<?php

return [

    // key = DB enum e thaka status value
    'statuses' => [
        'pending'    => ['label' => 'Pending',    'color' => 'warning'],
        'processing' => ['label' => 'Processing', 'color' => 'info'],
        'shipped'    => ['label' => 'Shipped',    'color' => 'primary'],
        'delivered'  => ['label' => 'Delivered',  'color' => 'success'],
        'completed'  => ['label' => 'Completed',  'color' => 'success'],
        'cancelled'  => ['label' => 'Cancelled',  'color' => 'danger'],
        'returned'   => ['label' => 'Returned',   'color' => 'secondary'],
        'pending_payment'       => ['label' => 'Pending payment',       'color' => 'warning'],
        'booking'                => ['label' => 'Booking',               'color' => 'info'],
        'ordered'                => ['label' => 'Ordered',               'color' => 'primary'],
        'prepared_by_delivery'   => ['label' => 'Prepared by delivery', 'color' => 'info'],
        'prepaid_by_pathao'      => ['label' => 'Prepaid by Pathao',    'color' => 'info'],
        'delivery_ongoing'       => ['label' => 'Delivery ongoing',     'color' => 'primary'],
        'delivery_by_pathao'     => ['label' => 'Delivery by Pathao',  'color' => 'primary'],
        'delivered_by_pathao'    => ['label' => 'Delivered by Pathao', 'color' => 'success'],
        'returned_by_pathao'     => ['label' => 'Return by Pathao',    'color' => 'secondary'],
    ],

    // "shipped" shudhu Send to Courier diye hoy.
    'transitions' => [
        'pending'    => ['processing', 'cancelled', 'delivered'],
        'processing' => ['cancelled'],
        'shipped'    => ['delivered', 'returned'],
        'delivered'  => ['completed', 'returned'],
        'completed'  => [],
        'cancelled'  => [],
        'returned'   => [],
    ],

    // Superadmin order details page e manually select kora jabe je status gulo
    'manual_update_statuses' => ['pending', 'processing', 'pending_payment', 'booking', 'ordered', 'prepared_by_delivery', 'prepaid_by_pathao', 'delivery_ongoing', 'delivery_by_pathao', 'delivered', 'delivered_by_pathao', 'completed', 'returned', 'returned_by_pathao', 'cancelled'],

    // Ei status er order delete kora jabe
    'deletable' => ['cancelled'],

    // Manual order create e je status diye shuru kora jabe
    'initial_statuses' => ['pending_payment', 'booking', 'ordered', 'prepared_by_delivery', 'prepaid_by_pathao', 'delivery_ongoing', 'delivery_by_pathao', 'delivered', 'delivered_by_pathao', 'returned', 'returned_by_pathao', 'cancelled'],

    // Order kothay theke eseche
    'sources' => [
        'reference' => ['label' => 'Reference', 'color' => 'secondary'],
        'website'  => ['label' => 'Website',  'color' => 'success'],
        'facebook' => ['label' => 'Facebook', 'color' => 'primary'],
        'whatsapp' => ['label' => 'WhatsApp', 'color' => 'success'],
        'phone'    => ['label' => 'Phone',    'color' => 'info'],
        'walk_in'  => ['label' => 'Walk-in',  'color' => 'secondary'],
    ],

    // Manual order create e shudhu ei source gulo select kora jabe.
    'initial_sources' => ['reference', 'website'],

    // Enum e confirm: unpaid, paid, partially_refunded, refunded
    'payment_statuses' => [
        'unpaid'             => ['label' => 'Unpaid',             'color' => 'warning'],
        'paid'               => ['label' => 'Paid',               'color' => 'success'],
        'partially_refunded' => ['label' => 'Partially Refunded', 'color' => 'info'],
        'refunded'           => ['label' => 'Refunded',           'color' => 'secondary'],
    ],
];
