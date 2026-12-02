<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * An admin action that cannot be done, with a message written for people
 * ("Main stock has only 3 Small boxes."). Controllers show it as a flash
 * message; nothing is changed.
 */
class ActionRefused extends RuntimeException {}
