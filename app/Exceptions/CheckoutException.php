<?php

namespace App\Exceptions;

use RuntimeException;

/** Business-rule error when placing/cancelling an order (out of stock, order already changed state...). The message is shown directly to the customer. */
class CheckoutException extends RuntimeException
{
}
