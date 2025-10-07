# Essential CRM API Documentation

Complete API reference for all endpoints in the Essential CRM system.

## Table of Contents

1. [Leads API](#leads-api)
2. [Activities API](#activities-api)
3. [Tasks API](#tasks-api)
4. [Templates API](#templates-api)
5. [Documents API](#documents-api)
6. [Meetings API](#meetings-api)
7. [Analytics API](#analytics-api)

---

## Authentication

Currently, the API does not require authentication. All requests should include the following header:

```
X-Requested-With: XMLHttpRequest
```

## Response Format

All API responses follow this standard format:

### Success Response
```json
{
  "success": true,
  "message": "Success message",
  "data": { /* response data */ }
}
```

### Error Response
```json
{
  "error": "Error message"
}
```

---

## Leads API

Base URL: `/api/leads.php`

### GET - Fetch Leads

#### Get All Leads
```
GET /api/leads.php
```

**Query Parameters:**
- `venue_type` (optional) - Filter by venue type
- `score_min` (optional) - Minimum score filter
- `order_by` (optional) - Column to order by (default: created_at)
- `order` (optional) - ASC or DESC (default: DESC)

**Example Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "venue_name": "Downtown Mall",
      "venue_type": "mall",
      "city": "New York",
      "state": "NY",
      "foot_traffic_estimate": 10000,
      "decision_maker": "John Smith",
      "email": "john@mall.com",
      "phone": "(555) 123-4567",
      "stage": "contacted",
      "score": 8,
      "created_at": "2025-01-15 10:30:00"
    }
  ]
}
```

#### Get Single Lead
```
GET /api/leads.php?id=1
```

**Example Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "venue_name": "Downtown Mall",
    "venue_type": "mall",
    ...
  }
}
```

#### Get Leads by Stage
```
GET /api/leads.php?stage=meeting
```

#### Search Leads
```
GET /api/leads.php?search=downtown
```

#### Get Today's Outreach Leads
```
GET /api/leads.php?todays_outreach=1&limit=25
```

Returns prioritized leads for daily outreach based on:
- Last contact date (oldest first)
- Lead score (highest first)
- Stage (new and contacted only)

#### Get Lead Statistics
```
GET /api/leads.php?stats=1
```

**Example Response:**
```json
{
  "success": true,
  "data": {
    "new": 45,
    "contacted": 30,
    "meeting": 12,
    "pilot": 8,
    "installed": 5,
    "lost": 10
  }
}
```

#### Get Conversion by Venue Type
```
GET /api/leads.php?conversion=1
```

### POST - Create Lead

```
POST /api/leads.php
Content-Type: application/json

{
  "venue_name": "Fitness Center",
  "venue_type": "gym",
  "city": "Los Angeles",
  "state": "CA",
  "decision_maker": "Jane Doe",
  "email": "jane@gym.com",
  "phone": "5551234567",
  "foot_traffic_estimate": 5000,
  "score": 7
}
```

**Required Fields:**
- `venue_name`
- `venue_type`
- `city`

**Example Response:**
```json
{
  "success": true,
  "message": "Lead created successfully",
  "data": {
    "id": 25
  }
}
```

### PUT - Update Lead

```
PUT /api/leads.php
Content-Type: application/json

{
  "id": 1,
  "score": 9,
  "notes": "Very interested, follow up next week"
}
```

### PATCH - Update Lead Stage

```
PATCH /api/leads.php
Content-Type: application/json

{
  "id": 1,
  "stage": "pilot"
}
```

**Valid Stages:**
- `new`
- `contacted`
- `meeting`
- `pilot`
- `installed`
- `lost`

### DELETE - Delete Lead

```
DELETE /api/leads.php
Content-Type: application/json

{
  "id": 1
}
```

---

## Activities API

Base URL: `/api/activities.php`

### GET - Fetch Activities

#### Get Activities for a Lead
```
GET /api/activities.php?lead_id=1
GET /api/activities.php?lead_id=1&type=email
```

#### Get Activity Timeline
```
GET /api/activities.php?timeline=1
```

#### Get Recent Activities
```
GET /api/activities.php?recent=1&limit=50
```

#### Get Activity Statistics
```
GET /api/activities.php?stats=1&start_date=2025-01-01&end_date=2025-01-31
```

### POST - Log Activity

```
POST /api/activities.php
Content-Type: application/json

{
  "lead_id": 1,
  "activity_type": "email",
  "subject": "Follow up on our conversation",
  "content": "Hi John, just following up...",
  "outcome": "neutral",
  "create_followup": true,
  "followup_days": 2
}
```

**Activity Types:**
- `email`
- `call`
- `meeting`
- `dm` (LinkedIn DM)
- `note`

**Outcomes:**
- `positive`
- `neutral`
- `negative`
- `no_response`

**Auto Follow-up:**
If `create_followup: true`, automatically creates a task for follow-up in specified days.

### PUT - Update Activity

```
PUT /api/activities.php
Content-Type: application/json

{
  "id": 10,
  "outcome": "positive",
  "content": "Updated notes..."
}
```

### DELETE - Delete Activity

```
DELETE /api/activities.php
Content-Type: application/json

{
  "id": 10
}
```

---

## Tasks API

Base URL: `/api/tasks.php`

### GET - Fetch Tasks

#### Get Single Task
```
GET /api/tasks.php?id=1
```

#### Get Tasks for a Lead
```
GET /api/tasks.php?lead_id=1
GET /api/tasks.php?lead_id=1&status=pending
```

#### Get Today's Tasks (Do List)
```
GET /api/tasks.php?today=1
```

**Example Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 5,
      "lead_id": 1,
      "task_type": "follow_up",
      "title": "Follow up on email",
      "description": "",
      "due_date": "2025-10-07",
      "priority": "high",
      "status": "pending",
      "venue_name": "Downtown Mall",
      "decision_maker": "John Smith",
      "phone": "(555) 123-4567",
      "email": "john@mall.com"
    }
  ]
}
```

#### Get Overdue Tasks
```
GET /api/tasks.php?overdue=1
```

#### Get Upcoming Tasks
```
GET /api/tasks.php?upcoming=1&days=7
```

#### Get Task Statistics
```
GET /api/tasks.php?stats=1
```

### POST - Create Task

```
POST /api/tasks.php
Content-Type: application/json

{
  "lead_id": 1,
  "task_type": "call",
  "title": "Follow up call",
  "description": "Discuss pilot agreement",
  "due_date": "2025-10-09",
  "priority": "high"
}
```

**Task Types:**
- `call`
- `email`
- `meeting`
- `follow_up`
- `other`

**Priority Levels:**
- `low`
- `medium`
- `high`

### PUT - Update Task

```
PUT /api/tasks.php
Content-Type: application/json

{
  "id": 5,
  "due_date": "2025-10-10",
  "priority": "medium"
}
```

### PATCH - Quick Actions

#### Mark as Completed
```
PATCH /api/tasks.php
Content-Type: application/json

{
  "id": 5,
  "action": "complete"
}
```

#### Snooze Task
```
PATCH /api/tasks.php
Content-Type: application/json

{
  "id": 5,
  "action": "snooze",
  "new_date": "2025-10-12"
}
```

### DELETE - Delete Task

```
DELETE /api/tasks.php
Content-Type: application/json

{
  "id": 5
}
```

---

## Templates API

Base URL: `/api/templates.php`

### GET - Fetch Templates

#### Get All Templates
```
GET /api/templates.php
```

**Example Response:**
```json
{
  "success": true,
  "data": {
    "email": [...],
    "call_script": [...],
    "linkedin_dm": [...],
    "follow_up": [...]
  }
}
```

#### Get Templates by Type
```
GET /api/templates.php?type=email
```

#### Render Template with Lead Data
```
GET /api/templates.php?render=1&template_id=1&lead_id=5
```

**Example Response:**
```json
{
  "success": true,
  "data": {
    "subject": "New Revenue Stream for Downtown Mall",
    "content": "Hi John,\n\nI'm reaching out about...",
    "template_type": "email"
  }
}
```

Variables automatically replaced:
- `{{venue_name}}`
- `{{decision_maker}}`
- `{{city}}`
- `{{foot_traffic}}`
- `{{venue_type}}`
- `{{email}}`
- `{{phone}}`
- `{{last_contact_date}}`

#### Get Usage Statistics
```
GET /api/templates.php?stats=1
```

### POST - Create Template

```
POST /api/templates.php
Content-Type: application/json

{
  "template_type": "email",
  "template_name": "Custom Outreach",
  "subject": "Opportunity for {{venue_name}}",
  "content": "Hi {{decision_maker}},\n\n...",
  "variables": ["venue_name", "decision_maker"]
}
```

### PUT - Update Template

```
PUT /api/templates.php
Content-Type: application/json

{
  "id": 1,
  "subject": "Updated subject",
  "content": "Updated content..."
}
```

### DELETE - Delete Template

```
DELETE /api/templates.php
Content-Type: application/json

{
  "id": 1
}
```

---

## Documents API

Base URL: `/api/documents.php`

### GET - Fetch Documents

#### Get Documents for a Lead
```
GET /api/documents.php?lead_id=1
GET /api/documents.php?lead_id=1&type=pilot_agreement
```

#### Get Template Documents
```
GET /api/documents.php?templates=1
GET /api/documents.php?templates=1&type=coi
```

#### Get Pilot Pack Documents
```
GET /api/documents.php?pilot_pack=1
GET /api/documents.php?pilot_pack=1&lead_id=1
```

**Document Types:**
- `flyer`
- `coi` (Certificate of Insurance)
- `w9`
- `pilot_agreement`
- `other`

#### Download Document
```
GET /api/documents.php?download=1
```

### POST - Upload Document

```
POST /api/documents.php
Content-Type: multipart/form-data

file: [file]
document_type: pilot_agreement
lead_id: 1
document_name: Pilot Agreement - Downtown Mall
```

#### Copy Template for Lead
```
POST /api/documents.php
Content-Type: application/x-www-form-urlencoded

copy_template=1&template_id=1&lead_id=5
```

### PUT - Update Document Metadata

```
PUT /api/documents.php
Content-Type: application/json

{
  "id": 10,
  "document_name": "Updated Name"
}
```

### DELETE - Delete Document

```
DELETE /api/documents.php
Content-Type: application/json

{
  "id": 10
}
```

---

## Meetings API

Base URL: `/api/meetings.php`

### GET - Fetch Meeting Details

#### Get Meeting Detail
```
GET /api/meetings.php?id=1
```

#### Get Meetings for a Lead
```
GET /api/meetings.php?lead_id=1
```

#### Get Latest Meeting for Lead
```
GET /api/meetings.php?latest=1&lead_id=1
```

#### Get Pending Pilot Sends
```
GET /api/meetings.php?pending_pilots=1
```

#### Get Discovery Answers
```
GET /api/meetings.php?discovery=1&id=1
```

#### Get ROI Calculation
```
GET /api/meetings.php?roi=1&id=1
```

#### Calculate ROI for Lead
```
GET /api/meetings.php?calculate_roi=1&lead_id=1&conversion_rate=0.02&avg_sale=15
```

**Example Response:**
```json
{
  "success": true,
  "data": {
    "foot_traffic": 10000,
    "conversion_rate": "2%",
    "daily_transactions": 200,
    "daily_revenue": 3000,
    "monthly_revenue": 90000,
    "venue_monthly_share": 45000
  }
}
```

### POST - Create Meeting Detail

```
POST /api/meetings.php
Content-Type: application/json

{
  "lead_id": 1,
  "meeting_date": "2025-10-07T14:30:00",
  "outlet_distance": "6 feet",
  "walkway_width": "8 feet",
  "notes": "Great location near main entrance"
}
```

### PUT - Update Meeting Detail

```
PUT /api/meetings.php
Content-Type: application/json

{
  "id": 1,
  "outlet_distance": "5 feet",
  "notes": "Updated notes..."
}
```

### PATCH - Quick Actions

#### Mark Pilot as Sent
```
PATCH /api/meetings.php
Content-Type: application/json

{
  "id": 1,
  "action": "mark_pilot_sent"
}
```

#### Save Discovery Answers
```
PATCH /api/meetings.php
Content-Type: application/json

{
  "id": 1,
  "action": "save_discovery",
  "answers": {
    "peak_time": "Weekends 2-6pm",
    "customer_profile": "Ages 25-45, affluent",
    "timeline": "2 weeks"
  }
}
```

#### Save ROI Calculation
```
PATCH /api/meetings.php
Content-Type: application/json

{
  "id": 1,
  "action": "save_roi",
  "roi_data": {
    "foot_traffic": 10000,
    "monthly_revenue": 90000,
    "venue_monthly_share": 45000
  }
}
```

### DELETE - Delete Meeting Detail

```
DELETE /api/meetings.php
Content-Type: application/json

{
  "id": 1
}
```

---

## Analytics API

Base URL: `/api/analytics.php`

### GET - Fetch Analytics

#### Get Today's Statistics
```
GET /api/analytics.php?today=1
```

**Example Response:**
```json
{
  "success": true,
  "data": {
    "meetings_booked": 3,
    "pilots_signed": 1,
    "installs_completed": 0,
    "leads_added": 5,
    "emails_sent": 12,
    "calls_made": 8
  }
}
```

#### Get Week Statistics
```
GET /api/analytics.php?week=1
```

#### Get Month Statistics
```
GET /api/analytics.php?month=1
```

#### Get Statistics for Date Range
```
GET /api/analytics.php?range=1&start_date=2025-01-01&end_date=2025-01-31
```

#### Get Conversion Funnel
```
GET /api/analytics.php?funnel=1
```

**Example Response:**
```json
{
  "success": true,
  "data": {
    "total_leads": 100,
    "contacted": 75,
    "meeting": 25,
    "pilot": 15,
    "installed": 8,
    "contact_rate": 75.00,
    "meeting_rate": 25.00,
    "pilot_rate": 15.00,
    "install_rate": 8.00
  }
}
```

#### Get Venue Type Performance
```
GET /api/analytics.php?venue_performance=1
```

#### Get Activity Summary
```
GET /api/analytics.php?activity_summary=1&start_date=2025-01-01&end_date=2025-01-31
```

#### Get Top Leads
```
GET /api/analytics.php?top_leads=1&limit=10
```

#### Get Complete Dashboard Summary
```
GET /api/analytics.php?dashboard=1
```

**Example Response:**
```json
{
  "success": true,
  "data": {
    "today": { /* today's stats */ },
    "week": { /* week stats */ },
    "month": { /* month stats */ },
    "funnel": { /* conversion funnel */ },
    "venue_performance": [ /* venue type stats */ ],
    "top_leads": [ /* top 5 leads */ ]
  }
}
```

#### Export to CSV
```
GET /api/analytics.php?export=1&start_date=2025-01-01&end_date=2025-01-31
```

Returns CSV file download.

### POST - Update Statistics

```
POST /api/analytics.php
Content-Type: application/json

{
  "stat_type": "emails_sent",
  "count": 1
}
```

**Stat Types:**
- `meetings_booked`
- `pilots_signed`
- `installs_completed`
- `leads_added`
- `emails_sent`
- `calls_made`

---

## Error Codes

| Code | Description |
|------|-------------|
| 200  | Success |
| 400  | Bad Request - Missing or invalid parameters |
| 404  | Not Found - Resource doesn't exist |
| 405  | Method Not Allowed |
| 500  | Internal Server Error |

---

## Rate Limiting

Currently no rate limiting is implemented. Consider implementing rate limiting in production.

---

## JavaScript SDK Usage

The Essential CRM includes a JavaScript SDK for easy API interaction:

```javascript
// Make API call
const result = await EssentialCRM.api('leads.php?id=1', 'GET');

// Create lead
const newLead = await EssentialCRM.api('leads.php', 'POST', {
  venue_name: 'New Venue',
  venue_type: 'mall',
  city: 'Chicago'
});

// Update lead
await EssentialCRM.api('leads.php', 'PUT', {
  id: 1,
  score: 9
});
```

---

## Webhooks (Future)

Webhook support is planned for future releases to enable:
- Real-time notifications
- Integration with external services
- Automated workflows

---

## Changelog

### Version 1.0 (Current)
- Initial API release
- All core endpoints implemented
- Basic error handling
- JSON response format
