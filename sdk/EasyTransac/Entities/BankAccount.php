<?php

namespace EasyTransac\Entities;

/**
 * Bank account (SDD mandate) of a customer, as returned by the /payment/sdd/list API function.
 * The response is a list: read it with getItems().
 *
 * @package EasyTransac\Entities
 */
class BankAccount extends Entity
{
    /**
     * @var string|null
     * @map:ClientId
     */
    protected $clientId = null;

    /**
     * Alias to use for a later SDD payment.
     *
     * @var string|null
     * @map:Alias
     */
    protected $alias = null;

    /**
     * Masked IBAN.
     *
     * @var string|null
     * @map:Iban
     */
    protected $iban = null;

    /**
     * @var string|null
     * @map:Bic
     */
    protected $bic = null;

    /**
     * @var string|null
     * @map:AccountOwner
     */
    protected $accountOwner = null;

    /**
     * signed or pending.
     *
     * @var string|null
     * @map:Mandate
     */
    protected $mandate = null;

    /**
     * Items of a list response.
     *
     * @var BankAccount[]|null
     * @array:BankAccount
     */
    protected $items = null;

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
    public function getAlias()
    {
        return $this->alias;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setAlias($value)
    {
        $this->alias = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getIban()
    {
        return $this->iban;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setIban($value)
    {
        $this->iban = $value;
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
    public function getMandate()
    {
        return $this->mandate;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setMandate($value)
    {
        $this->mandate = $value;
        return $this;
    }

    /**
     * Items of a list response.
     *
     * @return BankAccount[]
     */
    public function getItems()
    {
        return $this->items ?? [];
    }
}
