<?php

namespace App\Services\Cart;

use RuntimeException;

/** A problem the customer can fix (message is safe to show as-is). */
class CartException extends RuntimeException {}
