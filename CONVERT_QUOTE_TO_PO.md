# Convert Quote to Purchase Order

This branch starts from `origin/initQuote` and implements the HQ order clerk flow from
the use-case model.

## Setup

1. Copy `config.example.php` to `config.php` and enter the database connection values.
   `config.php` is ignored by Git. The same values may instead be provided through
   `QUOTE_DB_DSN`, `QUOTE_DB_USER`, `QUOTE_DB_PASSWORD`, `LEGACY_DB_DSN`,
   `LEGACY_DB_USER`, and `LEGACY_DB_PASSWORD` environment variables. The legacy
   connection points to the course customer database on Blitz.
2. Apply `database/001_convert_quote_to_po.sql` once after the base tables exist.
3. Assign the clerk account its role, using its real username:

   ```sql
   UPDATE users SET role = 'hq_order_clerk' WHERE username = 'CLERK_USERNAME';
   ```

4. Sign in through `OrderClerkLogin.php`. This PO-specific login avoids changing the
   team's existing `LoginPage.php`.

For isolated local testing, create an empty database, run
`database/local_test_schema.sql`, and then run the migration. The sample login is
`clerk1` / `password`, and the sample database includes one sanctioned quote.

## Implemented flow

- Lists only sanctioned quotes.
- Limits conversion and purchase-order pages to users with the `hq_order_clerk` role.
- Requires confirmation that the customer approved the quote outside the system.
- Accepts an optional final discount and calculates the final amount server-side.
- Calls a deterministic external-processing stand-in for the processing date and
  commission rate.
- Records one purchase order per quote.
- Snapshots the ordered line items so later quote changes cannot alter the PO.
- Calculates and records commission, and adds it to the quote's sales associate.
- Atomically changes the quote status to `ordered`.
- Queues a customer message without secret notes in `EmailOutbox`.
- Shows the completed purchase order and processing details.

## Integration assumptions

- `Quotes.customer_id` matches `customers.id` in the legacy course database.
- `Quotes.sales_person` matches `users.username`.
- `Quotes.contact` contains the customer email address.
- `Quotes.commission` stores the commission for the converted quote.
- `users.commission` stores each sales associate's accumulated commission.
- `users.role` identifies `hq_order_clerk`, `hq_quote_reviewer`, `sales_associate`,
  and `administrator` accounts.
- The final sanctioned amount is stored in `Quotes.price`.
- A real external processor was not supplied, so `ExternalProcessing.php` returns
  today's date and a fixed 5% rate. Set `QUOTE_COMMISSION_RATE` to change the rate.
- A real email service was not supplied, so customer emails are placed in
  `EmailOutbox` with status `pending`.

The existing quote-entry, finalization, sanctioning, search, and administration files
are left unchanged. The PO feature consumes `sanctioned` quotes and marks completed
ones `ordered`.

If a real external-processing API is later added, send `quote_id` as an idempotency key
and store the processor's transaction ID before retrying failed work. A remote success
cannot be rolled back by the local MySQL transaction.

## Verification

Run syntax and calculation checks:

```sh
find . -name '*.php' -print0 | xargs -0 -n1 php -l
php tests/QuoteCalculationsTest.php
```

Then test a sanctioned quote through `ConvertQuote.php`. A successful conversion must
create one `PurchaseOrders` row, update the quote to `ordered`, increment the sales
associate's `commission`, and create one pending `EmailOutbox` row.

## Security note

The original public branch contained a real-looking database password in its PHP files.
Removing it from the current files does not remove it from Git history. Rotate that
password before deployment and never commit `config.php`.

`OrderClerkLogin.php` supports both `password_hash()` values and the team's existing
plaintext rows so this feature can be integrated incrementally. Replace all plaintext
rows with hashes; the compatibility path should then be removed.
