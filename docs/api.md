# Mobile API (v1)
Base URL: `https://leavemanagercp.ibrahimhamdy.net/api/v1`
Every request sends the app key in the `X-App-Key` header. The value is
`MOBILE_APP_KEY` in `.env` on the server; it is not written in this file.
Send `Accept: application/json`, and `Content-Type: application/json` on POST.
## Rate limits
| Scope | Limit |
| --- | --- |
| per `device_id` in the request body | 30 requests / minute |
| per IP address | 300 requests / minute |
`GET /holidays` and `GET /init-config` do not send a `device_id`, so they are
counted per IP address, which means 30 requests / minute for them.
Over the limit: HTTP 429 with a `Retry-After` header.
Missing or wrong key: HTTP 401 with
```json
{"status": "error", "message": "Unauthorized: Invalid or missing App Key"}
```
## GET /holidays
No parameters. Returns every holiday in the panel, oldest first.
```json
{
"data": [
{
"id": 1,
"name": "Coptic Christmas",
"start_date": "2026-01-07",
"end_date": "2026-01-07",
"days_count": 1
}
]
}
```
`id` integer, `name` string, `start_date` and `end_date` are `YYYY-MM-DD`,
`days_count` integer (end minus start, plus one).
## GET /init-config
Query: `platform` or `os_type` = `android` | `ios`, `app_version` optional.
Response 200: `{"success": true, "data": {...}}` where `data` has
`is_maintenance`, `needs_force_update`, `needs_optional_update`,
`maintenance_message`, `release_notes`, `store_url`, and the older keys
`maintenance_mode`, `latest_version`, `min_required_version`.
## POST /devices/sync
Body: `device_id` (or `remote_id`), `os_type`, `fcm_token`, `app_version`.
Response 200: `{"success": true, "data": {...}, "message": "..."}`.
A bad body returns 422 with the validation errors.
## POST /notifications/track
Body: `notification_id` integer, `device_id` string, `event` = `OPENED` or
`DELIVERED`. Sending the same event twice is ignored.
Response 200: `{"success": true, "message": "Event recorded"}`.