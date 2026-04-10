<?php

namespace Coverterror\PaymentOS\Enums;

enum TransactionStatus: string
{
    case Pending = 'pending';
    case Successful = 'successful';
    case Failed = 'failed';
    case Ignored = 'ignored';
}
