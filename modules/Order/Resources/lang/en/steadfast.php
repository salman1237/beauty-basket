<?php

return [
    'title' => 'Steadfast Courier',
    'intro' => 'Check the details, then send. This books a real parcel with Steadfast.',
    'send' => 'Send to Steadfast',
    'sending' => 'Sending...',
    'refresh' => 'Refresh status',
    'consignment_id' => 'Consignment ID',
    'tracking_code' => 'Tracking code',
    'cod' => 'Cash to collect',
    'parcel_status' => 'Parcel status',
    'cancelled_hint' => 'The order stays open. When the parcel is back in your hands, set the order to Canceled so the stock is added again.',
    'prepaid_hint' => 'Not a cash on delivery order, so nothing is collected. Change it if the customer still owes money.',
    'booked' => 'Parcel booked with Steadfast. Tracking code: :code',
    'refreshed' => 'Parcel status: :status',
    'connected' => 'Connected. Steadfast balance: BDT :balance',

    'attributes' => [
        'recipient_name' => 'Customer name',
        'recipient_phone' => 'Phone',
        'recipient_address' => 'Address',
        'cod_amount' => 'Cash to collect (BDT)',
        'note' => 'Note for the rider',
    ],

    'statuses' => [
        'in_review' => 'In review',
        'pending' => 'On the way',
        'delivered' => 'Delivered',
        'partial_delivered' => 'Partly delivered',
        'cancelled' => 'Cancelled',
        'hold' => 'On hold',
        'unknown' => 'Unknown, ask Steadfast',
        'exceptional' => 'Problem, ask Steadfast',
        'delivered_approval_pending' => 'Delivered, waiting for approval',
        'partial_delivered_approval_pending' => 'Partly delivered, waiting for approval',
        'cancelled_approval_pending' => 'Cancelled, waiting for approval',
        'unknown_approval_pending' => 'Unknown, waiting for approval',
    ],

    'errors' => [
        'in_progress' => 'This order is being sent right now. Reload the page in a minute.',
        'cannot_book' => 'This order cannot be sent: it is already booked, closed or has no address.',
        'http_401' => 'Steadfast did not accept the keys. Check them in Settings > Steadfast Courier. Do not keep trying: ten wrong tries lock you out for an hour.',
        'http_403' => 'Steadfast refused: the merchant account is not active or needs documents. Check the Steadfast panel.',
        'http_429' => 'Steadfast is refusing requests for now (too many tries). Wait an hour and try again.',
        'duplicate' => 'Steadfast already has a parcel for this order. Find it in the Steadfast panel and type its tracking number under Shipment.',
        'no_answer' => 'Steadfast did not answer. Try again in a few minutes.',
        'no_answer_booking' => 'Steadfast did not answer, so the parcel may or may not be booked. You can send again: Steadfast refuses a second parcel for the same order.',
        'rejected' => 'Steadfast did not accept the parcel: :reason',
    ],
];
