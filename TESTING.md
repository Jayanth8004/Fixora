# Local validation — 16 December 2026

## Results

- PHP syntax passed for index.php, logic.php, view.php and database/migrate.php.
- 20 pure validation checks passed, including fractional payments, invalid amounts,
  Unicode limits, output escaping, overpayment and cancelled/fully-paid requests.
- 30 HTTP end-to-end checks passed against Apache and the live fixora database.
- Successful database inserts, retrieval, customer updates and booking-status
  updates were exercised with explicitly labelled fictional records.
- Two simultaneous payments of ₹200 against a ₹299 booking produced only one
  payment, leaving ₹99 due; the second request was rejected.
- Original two customers, two bookings and two payments remained unchanged.
- Foreign keys verified: bookings.customer → customers.id and payments.booking →
  bookings.id. Tables are InnoDB with primary keys and utf8mb4.
- Final integrity checks found zero orphan bookings, orphan payments, nonpositive
  payments, overpaid bookings or inconsistent payment/status combinations.
- A malformed date containing a null byte was also rejected safely.
- The temporary token-protected maintenance endpoint was removed (HTTP 404).
- Browser checks passed for jQuery tabs (including keyboard arrows), AJAX refresh,
  optional description visibility, preservation of typed text, live balance and
  client-side overpayment rejection.
- Payment and receipt layouts inspected at desktop and 390px mobile width.
- No console errors were observed during the payment checks before printing.

## Retained test records

No test data was deleted. All new customers are labelled FIXORA Audit Demo/Updated.

| Reference | Mobile | State |
|---|---|---|
| FX003 | 9876543211 | Confirmed; ₹300.25 + ₹397.75 = ₹698; updated profile |
| FX004 | 9876543210 | Cancelled before payment; ₹0 due |
| FX005 | 9876543210 | Requested; ₹200 paid against ₹299; ₹99 due |

Use fictional data only. Running the end-to-end script again creates more labelled
records with new references; it never cleans up or changes previous records.

## Limits and next checks

- Receipt contents and print-specific CSS are implemented and reviewed. The embedded
  browser timed out on the native print action, so final printed/PDF output is not
  certified. Open a receipt in normal Chrome/Firefox, click Print this receipt and
  inspect Save as PDF before the demo.
- Hosting and post-deployment testing are intentionally deferred.
- Full keyboard/screen-reader accessibility auditing is outside this test run.
- This is a lab simulation; it does not transfer money, assign real technicians,
  provide refunds or authenticate customers with a password/OTP.
