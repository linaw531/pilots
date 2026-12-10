# Pilot API

## Health

```http
GET /health
```

Tidak memerlukan Bearer token.

## Protected resources

```http
Authorization: Bearer <API_BEARER_TOKEN>
```

- `GET|POST /api/pilots`
- `GET|PUT|PATCH|DELETE /api/pilots/{id}`
- `GET|POST /api/countries`
- `GET|PUT|PATCH|DELETE /api/countries/{id}`
- `GET|POST /api/ranks`
- `GET|PUT|PATCH|DELETE /api/ranks/{id}`

## UI integration

GSG mengakses `/api/pilots` server-side. Bearer token hanya ada pada environment GSG dan Pilot, tidak ada pada browser.
