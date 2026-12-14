<?php

namespace EasyTransac\Entities;

/**
 * Payout to a bank account, debited from the merchant balance.
 * The OrderId is the idempotency key: a payout already pending or captured for it is refused (error 235).
 *
 * @package EasyTransac\Entities
 */
class BankPayout extends Entity
{
    /**
     * Amount in cents (required).
     *
     * @var int|null
     * @map:Amount
     */
    protected $amount = null;

    /**
     * IBAN or account number (required).
     *
     * @var string|null
     * @map:AccountNumber
     */
    protected $accountNumber = null;

    /**
     * Account owner (required).
     *
     * @var string|null
     * @map:AccountOwner
     */
    protected $accountOwner = null;

    /**
     * @var string|null
     * @map:Bic
     */
    protected $bic = null;

    /**
     * Merchant payout reference (required). Idempotency key: a payout already pending,
     * authorized or captured with the same OrderId is refused (error 235); a failed one can be retried.
     *
     * @var string|null
     * @map:OrderId
     */
    protected $orderId = null;

    /**
     * @var string|null
     * @map:Description
     */
    protected $description = null;

    /**
     * Free data returned as is in the result and notifications.
     *
     * @var string|null
     * @map:OptionalData
     */
    protected $optionalData = null;

    /**
     * @var string|null
     * @map:PaymentMethod
     */
    protected $paymentMethod = null;

    /**
     * @var string|null
     * @map:UserAgent
     */
    protected $userAgent = null;

    /**
     * Customer IP address (required).
     *
     * @var string|null
     * @map:ClientIp
     */
    protected $clientIp = null;

    /**
     * @var string|null
     * @map:ClientId
     */
    protected $clientId = null;

    /**
     * @var string|null
     * @map:Uid
     */
    protected $uid = null;

    /**
     * Beneficiary: Email, Firstname and Lastname are required.
     *
     * @var Customer|null
     * @object:Customer
     */
    protected $customer = null;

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
    public function getAccountNumber()
    {
        return $this->accountNumber;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setAccountNumber($value)
    {
        $this->accountNumber = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getAccountOwner()
    {
        return $this->accountOwner;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setAccountOwner($value)
    {
        $this->accountOwner = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getBic()
    {
        return $this->bic;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setBic($value)
    {
        $this->bic = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getOrderId()
    {
        return $this->orderId;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setOrderId($value)
    {
        $this->orderId = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getDescription()
    {
        return $this->description;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setDescription($value)
    {
        $this->description = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getOptionalData()
    {
        return $this->optionalData;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setOptionalData($value)
    {
        $this->optionalData = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getPaymentMethod()
    {
        return $this->paymentMethod;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setPaymentMethod($value)
    {
        $this->paymentMethod = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getUserAgent()
    {
        return $this->userAgent;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setUserAgent($value)
    {
        $this->userAgent = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getClientIp()
    {
        return $this->clientIp;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setClientIp($value)
    {
        $this->clientIp = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getClientId()
    {
        return $this->clientId;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setClientId($value)
    {
        $this->clientId = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getUid()
    {
        return $this->uid;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setUid($value)
    {
        $this->uid = $value;
        return $this;
    }

    /**
     * @return Customer|null
     */
    public function getCustomer()
    {
        return $this->customer;
    }

    /**
     * @param Customer $value
     * @return $this
     */
    public function setCustomer(Customer $value)
    {
        $this->customer = $value;
        return $this;
    }
}
