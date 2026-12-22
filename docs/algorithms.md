# Domain algorithms

1. The Buyer captures one current offer revision per supplier. During evaluation the latest revision is selected, while the exact revision id is saved in the snapshot.
2. Screen each offer. Missing required comparison data is `pending`. Confirmed mandatory failure is `excluded`. Only complete, compliant offers are `eligible`.
3. Delivered cost is unit price × round quantity + confirmed tax + confirmed freight. Unknown values never become zero.
4. For a benefit criterion, `s=(x-L)/(U-L)`; for a cost criterion, `s=(U-x)/(U-L)`. Clamp to 0–1, multiply by percentage-point weight, sum, and round the total once to six decimals.
5. Zero eligible offers get no score or recommendation. One eligible offer gets a score and no rank. Two or more get competition ranks; equal six-decimal totals share a rank.
6. A reviewer may select, defer or reject. Selection must point to an eligible score in that run. The reason field is retained for deferrals, rejections, ties, single-offer decisions and lower-ranked selections.

Evaluation is transaction-owned: authorize, lock round, reuse an existing request-key run if present, load the approved profile, capture offers, screen/score, persist snapshot and score rows, then commit.

## Sensitivity verification

With the approved bounds and weights 55, 15, 20 and 10, the isolated
sensitivity fixture returns Supplier A 67.500000, Supplier B 71.333333 and
Supplier C 72.750000. This fixture does not overwrite the seeded baseline
evaluation, which remains 60.000000, 77.333333 and 72.000000.
