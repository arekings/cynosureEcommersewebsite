<?php
// shipping-config.php

class ShippingConfig
{
    // Base shipping fee
    const BASE_SHIPPING_FEE = 7;

    // Free shipping threshold
    const FREE_SHIPPING_THRESHOLD = 5000;

    // Express shipping fee (optional)
    const EXPRESS_SHIPPING_FEE = 500;

    // International shipping fees by country
    const INTERNATIONAL_SHIPPING_FEES = [
        'Kenya' => 5,
        'Uganda' => 500,
        'Tanzania' => 600,
        'Rwanda' => 700,
        'Burundi' => 800,
        'South Sudan' => 900
    ];

    // Get shipping fee based on subtotal and country
    public static function getShippingFee($subtotal = 0, $country = 'Kenya')
    {
        // Free shipping for orders above threshold
        if ($subtotal >= self::FREE_SHIPPING_THRESHOLD) {
            return 0;
        }

        // Return country-specific shipping fee or base fee
        return self::INTERNATIONAL_SHIPPING_FEES[$country] ?? self::BASE_SHIPPING_FEE;
    }

    // Get free shipping threshold
    public static function getFreeShippingThreshold()
    {
        return self::FREE_SHIPPING_THRESHOLD;
    }

    // Get base shipping fee
    public static function getBaseShippingFee()
    {
        return self::BASE_SHIPPING_FEE;
    }

    // Get all available countries
    public static function getAvailableCountries()
    {
        return array_keys(self::INTERNATIONAL_SHIPPING_FEES);
    }

    // Check if free shipping is available
    public static function isFreeShippingAvailable($subtotal)
    {
        return $subtotal >= self::FREE_SHIPPING_THRESHOLD;
    }

    // Get amount needed for free shipping
    public static function getAmountNeededForFreeShipping($subtotal)
    {
        return max(0, self::FREE_SHIPPING_THRESHOLD - $subtotal);
    }
}
