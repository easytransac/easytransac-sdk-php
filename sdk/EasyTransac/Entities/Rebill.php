<?php

namespace EasyTransac\Entities;

/**
 * Recurring payment, as returned by the /payment/rebill/update API function.
 *
 * @package EasyTransac\Entities
 */
class Rebill extends Entity
{
    /**
     * @var string|null
     * @map:RebillId
     */
    protected $rebillId = null;

    /**
     * @var string|null
     * @map:RebillStatus
     */
    protected $rebillStatus = null;

    /**
     * @var string|null
     * @map:RebillRecurrence
     */
    protected $rebillRecurrence = null;

    /**
     * @var int|null
     * @map:RebillCount
     */
    protected $rebillCount = null;

    /**
     * @var string|null
     * @map:Amount
     */
    protected $amount = null;

    /**
     * @var string|null
     * @map:DownPayment
     */
    protected $downPayment = null;

    /**
     * @var string|null
     * @map:OriginalPaymentTid
     */
    protected $originalPaymentTid = null;

    /**
     * yes or no.
     *
     * @var string|null
     * @map:ModifiedByClient
     */
    protected $modifiedByClient = null;

    /**
     * @var string|null
     * @map:Reason
     */
    protected $reason = null;

    /**
     * @return string|null
     */
    public function getRebillId()
    {
        return $this->rebillId;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setRebillId($value)
    {
        $this->rebillId = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getRebillStatus()
    {
        return $this->rebillStatus;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setRebillStatus($value)
    {
        $this->rebillStatus = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getRebillRecurrence()
    {
        return $this->rebillRecurrence;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setRebillRecurrence($value)
    {
        $this->rebillRecurrence = $value;
        return $this;
    }

    /**
     * @return int|null
     */
    public function getRebillCount()
    {
        return $this->rebillCount;
    }

    /**
     * @param int $value
     * @return $this
     */
    public function setRebillCount($value)
    {
        $this->rebillCount = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getAmount()
    {
        return $this->amount;
    }

    /**
     * @param string $value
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
    public function getDownPayment()
    {
        return $this->downPayment;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setDownPayment($value)
    {
        $this->downPayment = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getOriginalPaymentTid()
    {
        return $this->originalPaymentTid;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setOriginalPaymentTid($value)
    {
        $this->originalPaymentTid = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getModifiedByClient()
    {
        return $this->modifiedByClient;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setModifiedByClient($value)
    {
        $this->modifiedByClient = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getReason()
    {
        return $this->reason;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setReason($value)
    {
        $this->reason = $value;
        return $this;
    }
}
