# Architecture

## Runtime context

The project is a plugin, not a standalone application. It expects the host SMIS runtime to provide globals such as `$db`, `$user`, `$NAVIGATOR`, and `$PLUGINS`, plus framework classes including `Plugin`, `Policy`, `DBTable`, `DBCreator`, and `DirectAccessManager`.

```text
Kiosk hardware/client
  |-- cash event ----------> kcash ----> validation ----> kiosk_money
  |                                      |               kiosk_money_log
  |                                      +-------------> kiosk_cashbox (optional)
  |-- event/heartbeat -----> kevent ---> machine/message/box state
  |-- command poll --------> kcommand -> oldest queued command
  |<------------------------------------ command + params

SMIS administrator UI
  |-- browser dashboard ---> local kiosk HTTP server (:8082)
  |-- machine/owner/settings management
  |-- command and refill actions
  +-- money, cashbox, customer, and diagnostic reports
```

The names `kcash`, `kcommand`, `kevent`, and `kupload` are direct-access aliases registered in `resource/database/data/direct.php`. Their full URLs are determined by the host framework.

## Important entry points

| File or directory | Responsibility |
| --- | --- |
| `init.php` | Plugin metadata and dependency declaration |
| `install.php` | Runs the plugin update/database installation |
| `update.php` | Loads every database model |
| `index.php` | Maps policy names to modules and snippets |
| `navigation.php` | Adds Machine, Owner, Test, Money, Settings, and Key Maker menus |
| `direct/` | Machine-facing direct endpoints |
| `module/` | Main administration pages |
| `snippet/` | Small actions and reusable UI endpoints |
| `class/dbtable/` | Table-specific wrappers |
| `class/responder/` | Form persistence behavior |
| `resource/database/model/` | Schema declarations |
| `resource/php/` | AJAX/report fragments |
| `resource/js/` | Browser behavior and kiosk client helper |
| `cronjob/cronjob.php` | Periodic machine/inventory checks |

## Browser control dashboard

`module/dashboard_kiosk_machine.php` lists the kiosk machines visible to the current user as horizontally arranged cards. Kiosk Owner users see only machines assigned to their username. The browser requests a short-lived signature from the authenticated dashboard page, then calls the Java HTTP service at the machine's configured `ip` (port 8082 unless the field includes another port). The machine `code` is used server-side to calculate `MD5(authdate + "#" + code)` and is never included in the page markup or JSON response.

Each card polls `fetch_status`, renders service and subsystem state, and provides machine, service, and command controls. Results and connection errors are appended to that card's activity panel. This topology requires the operator's browser—not only the web server—to be on a network that can reach the configured kiosk addresses. The Java handler supplies CORS headers for these cross-origin calls.

The dashboard has two data-source modes. **Online** (the default) reads the central `kiosk_event_log` and `kiosk_money` tables through the authenticated `KioskDashboardDBResponder`; it shows the latest Error and Warning per machine (Exit/System Exit events are ignored), including event time, plus money rows with `status=0` (unclaimed) from only the previous 48 hours. The unclaimed total uses the framework `money-only` formatter with two decimal places. A recent Error (under 10 minutes) blinks; Warnings remain steady. Dispense failures and “Can't pay exact amount” messages are treated as Warnings. **Local** uses the signed browser-to-Java request above and exposes the complete live machine status and controls. Use Local when the operator is on the kiosk LAN. Both modes refresh every 15 seconds and can be refreshed immediately with **Refresh all**. Online requests are handled by the `online_status` TableAction super-command and remain protected by the normal dashboard policy.

## Cash acceptance flow

1. The client submits a cash event with a machine name, timestamp, amount in minor units, currency, test flag, and MD5 hash.
2. The server finds the machine and checks whether test events are enabled.
3. It rejects events older than the configured machine delay (with a minimum acceptance window of 10 seconds).
4. It calculates `MD5(code-machine-timestamp-money-currency)` and compares it with the submitted hash.
5. It rejects duplicate hashes and, when supplied, duplicate GUIDs.
6. It inserts the accepted event in `kiosk_money`, updates machine revenue/cash totals, and optionally records a cashbox entry.
7. It always writes a processing attempt to `kiosk_money_log` and appends a daily text log under `smis-temp/` when writable.
8. **Real-time WebSocket Broadcast**: Immediately after inserting into `kiosk_money`, the server dispatches a targeted public broker event via `MessageBrokerManager`:
   - Event name: `cash-inserted-<MACHINE_NAME>` under module `kiosk-machine` (`is_public = 1`, `need_confirm = 0`).
   - WebSocket channel: `public:kiosk-machine_cash-inserted-<MACHINE_NAME>`.
   - Payload: `{"machine": "<MACHINE_NAME>", "money": <FLOAT>, "currency": "<CURRENCY>", "timestamp": <UNIX_TIMESTAMP>}`.
   - Because the event is targeted per machine, other kiosk terminals never receive network traffic for machines they do not own.
   - Unauthenticated kiosk frontpage clients can subscribe to this channel without logging in because it starts with the `public:` prefix.
   - A generic fallback event `cash_inserted` is also emitted for administrative monitoring.

