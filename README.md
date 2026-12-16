# FIXORA — Home Service Booking System

Individual Web Technology Lab mini project using HTML5, CSS3, JavaScript,
jQuery, PHP, MySQL and Apache. All payments are simulated.

## Run locally

Open http://localhost/fixora/ through Apache. Save edits, then use Ctrl+Shift+R.
Do not use VS Code Live Server for PHP. PHP 8.0+ with PDO MySQL and mbstring,
and MySQL with InnoDB/utf8mb4 support are required.

## Database setup

The existing local installation is already configured and migrated. Do not replace
its config.php or reimport a fresh schema over it.

For a new installation:

1. Import `database/schema.sql` in MySQL or phpMyAdmin. It contains structure only,
   no customer records, passwords or sample payments.
2. Copy `config.example.php` to `config.php` and enter that installation's database
   host, database name, user and password. Keep credentials private.
3. Use a dedicated application account with SELECT, INSERT and UPDATE permissions
   on the database. Schema creation/migration should use an administrator account.
4. Serve the project through Apache/PHP. Exclude `database/` and `tests/` from the
   public document root when hosting, or enable their .htaccess restrictions.
   The current local Apache ignores those .htaccess files: schema/source files
   contain no secrets, and executable PHP maintenance/tests have direct-request
   guards. Keep all future database backups outside the public document root.

For the original one-payment-per-booking schema, `database/upgrade-payments.sql`
changes payment amounts to DECIMAL(10,2) and replaces the unique booking index with
an ordinary index. Run this SQL once. Existing data and foreign keys are retained.
`php database/migrate.php` is a repeatable alternative when config.php is readable
and the configured database account has ALTER permission. Neither migration
changes existing customers or bookings. MySQL ALTER TABLE commits implicitly;
keep a database backup before migrating.

## Data relationships

- customers.id → bookings.customer: one customer row linked to a booking.
- bookings.id → payments.booking: one booking can have several payments.
- All tables use InnoDB and primary keys; the two links are foreign keys.
- The current form creates a customer row for each new booking. Profiles and
  tracking are booking-specific, rather than a multi-booking customer account.

## Booking and payment rules

- Select a service, 1–4 tasks, a date from tomorrow onwards and a time slot.
- Track a saved request using its FX reference and mobile number.
- Pay the full amount or a positive part amount with up to two decimal places.
- Requested means unpaid or partly paid. Confirmed means fully paid.
- Balance = total service cost minus the sum of payments. The server calculates
  it again while locking the booking row, preventing concurrent overpayment.
- PHP calculations use integer paise; MySQL stores amounts as DECIMAL(10,2).
- Each payment has its own R- receipt and remains in payment history.
- Contact details remain editable after payment. Use the updated mobile to track.
- Only unpaid Requested bookings can be cancelled. Refunds are outside this demo.
  Cancelled records remain stored and have no amount due.
- Close record ends the active session view; it does not delete data.
- Use the Payments & receipts tab, select a receipt and choose Print this receipt.
  Normal Chrome/Firefox provides the print or Save as PDF dialog.

## JavaScript and jQuery demonstrations

- Service-specific description examples and live service-price calculation.
- Native form constraints plus jQuery validation and payment confirmation.
- Live remaining-balance calculation with overpayment validation.
- Show/hide optional task-description section without losing entered text.
- Booking summary / payment history tabs with keyboard arrow navigation.
- AJAX status refresh via `?summary=1` without a full reload when unchanged.
- Both record panels and the optional field remain available without JavaScript.

## Project files

- index.php: request routing, sessions, prepared SQL and transactions.
- logic.php: reusable validation, service catalogue and money helpers.
- view.php: HTML templates, forms, summaries, history and receipts.
- app.js: client-side behaviour and jQuery interactions.
- style.css: FIXORA design, responsive layout and receipt print styling.
- jquery.min.js: local jQuery library; do not edit this library for the viva.
- database/: schema and migration scripts; config.example.php: configuration shape.
- tests/: repeatable validation and end-to-end checks.

## Testing

Run `php tests/validation.php` for pure validation checks (no database writes).
Run `python3 tests/end_to_end.py --write-demo-records` only when you want to create
and retain fictional demo bookings on http://localhost/fixora/. This tests inserts,
retrieval, profile updates, partial/full payments, cancellation, receipts, CSRF,
invalid input and concurrent overpayment. It does not delete any records.
See TESTING.md for the completed local run and its remaining print-preview limit.

## Remaining submission work

Deploy the PHP app and MySQL database only after the local review. Verify forms,
queries, navigation, status and AJAX again on the host. Then prepare the individual
demo and the faculty-required 15–20-page FIXORA report. No college-specific module
is required because faculty permits another topic following the guidelines.
