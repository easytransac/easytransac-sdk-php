<?php

namespace EasyTransac\Entities;

/**
 * Payment with an alternative payment method (iDEAL, Bancontact, BLIK, MB WAY, crypto...).
 * The customer must then be redirected to the RedirectUrl of the response.
 *
 * @package EasyTransac\Entities
 */
class AlternativeTransaction extends Entity
{
    /**
     * Amount in cents (required).
     *
     * @var int|null
     * @map:Amount
     */
    protected $amount = null;

    /**
     * Return URL after payment (required).
     *
     * @var string|null
     * @map:ReturnUrl
     */
    protected $returnUrl = null;

    /**
     * GET or POST.
     *
     * @var string|null
     * @map:ReturnMethod
     */
    protected $returnMethod = null;

    /**
     * @var string|null
     * @map:BlikCode
     */
    protected $blikCode = null;

    /**
     * @var string|null
     * @map:TaxId
     */
    protected $taxId = null;

    /**
     * Crypto currency, for crypto methods only.
     *
     * @var string|null
     * @map:CryptoCurrency
     */
    protected $cryptoCurrency = null;

    /**
     * @var string|null
     * @map:PayToEmail
     */
    protected $payToEmail = null;

    /**
     * @var string|null
     * @map:PayToId
     */
    protected $payToId = null;

    /**
     * Merchant order reference.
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
     * Customer: Email, Firstname, Lastname and Country are required.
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
    public function getReturnUrl()
    {
        return $this->returnUrl;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setReturnUrl($value)
    {
        $this->returnUrl = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getReturnMethod()
    {
        return $this->returnMethod;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setReturnMethod($value)
    {
        $this->returnMethod = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getBlikCode()
    {
        return $this->blikCode;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setBlikCode($value)
    {
        $this->blikCode = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getTaxId()
    {
        return $this->taxId;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setTaxId($value)
    {
        $this->taxId = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getCryptoCurrency()
    {
        return $this->cryptoCurrency;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setCryptoCurrency($value)
    {
        $this->cryptoCurrency = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getPayToEmail()
    {
        return $this->payToEmail;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setPayToEmail($value)
    {
        $this->payToEmail = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getPayToId()
    {
        return $this->payToId;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setPayToId($value)
    {
        $this->payToId = $value;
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
