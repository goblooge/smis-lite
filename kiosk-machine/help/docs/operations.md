# Operations and troubleshooting

## Routine checks

- Confirm each active machine's `last_synch` advances at the expected polling interval.
- Review Money Log for rejected hashes, duplicate GUIDs, timeouts, and test-event rejection.
- Compare `kiosk_machine.cash_box` with physical cash and clear it only after reconciliation.
- Review denomination inventory (`kiosk_money_box`) and payout/cashbox routes.
- Check pending commands (`is_taken = 0`) and unusually old commands.
- Monitor database growth and daily `smis-temp/*_bill_acceptor.txt` logs.
- Confirm Telegram alerts work after changes to `lib-telegram` or channel configuration.

## Control dashboard connectivity

The dashboard performs kiosk calls in the operator's browser. If a card remains offline:

1. From the same PC and browser network, open `http://MACHINE-IP:8082/` or test the documented `get_machine` URL.
2. Confirm `kiosk_machine.ip` contains the reachable LAN IP or hostname. A custom port may be included; otherwise the dashboard uses 8082.
3. Confirm `kiosk_machine.code` matches the Java server authentication token and both clocks agree.
4. Check host firewall rules and that the GToolsuite server listener is running.
5. If SMIS is served over HTTPS while the kiosk API is HTTP, the browser may block the request as mixed content. Serve the kiosk API over trusted HTTPS or access the dashboard in a controlled HTTP/private-network deployment.

## Common failures

### `Kiosk Not Found`

The submitted `machine` does not exactly match an active `kiosk_machine.name`. Check spelling, case, and soft-delete state.

### `Time Out`

The difference between server time and the submitted timestamp exceeded the machine's allowed delay. Synchronize clocks and verify timezone handling. Increasing `second_delay` can hide network latency but also increases replay exposure.

### `Hash Rejected`

Verify the shared code and the exact signature order. Use the original minor-unit `money` value and original currency string. Do not sign the divided stored value.

### `Hash Already Saved` or `Guid Already Saved`

The client retried an event already stored. Treat this as idempotent success only after checking the earlier accepted row; do not generate a new GUID merely to force a duplicate payment through.

### `Test Not Accept`

The event contains `is_test=1` while `kiosk-accept-test` is disabled. Enable it only during controlled commissioning, or send a production event flag.

### Commands stay pending

Check that the client posts the exact machine name to `kcommand`, the direct alias resolves, and `last_synch` changes. A returned command is immediately marked taken, so transport loss after the response may require manually queuing a replacement.

### Revenue totals disagree

Check `kiosk-moneylog`. When enabled, dashboard totals come from `kiosk_mlog`; otherwise they come from `kiosk_money`. Also inspect the machine's `revenue` mode: `half` changes which ledger entries are counted.

### Incorrect machine selected

Inspect `kiosk-machine-detection` and the machine-detection logic in `function/get_bill_acceptor_money.php`. Configuration-based and automatic selection can behave differently when more than one machine exists.

## Safe reconciliation

1. Record the machine name and reconciliation time.
2. Export or query accepted money since `last_clear`.
3. Count the physical cashbox.
4. Resolve discrepancies before changing totals.
5. Use the UI clear-cashbox action, which updates `last_clear` and resets cached `cash_box`.
6. Preserve the exported report and operator identity externally if audit requirements apply.

## Security review findings

The current implementation is legacy code and should be deployed behind compensating controls:

- MD5 is used as a keyed construction rather than a modern HMAC.
- Some SQL is assembled directly from request values.
- The event, command, and upload handlers do not show request authentication in their own code.
- The upload handler accepts arbitrary filenames/content into `smis-upload/`.
- Diagnostic cash responses expose both submitted and server-generated hash details.
- Owner data includes a `password` column with a 32-character schema.
- State-changing operations are generally POST-based but do not show CSRF tokens locally.

Recommended controls:

- Require HTTPS and restrict direct endpoints by VPN, private network, mTLS, or reverse-proxy allowlists.
- Disable `kupload` unless required; if required, add authentication, MIME/extension allowlists, size limits, generated filenames, and non-executable storage.
- Migrate cash authentication to HMAC-SHA-256 with a nonce/timestamp while retaining a time-boxed compatibility mode.
- Validate every request field and use parameterized database calls.
- Avoid returning signature internals to clients in production.
- Rate-limit all direct aliases and alert on repeated rejected signatures.
- Rotate machine secrets and never keep the example/default kiosk code.
- Add acknowledgement/retry semantics to command delivery for critical device actions.

## Files to inspect during incidents

| Symptom | Primary source |
| --- | --- |
| Cash acceptance | `direct/kiosk_cash.php`, `kiosk_money`, `kiosk_money_log`, `smis-temp/*_bill_acceptor.txt` |
| Heartbeat/inventory | `direct/kiosk_event.php`, `kiosk_machine`, `kiosk_money_box` |
| Command delivery | `direct/kiosk_command.php`, `kiosk_command` |
| Trigger behavior | `direct/kiosk_command.php`, `kiosk_trigger`, `kiosk_mlog` |
| Revenue dashboard | `home.php`, `class/adapter/MachineAdapter.php` |
| Token/payment consumption | `function/get_bill_acceptor_money.php` |

## Change discipline

Test protocol changes against `resource/test/kiosk-api-test.js` and a non-production machine. Back up the database, keep server and kiosk releases compatible, and verify cash acceptance, duplicate rejection, heartbeat, command polling, and reconciliation before rollout.
