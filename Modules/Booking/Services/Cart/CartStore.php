<?php

namespace Modules\Booking\Services\Cart;

use Illuminate\Contracts\Session\Session;

/** The vendor's cart, kept in the session. Site headers read the same "cart" key for the item count. */
class CartStore
{
    private const CART = 'cart';

    private const CONTACT = 'cart_guest_contact';

    public function __construct(private readonly Session $session) {}

    /** @return list<array<string, mixed>> */
    public function items(): array
    {
        return array_values((array) $this->session->get(self::CART, []));
    }

    /** @param  list<array<string, mixed>>  $items */
    public function replace(array $items): void
    {
        $this->session->put(self::CART, array_values($items));
    }

    /**
     * @param  array<string, mixed>  $item
     * @return int number of items now in the cart
     */
    public function add(array $item): int
    {
        $items = [...$this->items(), $item];
        $this->replace($items);

        return count($items);
    }

    /** @return int number of items left in the cart */
    public function remove(string $id): int
    {
        $items = array_values(array_filter($this->items(), fn (array $item) => $item['id'] !== $id));

        $items === [] ? $this->clear() : $this->replace($items);

        return count($items);
    }

    /** Also forgets the contact, so the next customer never sees the previous one's details. */
    public function clear(): void
    {
        $this->session->forget([self::CART, self::CONTACT]);
    }

    /** @param  array{name: string, email: string, phone: string}  $contact */
    public function rememberContact(array $contact): void
    {
        $this->session->put(self::CONTACT, [
            'customer_name' => $contact['name'],
            'customer_email' => $contact['email'],
            'customer_phone' => $contact['phone'],
        ]);
    }

    /** @return array<string, string> customer details already typed for this cart */
    public function contact(): array
    {
        $contact = (array) $this->session->get(self::CONTACT, []);

        foreach ($this->items() as $item) {
            foreach (['customer_name', 'customer_email', 'customer_phone'] as $field) {
                if (! empty($item[$field])) {
                    $contact[$field] = $item[$field];
                }
            }
        }

        return $contact;
    }
}
