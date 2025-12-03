<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * حدث بدء التطبيق
 */
class ApplicationBooted
{
    use Dispatchable, SerializesModels;

    public function __construct()
    {
        //
    }
}