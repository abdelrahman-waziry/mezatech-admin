<?php

namespace App\Exceptions\Grading;

/** Trying again by itself would only fail, or cost money, again. */
class LabellingRefusedException extends LabellingFailedException {}
