# Eco Wallet redemption manual checklist

Run against a local database with one active reward and a test user profile.

- Redeem an active reward with enough points: expect one successful redirect, one negative point transaction, the matching `balance_after`, one point deduction, and one stock deduction when stock is finite.
- Redeem with fewer points than the cost: expect a visible insufficient-points message and no balance, transaction, or stock changes.
- Submit an invalid/missing request key or an unavailable reward: expect validation feedback and no data changes.
- Submit the same form request twice with the same `request_key`: expect the second request to be idempotent, with no second deduction, transaction, or stock decrement.
- Submit two different request keys concurrently for a balance that only covers one reward: expect one success and one insufficient-points response; the balance must never become negative.
- Submit concurrently for the final unit of a stocked reward: expect one success and one out-of-stock response.
