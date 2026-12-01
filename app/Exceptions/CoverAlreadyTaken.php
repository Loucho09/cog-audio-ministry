<?php

namespace App\Exceptions;

/** Thrown when another member covered a duty first. The message is safe to show to users. */
class CoverAlreadyTaken extends RosterRuleViolation {}
