# Machine API

## Routing

Machine-facing handlers are registered with the host's `DirectAccessManager`:

| Alias | Method used by code | Handler |
| --- | --- | --- |
| `kcash` | GET | `direct/kiosk_cash.php` |
| `kcommand` | POST | `direct/kiosk_command.php` |
| `kevent` | POST | `direct/kiosk_event.php` |
| `kupload` | multipart upload | `direct/kiosk_file_upload.php` |
| `kauth` | POST | `direct/kiosk_auth.php` |

The SMIS deployment determines the public URL corresponding to each alias. Examples below use `<kcash-url>`, `<kcommand-url>`, `<kevent-url>`, and `<kauth-url>` placeholders.

## Kiosk HTTP Authentication (`kauth`)

Provides secure, credential-based session negotiation for desktop kiosk clients connecting to SMIS WebSockets.

### Parameters (POST)

| Parameter | Required | Description |
| --- | --- | --- |
| `username` | yes | Machine username (matches `kiosk_machine.name`) |
| `password` | yes | Machine secret code (matches `kiosk_machine.code`) |
| `machine` | no | Target machine name (defaults to `username`) |

### Response (200 OK)

```json
{
  "status": "success",
  "code": 200,
  "session_id": "a1b2c3d4e5f6...",
  "username": "KIOSK_1",
  "machine": "KIOSK_1",
  "event_name": "machine-event-KIOSK_1",
  "patron": "kiosk",
  "message": "Authentication successful."
}
```

The returned `session_id` is then passed as query parameter when upgrading to `wss://<host>/websocket?session_id=<session_id>`. Passwords are never sent across WebSocket frames. Invalid credentials return HTTP 401 Unauthorized.

## Submit cash (`kcash`)

### Parameters

| Query parameter | Required | Description |
| --- | --- | --- |
| `money` | yes | Integer amount in minor units; the server divides it by 100 |
| `currency` | yes | Currency text included in the signature; may be overridden before storage by machine configuration |
| `timestamp` | yes | Client timestamp parseable by PHP `strtotime` |
| `hash` | yes | Lowercase MD5 described below |
| `machine` | yes | Exact `kiosk_machine.name` |
| `is_test` | yes | `1` for a test event, otherwise `0` |
| `guid` | no | Unique event ID used for duplicate rejection |
| `state` | no | `cashbox` also inserts into `kiosk_cashbox` |
| `closed` | no | `1` performs the close/clear-token flow instead of accepting cash |

### Signature

For a normal event:

```text
md5(code + "-" + machine + "-" + timestamp + "-" + money + "-" + currency)
```

`money` must be exactly the original query value, before division by 100.

For `closed=1`:

```text
md5(code + "-" + machine + "-" + timestamp)
```

### Example

```text
code      = secret123
machine   = kiosk-01
timestamp = 2026-08-11 14:30:00
money     = 10000
currency  = IDR

source = secret123-kiosk-01-2026-08-11 14:30:00-10000-IDR
hash   = md5(source)
```

```bash
curl --get '<kcash-url>' \
  --data-urlencode 'machine=kiosk-01' \
  --data-urlencode 'timestamp=2026-08-11 14:30:00' \
  --data-urlencode 'money=10000' \
  --data-urlencode 'currency=IDR' \
  --data-urlencode 'is_test=0' \
  --data-urlencode 'guid=unique-event-id' \
  --data-urlencode 'hash=<calculated-md5>'
```

The response is plain-text diagnostic output. Success contains `Success : Coin/Money Accepted`; failures describe conditions such as unknown kiosk, timeout, rejected hash, duplicate hash/GUID, or disabled test acceptance. Consumers should not expect JSON.

### WebSocket Real-time Broadcast

Upon successful insertion into `kiosk_money`, the server broadcasts real-time events via `MessageBrokerManager`:
* **Targeted Event**: `cash-inserted-<MACHINE_NAME>` under module `kiosk-machine` (WSS channel: `public:kiosk-machine_cash-inserted-<MACHINE_NAME>`).
* **Fallback Event**: `cash_inserted` under module `kiosk-machine` (WSS channel: `public:kiosk-machine_cash_inserted`).

**WSS Broadcast Payload:**
```json
{
  "machine": "kiosk-01",
  "money": 100.0,
  "currency": "IDR",
  "timestamp": 1794759000
}
```

Frontpage kiosks subscribe dynamically using:
```javascript
eventPooler.addPublicPoolEvent("kiosk-machine", "cash-inserted-" + machineName, callback);
```
Unauthenticated kiosk browsers do not require login sessions to subscribe because the channel starts with `public:`. Multi-kiosk deployments remain completely isolated as each physical terminal only subscribes to its own machine-specific channel.

## Poll command (`kcommand`)

Send form data containing `machine`:

```bash
curl -X POST '<kcommand-url>' --data 'machine=kiosk-01'
```

When a command exists, the response is JSON:

```json
{"command":"coin_to_payout","params":"1000"}
```

When none exists, the handler prints `null`. Polling also updates `last_synch` and evaluates amount triggers. Only the oldest untaken command is returned per request.

## Submit event/heartbeat (`kevent`)

The handler expects form-encoded POST fields:

| Field | Required | Description |
| --- | --- | --- |
| `machine` | yes | Machine name |
| `settings` | conditional | Machine settings text/value stored with heartbeat data |
| `message` | normal event | JSON-encoded device message data |
| `money_status` | normal event | JSON-encoded denomination/inventory data |
| `is_local_command` | no | `1` chains into command polling after processing |

The exact JSON keys used by a kiosk must match `direct/kiosk_event.php`; the endpoint updates machine state, message/event records, and money-box inventory. Its normal success response is `1`. When `is_local_command=1`, the command endpoint response is produced instead.

## File upload (`kupload`)

The legacy upload handler expects a multipart field named `uploadedfile` and moves it to `smis-upload/` using the supplied basename.

```bash
curl -X POST '<kupload-url>' -F 'uploadedfile=@photo.jpg'
```

This endpoint has no file type, size, authorization, or collision controls in the handler. Keep it disabled or protected by a trusted network/reverse proxy unless the implementation is hardened.

## Protocol limitations

- Cash authentication uses MD5 and a shared secret, but event and command handlers do not implement an equivalent signature in their files.
- Inputs are read directly from request globals in several handlers.
- Responses mix plain text, JSON, and sentinel values.
- The command retrieval operation marks a command taken before client acknowledgement.
- The endpoint code does not set explicit HTTP status codes for application errors.

Use HTTPS, network restrictions, request limits, server-side logging, and unique GUIDs. Do not expose these interfaces directly to an untrusted public network.
