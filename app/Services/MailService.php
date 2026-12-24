<?php

namespace App\Services;

class MailService
{
    /**
     * Static flag to bypass the SMTP disabled check during test dispatches.
     */
    public static bool $bypassStatusCheck = false;
}
