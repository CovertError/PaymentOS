<?php

namespace Coverterror\PaymentOS\Facades;

use Illuminate\Support\Facades\Facade;

class PaymentOS extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'paymentos';
    }
}
