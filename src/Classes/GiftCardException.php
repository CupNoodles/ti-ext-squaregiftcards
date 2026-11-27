<?php

declare(strict_types=1);

namespace CupNoodles\SquareGiftCards\Classes;

use Igniter\Flame\Exception\ApplicationException;

/** A Square error, with a message that's safe to show to customers. */
class GiftCardException extends ApplicationException {}
