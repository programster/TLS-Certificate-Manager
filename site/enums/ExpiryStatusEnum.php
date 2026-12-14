<?php

/*
 * How close a certificate is to expiring.
 */

enum ExpiryStatusEnum
{
    # Renewal tools such as certbot renew a certificate when it has 30 days left, so one that's still due to expire
    # within this many days has probably failed to renew.
    public const int EXPIRING_SOON_DAYS = 21;

    case VALID;
    case EXPIRING_SOON;
    case EXPIRED;


    public static function createUsingExpiryTime(int $validTo, int $now) : self
    {
        if ($validTo <= $now)
        {
            $status = self::EXPIRED;
        }
        elseif ($validTo - $now < self::EXPIRING_SOON_DAYS * 86400)
        {
            $status = self::EXPIRING_SOON;
        }
        else
        {
            $status = self::VALID;
        }

        return $status;
    }


    public function getLabel() : string
    {
        return match ($this) {
            self::VALID => "Valid",
            self::EXPIRING_SOON => "Expiring soon",
            self::EXPIRED => "Expired",
        };
    }


    /**
     * The tone it's shown in, the end of a .tone-* class, e.g. "danger".
     */
    public function getTone() : string
    {
        return match ($this) {
            self::VALID => "success",
            self::EXPIRING_SOON => "warning",
            self::EXPIRED => "danger",
        };
    }
}
