<?php

namespace App\Exceptions\Grading;

/** The daily limit for paid labelling is reached. Nothing was sent. */
class SpendingLimitException extends LabellingRefusedException {}
