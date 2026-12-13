# Database reference

All plugin tables use the `kiosk_` prefix. Framework-provided base columns (for example IDs and soft-delete metadata) may be added by `DBCreator` and are not repeated here.

## Core tables

| Table | Purpose | Important fields |
| --- | --- | --- |
| `kiosk_machine` | Machine configuration and cached totals/status | `name`, `code`, `owner`, `second_delay`, `last_synch`, `cash_box`, `machine_currency`, `refill` |
| `kiosk_owner` | Plugin owner profile linked to a username | `name`, `username`, `phone`, `email`, `password` |
| `kiosk_command` | FIFO command queue | `c_time`, `command`, `params`, `machine`, `is_taken`, `user` |
| `kiosk_trigger` | Amount-based machine triggers | `id_machine`, `invoked`, `params`, `amount` |

## Money and inventory tables

| Table | Purpose | Important fields |
| --- | --- | --- |
| `kiosk_money` | Accepted money events | `money`, `currency`, `gen_hash`, `guid`, `machine`, `dtime`, `status`, `tax_bind`, `menu` |
| `kiosk_money_log` | Every cash submission attempt and diagnostic result | `money`, `currency`, `gen_hash`, `guid`, `machine`, `status`, `dlog` |
| `kiosk_cashbox` | Accepted events explicitly reported with cashbox state | `money`, `currency`, `gen_hash`, `guid`, `machine`, `dtime` |
| `kiosk_money_box` | Denomination inventory and route thresholds | `money`, `stored_box`, `route`, `currency`, `machine`, `type`, `min_item`, `max_item` |
| `kiosk_mlog` | Trigger/customer consumption ledger used by alternate revenue mode | `money`, `machine`, `ctime`, `pick` |
| `kiosk_machine_status` | Per-denomination current device state | `money`, `payout`, `cashbox`, `is_inhibited`, `route`, `min`, `max`, `kiosk` |

`kiosk_money.status` is overloaded by workflow: schema comments describe 0 as not taken and 1 as taken, while refill submissions are inserted with status 1 and `tax_bind` set to the refilling user. Treat it as a legacy workflow flag rather than a simple payment-success field.

## Monitoring and log tables

| Table | Purpose | Important fields |
| --- | --- | --- |
| `kiosk_event_log` | Structured kiosk events | `ctime`, `title`, `status`, `message`, `machine` |
| `kiosk_machine_log` | Machine access/photo/menu history | `c_time`, `photo`, `menu`, `kiosk` |
| `kiosk_machine_message` | Current/history device messages | `c_time`, `priority`, `title`, `message`, `kiosk`, `is_clear` |
| `kiosk_trigger_log` | Trigger execution history | `ctime`, `machine`, `price`, `triger`, `id_trigger` |

## Key relationships

Relationships are implemented in application code and string identifiers rather than declared foreign keys in these model files:

- `kiosk_trigger.id_machine` → `kiosk_machine.id`
- Most `machine` fields → `kiosk_machine.name`
- `kiosk_machine.owner` → SMIS username / `kiosk_owner.username`
- `kiosk_money.id_access_log` → an external access-log record

Machine names therefore behave as durable keys. Renaming a machine can orphan historical rows unless every related table is migrated.

## Retention and indexes

The source does not define a retention policy. High-volume installations should establish backup and archival rules for `kiosk_money_log`, `kiosk_money`, event/message logs, and daily files in `smis-temp/`.

Before adding indexes, inspect the schema produced by the host framework. Common query paths would benefit from indexes such as:

- `kiosk_command(machine, is_taken, c_time)`
- `kiosk_money(machine, dtime)` and unique `gen_hash`/`guid` where legacy data permits
- `kiosk_money_log(machine, dtime, status)`
- `kiosk_mlog(machine, ctime)`
- `kiosk_money_box(machine, route)`

These are operational recommendations, not indexes currently declared by the plugin.
