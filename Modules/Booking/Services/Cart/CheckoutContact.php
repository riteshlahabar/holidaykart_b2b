<?php

namespace Modules\Booking\Services\Cart;

/** Reads the end customer's contact from the checkout form: one for all items, or one per item. */
class CheckoutContact
{
    /**
     * @param  array<string, mixed>  $form
     * @param  array<string, mixed>  $input
     * @return array{name: string, email: string, phone: string}
     */
    public static function forItem(array $form, array $input): array
    {
        return self::from(isset($input['customer_name']) ? $input : $form);
    }

    /** The person named on the payment and the confirmation page. */
    public static function main(array $input): array
    {
        return self::forItem((array) reset($input['items']), $input);
    }

    private static function from(array $source): array
    {
        return [
            'name' => trim($source['customer_name']),
            'email' => trim($source['customer_email']),
            'phone' => trim($source['customer_phone']),
        ];
    }
}
