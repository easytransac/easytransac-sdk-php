<?php

namespace EasyTransac\Entities;

/**
 * Update of a recurring payment: at least one of Amount, Recurrence or Status.
 *
 * @package EasyTransac\Entities
 */
class RebillUpdate extends Entity
{
    /**
     * Transaction ID of the original recurring payment (required).
     *
     * @var string|null
     * @map:Tid
     */
    protected $tid = null;

    /**
     * New amount in cents (pending, non instalment rebills only).
     *
     * @var int|null
     * @map:Amount
     */
    protected $amount = null;

    /**
     * daily, weekly, monthly, bimonthly, quarterly, biannual or yearly.
     *
     * @var string|null
     * @map:Recurrence
     */
    protected $recurrence = null;

    /**
     * pending or cancelled.
     *
     * @var string|null
     * @map:Status
     */
    protected $status = null;

    /**
     * @return string|null
     */
    public function getTid()
    {
        return $this->tid;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setTid($value)
    {
        $this->tid = $value;
        return $this;
    }

    /**
     * @return int|null
     */
    public function getAmount()
    {
        return $this->amount;
    }

    /**
     * @param int $value
     * @return $this
     */
    public function setAmount($value)
    {
        $this->amount = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getRecurrence()
    {
        return $this->recurrence;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setRecurrence($value)
    {
        $this->recurrence = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getStatus()
    {
        return $this->status;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setStatus($value)
    {
        $this->status = $value;
        return $this;
    }
}
