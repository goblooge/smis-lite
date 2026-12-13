# Installation and configuration

## Prerequisites

- A working SMIS installation containing `smis-base`.
- A database connection exposed by the host as `$db`/`$wpdb`.
- The `lib-telegram` plugin when Telegram notifications are required. It is declared as a plugin dependency.
- A writable `smis-temp/` directory for acceptor text logs.
- A writable `smis-upload/` directory only if the legacy upload endpoint is enabled.
- Matching time and timezone configuration on the server and every kiosk. Cash events are time-window validated.

## Install or upgrade

1. Place `kiosk-machine/` in the SMIS plugin directory.
2. Enable/install it through the SMIS plugin mechanism. `install.php` loads `update.php`.
3. Confirm that the database models in `resource/database/model/` have created or upgraded all `kiosk_*` tables.
4. Confirm the direct-access records from `resource/database/data/direct.php` exist.
5. Assign an appropriate SMIS policy or use the installed **Kiosk Owner** patron profile.
6. Open **Kiosk Machine → Machine** and create a machine record.

Database changes are schema declarations rather than standalone SQL migrations. Back up the database before installing or upgrading in production.

## Create a machine

At minimum, configure:

| Field | Meaning |
| --- | --- |
| `name` | Stable identifier sent by the kiosk client |
| `code` | Shared secret used to generate cash-event hashes |
| `owner` | SMIS username responsible for the machine |
| `second_delay` | Maximum accepted age of a cash event; cash validation uses at least 10 seconds |
| `machine_currency` | Optional server-side currency override |
| `activate_trigger_command` | Whether amount triggers should be delivered to the client |
| `off_start`, `off_end` | Expected offline window used by monitoring logic |
| `revenue` | Revenue mode; `half` alternates selected trigger revenue records |

The administration form exposes additional status, contact, display, refill, QR, and notification fields.

## Application settings

These keys are read by the current code. Set them through the host settings mechanism or the plugin Settings page where available.

| Key | Default | Purpose |
| --- | --- | --- |
| `kiosk-url` | `localhost` | Kiosk service host used by test/front-page helpers |
| `kiosk-port` | `8082` | Kiosk service port |
| `kiosk-code` | `1234567890` | Code used by local kiosk helpers; replace in production |
| `kiosk-accept-test` | `0` | Accept cash messages marked as test |
| `kiosk-moneylog` | `0` | Use `kiosk_mlog` rather than raw `kiosk_money` for revenue summaries |
| `kiosk-disabled-clear-on-load` | `0` | Prevent automatic clearing of bill-acceptor tokens |
| `kiosk-machine-detection` | `config` | Select the machine detection strategy |
| `kiosk-show-payment-title` | `1` | Show the payment screen title |
| `kiosk-activate-load-video` | `0` | Use a configured loading video |
| `kiosk-load-video` | `0` | Uploaded loading video resource |
| `kiosk-load-image` | `0` | Uploaded loading image resource |
| `smis_autonomous_timezone` | `Asia/Jakarta` | Timezone label used by the dashboard |

The payment fragment also reads `boba-paypal-currency`, `boba-paypal-client-sandbox`, and `boba-paypal-client-production` when PayPal integration is present.

## Client provisioning checklist

1. Use the exact configured machine `name`.
2. Provision the same machine `code` on the client and server.
3. Synchronize the kiosk clock with the server.
4. Resolve the deployment-specific direct URLs for `kcash`, `kcommand`, and `kevent`.
5. Send a test cash event while `kiosk-accept-test=1` and verify both the response and Money Log.
6. Disable test acceptance after commissioning if it is no longer required.
7. Poll commands and send heartbeat/events at the interval expected by operations.

## Upgrade notes

The schema loader includes all model files on every update. Review local framework behavior to understand whether column changes are additive or modifying. No automated rollback is supplied.
