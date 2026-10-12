<?php

namespace App\Http\Controllers;

use App\Traits\TrackableController;

/**
 * Base Controller
 *
 * All controllers extend this base controller which includes:
 * - Automatic SigNoz tracking for all operations
 * - Tracking methods for CRUD operations
 * - Timing and performance tracking
 *
 * No need to import TrackableController trait in each controller
 * All tracking is automatic and global
 */
abstract class Controller
{
    use TrackableController;
}
