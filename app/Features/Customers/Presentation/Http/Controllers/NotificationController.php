<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

/**
 * Shared notification endpoints for every authenticated user.
 *
 * The notification store is keyed by user_id, so listing and marking
 * read behave identically for customers and for staff (employees,
 * couriers, drivers, admins). This controller inherits the customer
 * implementation so the shared routes and the /customer-prefixed
 * routes can never drift apart; the customer app's own routes and
 * contract stay untouched.
 */
class NotificationController extends CustomerNotificationController
{
    //
}
