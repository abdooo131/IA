# Shiply order tester

Sends random test orders to the Shiply Merchant API from several API keys at the same time.
Nothing to fill in by hand: names, phones, addresses, packages and amounts are generated.

## Setup (once)

1. Install Node 18 or newer.
2. Put your keys in `keys.txt` next to the script, one per line (see `keys.example.txt`).
   `keys.txt` is git ignored. Never commit keys.

## Run

```bash
node send-orders.js
```

| Option | What it does |
|---|---|
| `--rounds 10` | Number of rounds (default 3). Every key sends at the same time in each round. |
| `--forever` | Keep sending until Ctrl+C. |
| `--every 2` | Seconds between rounds (default 5). |
| `--per-key 3` | Orders each key sends per round (default 1). |
| `--types deliver,exchange` | Order types to mix (default mostly deliver, plus exchange and cash_collection). |
| `--keep` | Leave the orders in the system. Without it every order is cancelled right after it is created and read back. |

What happens for each order: create (POST /orders), read it back (GET /orders/{id}), then cancel it
(unless `--keep`). Bad keys are found with GET /me first and skipped. Rate limits (429) and server
errors are retried. A table per key is printed at the end and the full log is saved to `results/`.

**Live keys create real shipments** that are picked up and billed. Without `--keep` they are cancelled
before pickup, but use `ec_test_` keys when you only want to test the integration.

Point it at another server with `SHIPLY_BASE_URL=http://localhost:8000/api/v1`, or pass keys with
`SHIPLY_KEYS=key1,key2`.
