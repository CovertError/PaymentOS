<?php

namespace Coverterror\PaymentOS\Exceptions;

use Coverterror\PaymentOS\Enums\PaymentStatus;

class InvalidPaymentTransition extends PaymentException
{
    public static function make(PaymentStatus $from, PaymentStatus $to): self
    {
        return new self("Cannot transition payment from [{$from->value}] to [{$to->value}].");
    }
}
