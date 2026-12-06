# ERD: Handmade & Art Products Marketplace

The diagram is written in Mermaid and GitHub renders it automatically. To export a PNG/SVG for the report, paste the contents of the `mermaid` block into https://mermaid.live and click Export.

```mermaid
erDiagram
    users ||--o| shops : "owns (seller)"
    users ||--o{ addresses : "has"
    users ||--o| carts : "has"
    users ||--o{ orders : "places (buyer)"
    users ||--o{ reviews : "writes"
    users ||--o{ wishlists : "wishlists"

    shops ||--o{ products : "sells"
    shops ||--o{ orders : "receives"

    categories ||--o{ categories : "parent - child"
    categories ||--o{ products : "categorizes"

    products ||--o{ product_images : "has images"
    products ||--o{ cart_items : "is in"
    products ||--o{ order_items : "is bought in"
    products ||--o{ reviews : "receives reviews"
    products ||--o{ wishlists : "is wishlisted in"

    carts ||--o{ cart_items : "contains"

    orders ||--|{ order_items : "includes"
    orders ||--o{ order_status_histories : "history"
    orders ||--o{ payments : "payments"
    order_items ||--o| reviews : "unlocks review"

    users {
        bigint id PK
        string name
        string email UK
        string password
        string phone
        string avatar
        enum role "buyer, seller, admin"
        enum status "active, blocked"
    }
    shops {
        bigint id PK
        bigint user_id FK, UK
        string name
        string slug UK
        text description
        text story
        string logo
        string banner
        enum status "pending, approved, rejected, suspended"
    }
    categories {
        bigint id PK
        bigint parent_id FK
        string name
        string slug UK
        boolean is_active
        int sort_order
    }
    products {
        bigint id PK
        bigint shop_id FK
        bigint category_id FK
        string name
        string slug UK
        text description
        bigint price
        int stock
        string material
        string dimensions
        enum status "pending, active, hidden, rejected"
        int sold_count
        decimal avg_rating
        int review_count
        timestamp deleted_at
    }
    product_images {
        bigint id PK
        bigint product_id FK
        string path
        boolean is_primary
        int sort_order
    }
    addresses {
        bigint id PK
        bigint user_id FK
        string receiver_name
        string receiver_phone
        string province
        string district
        string ward
        string address_line
        boolean is_default
    }
    carts {
        bigint id PK
        bigint user_id FK, UK
    }
    cart_items {
        bigint id PK
        bigint cart_id FK
        bigint product_id FK
        int quantity
    }
    orders {
        bigint id PK
        string order_code UK
        string checkout_code
        bigint user_id FK
        bigint shop_id FK
        string receiver_name
        string receiver_phone
        string shipping_address
        bigint subtotal
        bigint shipping_fee
        bigint total
        enum payment_method "cod, bank_transfer, vnpay"
        enum payment_status "unpaid, paid, failed, refunded"
        enum status "pending, confirmed, shipping, completed, cancelled"
    }
    order_items {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        string product_name
        bigint price
        int quantity
        bigint subtotal
    }
    order_status_histories {
        bigint id PK
        bigint order_id FK
        string status
        string note
        bigint changed_by FK
    }
    payments {
        bigint id PK
        bigint order_id FK
        string method
        bigint amount
        enum status "pending, success, failed"
        string transaction_code
        json payload
        timestamp paid_at
    }
    reviews {
        bigint id PK
        bigint product_id FK
        bigint user_id FK
        bigint order_item_id FK
        tinyint rating
        text comment
        enum status "visible, hidden"
        text seller_reply
    }
    wishlists {
        bigint id PK
        bigint user_id FK
        bigint product_id FK
    }
```

## Design decisions (for the project defense)

| Decision | Reason |
|---|---|
| One `users` table with a `role` column | Simple and enough for three roles. Seller-specific data lives in the `shops` table. |
| `orders` split per shop, grouped by `checkout_code` | A cart can contain products from several artisans, and each artisan must confirm and ship their own order. |
| `order_items` stores a snapshot of name and price | If a seller later changes the price or deletes the product, old orders stay correct. |
| Prices are `unsignedBigInteger` (VND) | VND has no decimal part; integers avoid floating-point errors. |
| `products` uses soft deletes | A product can be deleted while its order history and reviews are kept. |
| `reviews` are tied to `order_item_id` | Only buyers with a completed order can review, one review per purchase (unique user + order_item). |
| `avg_rating`, `review_count`, `sold_count` on `products` | Aggregate columns for fast sorting and filtering without recalculating every time. Updated when a review is added or hidden, or an order is completed. |
| `payments` separate from `orders` | Keeps a log of transactions and VNPay callbacks; an order can have several payment attempts. |
| `order_status_histories` | Powers the customer's order tracking timeline. |

## Enum values (everyone uses exactly these strings, via the model constants)

- `users.role`: `buyer`, `seller`, `admin`
- `users.status`: `active`, `blocked`
- `shops.status`: `pending`, `approved`, `rejected`, `suspended`
- `products.status`: `pending`, `active`, `hidden`, `rejected` (buyers only see `active` products of `approved` shops)
- `orders.status`: `pending` → `confirmed` → `shipping` → `completed`, or `cancelled`
- `orders.payment_method`: `cod`, `bank_transfer`, `vnpay`
- `orders.payment_status`: `unpaid`, `paid`, `failed`, `refunded`
- `payments.status`: `pending`, `success`, `failed`
- `reviews.status`: `visible`, `hidden`

## Setup

1. Create an empty database in phpMyAdmin: `handmade_market`, collation `utf8mb4_unicode_ci`, and check the `DB_*` values in `.env`.
2. Run `php artisan migrate:fresh --seed` (drops everything, recreates the tables and loads sample data).
3. Optional: `php artisan db:seed --class=OrderDemoSeeder` for sample orders.

Sample accounts (password `password`): `admin@example.com`, `seller@example.com` (approved shop), `seller2@example.com` (shop pending approval), `buyer@example.com`. See the [README](../README.md) for the full setup.

**Note:** to add a column later, **create a new migration** with `php artisan make:migration add_xxx_to_yyy_table --table=yyy`; never edit an old migration after it has been pushed (see [CONVENTIONS.md](CONVENTIONS.md)).
