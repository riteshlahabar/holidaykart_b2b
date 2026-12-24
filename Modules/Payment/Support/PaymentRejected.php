<?php

namespace Modules\Payment\Support;

use RuntimeException;

/** The message is written for the vendor and is safe to show on screen. */
class PaymentRejected extends RuntimeException {}
