## API Reference

All endpoints are server-rendered friendly and return JSON. Authentication is cookie-based session after login; for API access, use a bearer token. See `docs/openapi.yaml` for a formal spec.

Base URL: `/api`

### Auth
- `POST /auth/login` — Authenticate and start a session
  - Body: `{ email, password }`
  - 200: `{ token, user }`
- `POST /auth/logout` — End session

### Leads
- `GET /leads` — List leads with filters
  - Query: `stage, venue_type, q, sort, limit, offset`
  - 200: `{ items: Lead[], total }`
- `POST /leads` — Create a lead
  - Body: `venue_name, venue_type, city, foot_traffic_daily_estimate, decision_maker_*, email, phone, score, fit_notes`
  - 201: `Lead`
- `GET /leads/{id}` — Get lead by id
- `PUT /leads/{id}` — Update lead fields
- `DELETE /leads/{id}` — Delete lead (soft delete optional)
- `POST /leads/{id}/stage` — Update stage
  - Body: `{ stage }`

### Activities
- `GET /leads/{leadId}/activities` — List activities for a lead
- `POST /leads/{leadId}/activities` — Create activity (email, call, dm, meeting)
- `GET /activities/{id}` — Get activity

### Meetings
- `POST /leads/{leadId}/meetings` — Schedule or log a meeting
- `GET /leads/{leadId}/meetings` — List meetings for a lead
- `GET /meetings/{id}` — Get meeting details
- `POST /meetings/{id}/agreement` — Generate and send 30-day pilot agreement
- `POST /meetings/{id}/photo` — Upload spot photo

### Documents
- `GET /leads/{leadId}/documents` — List lead documents
- `POST /leads/{leadId}/documents` — Upload a document (multipart/form-data)
- `GET /documents/{id}` — Download/stream document

### Tasks
- `GET /tasks/today` — Get "Today’s 25" prioritized tasks
- `POST /leads/{leadId}/tasks` — Create task
- `PUT /tasks/{id}` — Update task status or due_at

### Templates
- `GET /templates` — List templates (active)
- `POST /templates` — Create template
- `PUT /templates/{id}` — Update template
- `POST /templates/{id}/render` — Render with merge fields for a given lead

### Analytics
- `GET /analytics/summary` — Meetings booked, pilots signed, installs live
- `GET /analytics/conversion-by-venue-type` — Conversion rates by venue type

### CSV
- `POST /leads/import` — CSV import
- `GET /leads/export` — CSV export with filters

### Error model
All errors return JSON:
```json
{ "error": { "code": "string", "message": "string", "details": {} } }
```

### Rate limits
Reasonable defaults (e.g., 120 req/min per token). Adjustable via config.

