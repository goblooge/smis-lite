# Kiosk Machine documentation

`kiosk-machine` is a SMIS plugin for registering kiosks, receiving bill/coin acceptor events, tracking cash, monitoring device state, and sending commands back to kiosk clients.

The plugin metadata in `init.php` identifies version **1.1.2** and declares `lib-telegram` as a dependency.

## Documentation map

- [Architecture](architecture.md) — components, request flows, and source layout
- [Installation and configuration](installation.md) — prerequisites, installation, settings, and first machine setup
- [Machine API](api.md) — cash, command, event, and upload interfaces
- [Database](database.md) — table responsibilities and important fields
- [Operations and troubleshooting](operations.md) — routine operation, diagnostics, and known risks

## Main capabilities

- Maintain kiosk machines and owners.
- Monitor and control every LAN kiosk from the browser-based control dashboard (`dashboard_kiosk_machine`).
- Switch the dashboard between default Online summaries (events and unclaimed cash) and Local live Java status/control, with 15-second polling.
- Accept authenticated cash events and reject duplicate or stale submissions.
- Record accepted payments, cashbox entries, raw processing logs, and revenue totals.
- Receive device heartbeat, message, denomination, route, and inventory state.
- Queue commands that a kiosk retrieves on its next poll.
- Define amount-based triggers that can enqueue kiosk commands.
- Switch a machine between normal payment and refill mode.
- Monitor money inventory and issue Telegram warnings when configured.
- View and export money activity from the administration UI.

## Where to start

For a new deployment, read [Installation and configuration](installation.md), then configure the kiosk client using [Machine API](api.md). For an existing installation, [Operations and troubleshooting](operations.md) is the quickest reference.

## Scope and source of truth

These documents describe the implementation currently present in `kiosk-machine/`. The surrounding SMIS framework supplies routing, database, policy, user, UI, and settings helpers, so exact public URLs and framework installation steps can differ between deployments.
