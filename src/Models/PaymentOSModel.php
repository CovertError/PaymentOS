<?php

namespace Coverterror\PaymentOS\Models;

use Illuminate\Database\Eloquent\Model;

abstract class PaymentOSModel extends Model
{
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $table = config('paymentos.table_names.'.$this->tableConfigKey());

        if (is_string($table) && $table !== '') {
            $this->setTable($table);
        }
    }

    abstract protected function tableConfigKey(): string;
}
