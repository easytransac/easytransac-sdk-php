<?php

namespace EasyTransac\Entities;

/**
 * Account operation (balance movement), as returned by the /user/operations API function.
 *
 * The response is a list: read it with getItems().
 *
 * @package EasyTransac\Entities
 */
class Operation extends Entity
{
    /**
     * @var string|null
     * @map:Id
     */
    protected $id = null;

    /**
     * @var int|null
     * @map:UserId
     */
    protected $userId = null;

    /**
     * Operation type (payment, refund, payout, fees...).
     *
     * @var string|null
     * @map:Type
     */
    protected $type = null;

    /**
     * @var string|null
     * @map:Date
     */
    protected $date = null;

    /**
     * @var string|null
     * @map:Amount
     */
    protected $amount = null;

    /**
     * @var string|null
     * @map:Fees
     */
    protected $fees = null;

    /**
     * Balance after the operation.
     *
     * @var string|null
     * @map:Balance
     */
    protected $balance = null;

    /**
     * @var string|null
     * @map:Currency
     */
    protected $currency = null;

    /**
     * Identifier of the payout the operation belongs to, if any.
     *
     * @var string|null
     * @map:PayoutId
     */
    protected $payoutId = null;

    /**
     * @var Operation[]|null
     * @array:Operation
     */
    protected $items = null;

    public function getId()
    {
        return $this->id;
    }

    public function getUserId()
    {
        return $this->userId;
    }

    public function getType()
    {
        return $this->type;
    }

    public function getDate()
    {
        return $this->date;
    }

    public function getAmount()
    {
        return $this->amount;
    }

    public function getFees()
    {
        return $this->fees;
    }

    public function getBalance()
    {
        return $this->balance;
    }

    public function getCurrency()
    {
        return $this->currency;
    }

    public function getPayoutId()
    {
        return $this->payoutId;
    }

    /**
     * Operations of the list response.
     *
     * @return Operation[]
     */
    public function getItems()
    {
        return $this->items ?? [];
    }
}
