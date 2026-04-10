<?php

namespace Coverterror\PaymentOS\Http\Controllers;

use Coverterror\PaymentOS\Http\Resources\TransactionResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListPaymentTransactionsController
{
    public function __invoke(Model $payment): AnonymousResourceCollection
    {
        return TransactionResource::collection(
            $payment->transactions()->latest('id')->get()
        );
    }
}