The stored `money` value is the submitted integer divided by 100. For example, `money=1250` is stored as `12.5`.

## Command flow

Commands are stored in `kiosk_command`. On each command poll, the server selects the oldest row for that machine where `is_taken = 0`, returns its `command` and `params`, and marks it taken. The same request updates `kiosk_machine.last_synch`.

In addition to traditional FIFO polling, commands are dispatched in **real time** via `MessageBrokerManager`:
- Whenever a command is created in `snippet/add_command.php` or `SyncEventMaker::addCommand()`, the system also triggers broker event `machine-event-<MACHINE_NAME>` (`is_public = 0`, `need_confirm = 0`).
- If the kiosk is actively connected over WebSocket (`wss://`), the command payload is pushed immediately without waiting for the next polling interval.
- The `kiosk_command` table remains intact so that if WebSocket is disconnected or marked Dead, standard HTTP polling acts as seamless failover.

## Kiosk user identity & token generation

To safely authenticate kiosk hardware without embedding global credentials:
1. In `module/machine.php`, the **Generate Token** action invokes `snippet/generate_token.php`.
2. It provisions an SMIS user (`smis_adm_user`) matching `username = kiosk_machine.name`, `password = kiosk_machine.code`, and patron `kiosk`.
3. It registers a dedicated private broker event `machine-event-<MACHINE_NAME>` via `MessageBrokerManager`.
4. It subscribes the kiosk user directly to its dedicated event.
5. The patron template `kiosk` carries empty subscriptions (`event_subscribed = []`), allowing each kiosk user to retain and customize its own subscriptions without template override.
6. The kiosk hardware desktop client authenticates via HTTP `kauth` to obtain a session token before establishing its WebSocket connection.

Refill/payment mode changes use `snippet/refill_payment.php`. The snippet updates `kiosk_machine.refill` and queues `spo_scs_enable` for refill or `spo_scs_disable` for payment through `SyncEventMaker`; the helper explicitly writes `is_taken=0` so the Java client can consume the command.

Switching back to payment records `kiosk_machine.refill_off_time` (and refill enable records `refill_last_by`). `direct/kiosk_cash.php` decides refill vs payment via `function/kiosk_refill_mode.php`: a deposit whose device timestamp is before the switch, or within the `kiosk-refill-grace-second` window after it (default 30s), is still saved as refill (`status=1`, `tax_bind='Refill By ...'`). This prevents late bill/coin reports from the refill session from becoming unclaimed `status=0` money that the next cash customer would receive.


The kiosk dashboard also exposes the same mode switch per machine. Online polling identifies refill money as rows with `status=1` whose `tax_bind` starts with `Refill By `, limited to the last 24 hours. It also reports total money received from all rows in the previous 48 hours. Switching mode from the dashboard updates the flag and queues the corresponding controller command.

After polling, recent inserted money may also match a row in `kiosk_trigger`. The highest qualifying amount is selected first. Depending on `activate_trigger_command`, its `params` value is queued for client pickup or immediately recorded as taken.

## Event and inventory flow

The event endpoint receives a JSON message list and denomination status list. It updates the machine's synchronization data and persists device messages/status. Inventory thresholds can cause Telegram warnings. It can also enqueue route-correction commands such as `coin_to_cashbox`, `note_to_cashbox`, `coin_to_payout`, or `note_to_payout`.

## Money token helpers

`function/get_bill_acceptor_money.php` groups unconsumed accepted-money rows by machine. It provides totals, per-currency lists, token assignment, change deduction, clearing, last-payment timing, and machine auto-detection. Other plugins can use these functions to consume a payment without directly querying the money tables.

## Access control

Administrative pages use the host `Policy` system and default to restricted access. A patron profile named **Kiosk Owner** receives access to home, machine, kiosk money, and owner areas. Direct machine interfaces are registered separately through `DirectAccessManager` and therefore must be protected at the protocol and deployment layers.
