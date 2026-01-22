# Inventory Reservation System

Event-driven inventory reservation flow for the Senior Laravel Developer test assignment.

## Overview

The system creates an order with status `pending`, dispatches an `OrderCreated` event after the transaction commits, and asynchronously reserves inventory. If stock is insufficient, a supplier reservation is created and delivery status is polled with delayed retries.

## Event Flow

1. `POST /api/order` creates an order in `pending` status and emits `OrderCreated` after commit.
2. Reservation job checks stock:
   - Sufficient stock: reserve inventory, add inventory movement, set order to `reserved`.
   - Insufficient stock: create supplier reservation, set order to `awaiting_restock`.
3. Supplier integration:
   - `POST /supplier/reserve` returns `accepted` and a reference.
   - Acceptance does not guarantee delivery.
4. Delivery status polling (delayed ~15s):
   - `ok` -> restock + reserve inventory, order becomes `reserved`.
   - `fail` -> order becomes `failed`.
   - `delayed` -> retry up to 2 times, then mark `failed`.

## Error Handling Strategy

- Order creation uses a database transaction; events are dispatched after commit.
- Reservation and supplier checks run in queued jobs with explicit state transitions.
- Supplier failures or unexpected responses move orders to `failed` and are logged for audit.
- Delayed delivery checks enforce a strict retry limit to avoid infinite loops.

## API Endpoints

- `POST /api/order`
- `GET /api/orders/{id}`
- `GET /api/inventory/{sku}/movements`
- `POST /supplier/reserve`
- `GET /supplier/status/{ref}`

## Postman Collection

Use `postman/InventoryReservation.postman_collection.json`. Set `base_url` to your local host.

## Production Improvements

- Add idempotency keys for order creation and reservation jobs.
- Implement exponential backoff and circuit breakers for supplier calls.
- Add structured logs, tracing, and metrics around order and inventory state transitions.
- Enforce authentication and rate limiting on API and supplier endpoints.
- Introduce dead-letter queues and alerting for failed jobs.
