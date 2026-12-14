<?php

namespace EasyTransac\Entities;

/**
 * Payout request from a user balance (/user/payout). Without Amount, the whole requestable balance is paid out.
 *
 * @package EasyTransac\Entities
 */
class UserPayoutRequest extends Entity
{
    /**
     * Target user (or Id).
     *
     * @var string|null
     * @map:Email
     */
    protected $email = null;

    /**
     * Target user (or Email).
     *
     * @var string|null
     * @map:Id
     */
    protected $id = null;

    /**
     * Amount in cents.
     *
     * @var int|null
     * @map:Amount
     */
    protected $amount = null;

    /**
     * ISO 4217 code, defaults to the user currency.
     *
     * @var string|null
     * @map:Currency
     */
    protected $currency = null;

    /**
     * @var string|null
     * @map:Reference
     */
    protected $reference = null;

    /**
     * @return string|null
     */
    public function getEmail()
    {
        return $this->email;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setEmail($value)
    {
        $this->email = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setId($value)
    {
        $this->id = $value;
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
    public function getCurrency()
    {
        return $this->currency;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setCurrency($value)
    {
        $this->currency = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getReference()
    {
        return $this->reference;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setReference($value)
    {
        $this->reference = $value;
        return $this;
    }
}
