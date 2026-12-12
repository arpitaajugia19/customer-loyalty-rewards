# Architecture

## Stack and reasons

| Part | Choice | Reason |
|---|---|---|
| Backend | PHP 8 | Runs directly in XAMPP with no build step |
| Database | MySQL/MariaDB | Transactions and unique keys prevent double use |
| Frontend | HTML and CSS | The pages are simple forms and tables |
| Database access | PDO prepared statements | Protects against SQL injection |

## System diagram

```mermaid
flowchart LR
  C[Customer browser] --> P[PHP pages on Apache]
  A[Owner browser] --> P
  P --> D[(MySQL: loyalty_db)]
```

## Code redemption

```mermaid
flowchart TD
  S[Customer enters code] --> L{5 wrong tries in 15 minutes?}
  L -- Yes --> W[Ask to wait]
  L -- No --> U{Code unused and batch dispatched?}
  U -- Yes --> O[Mark redeemed and add points]
  U -- No --> E[Show error]
  O --> G[Log the attempt]
  E --> G
```

## Data model

```mermaid
erDiagram
  products ||--o{ batches : has
  batches ||--o{ codes : contains
  users ||--o{ codes : redeems
  users ||--o{ points_ledger : owns
  users ||--o{ redemptions : requests
  rewards ||--o{ redemptions : "is requested in"
  codes ||--o| points_ledger : earns
  redemptions ||--o{ points_ledger : "spends or refunds"
  users ||--o{ attempt_logs : makes
```

## Key decisions

- A points balance is the sum of `points_ledger`, so the full history is kept.
- A code is checked and marked in one `UPDATE`, so two requests cannot both use it.
- A reward request locks the user row, so the same points cannot be spent twice.
