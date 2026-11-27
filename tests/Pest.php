<?php

declare(strict_types=1);

use CupNoodles\SquareGiftCards\Models\GiftCardPayment;
use SamPoyigi\Testbench\TestCase;

uses(TestCase::class)->in(__DIR__);

uses()->beforeEach(fn() => GiftCardPayment::flushEventListeners())->in(__DIR__);
