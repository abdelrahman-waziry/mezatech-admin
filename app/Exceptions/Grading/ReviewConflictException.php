<?php

namespace App\Exceptions\Grading;

use RuntimeException;

/** The photo changed hands or was decided already. The message is shown to the reviewer. */
class ReviewConflictException extends RuntimeException {}
