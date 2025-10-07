# Essential CRM - API Documentation

## Overview

Essential CRM is a lightweight, server-rendered PHP application built for managing venue leads and converting them into Essentia placements. The system uses a classic LAMP stack (Linux, Apache, MySQL, PHP) with jQuery for client-side interactions.

## Base URL
```
https://your-domain.com/crm/
```

## Authentication
All API endpoints require authentication via session-based login.

## API Endpoints

### Lead Management

#### GET /api/leads
Retrieve all leads with optional filtering and sorting.

**Parameters:**
- `stage` (optional): Filter by stage (new, contacted, meeting, pilot, installed, lost)
- `venue_type` (optional): Filter by venue type (mall, gym, hotel, etc.)
- `city` (optional): Filter by city
- `sort` (optional): Sort field (name, foot_traffic, score, stage, created_date)
- `order` (optional): Sort order (asc, desc)

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "venue_name": "Downtown Mall",
      "venue_type": "mall",
      "city": "Austin",
      "foot_traffic": 10000,
      "decision_maker": "John Smith",
      "email": "john@downtownmall.com",
      "phone": "555-0123",
      "stage": "meeting",
      "score": 85,
      "notes": "High foot traffic, good location",
      "created_date": "2024-01-15",
      "last_contact": "2024-01-20"
    }
  ],
  "total": 200
}
```

#### GET /api/leads/{id}
Retrieve a specific lead by ID.

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "venue_name": "Downtown Mall",
    "venue_type": "mall",
    "city": "Austin",
    "foot_traffic": 10000,
    "decision_maker": "John Smith",
    "email": "john@downtownmall.com",
    "phone": "555-0123",
    "stage": "meeting",
    "score": 85,
    "notes": "High foot traffic, good location",
    "created_date": "2024-01-15",
    "last_contact": "2024-01-20",
    "activities": [
      {
        "id": 1,
        "type": "email",
        "subject": "Initial Outreach",
        "date": "2024-01-15",
        "outcome": "sent"
      }
    ]
  }
}
```

#### POST /api/leads
Create a new lead.

**Request Body:**
```json
{
  "venue_name": "New Venue",
  "venue_type": "gym",
  "city": "Dallas",
  "foot_traffic": 5000,
  "decision_maker": "Jane Doe",
  "email": "jane@newvenue.com",
  "phone": "555-0456",
  "notes": "Initial lead from referral"
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 201,
    "venue_name": "New Venue",
    "stage": "new",
    "created_date": "2024-01-21"
  }
}
```

#### PUT /api/leads/{id}
Update an existing lead.

**Request Body:**
```json
{
  "stage": "contacted",
  "score": 75,
  "notes": "Initial contact made, interested in meeting"
}
```

#### DELETE /api/leads/{id}
Delete a lead (soft delete - moves to 'lost' stage).

### Activity Management

#### GET /api/leads/{id}/activities
Retrieve all activities for a specific lead.

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "type": "email",
      "subject": "Initial Outreach",
      "content": "Hello John, I'd like to discuss...",
      "date": "2024-01-15 10:30:00",
      "outcome": "sent",
      "next_action": "follow_up_call",
      "next_action_date": "2024-01-17"
    }
  ]
}
```

#### POST /api/leads/{id}/activities
Create a new activity for a lead.

**Request Body:**
```json
{
  "type": "call",
  "subject": "Follow-up Call",
  "content": "Discussed pilot program details",
  "outcome": "positive",
  "next_action": "send_agreement",
  "next_action_date": "2024-01-22"
}
```

### Meeting Mode

#### GET /api/meeting/{lead_id}
Get meeting mode data for a lead.

**Response:**
```json
{
  "success": true,
  "data": {
    "lead": {
      "id": 1,
      "venue_name": "Downtown Mall",
      "foot_traffic": 10000
    },
    "talk_track": [
      "Introduce Essentia concept",
      "Explain guest benefits",
      "Discuss venue benefits",
      "Demo the machine",
      "Calculate ROI",
      "Propose pilot program"
    ],
    "checklist": [
      "Take photo of proposed location",
      "Measure outlet distance",
      "Check walkway width",
      "Get decision maker contact info",
      "Schedule follow-up"
    ],
    "roi_calculator": {
      "daily_guests": 10000,
      "conversion_rate": 0.02,
      "average_transaction": 15.00,
      "venue_share": 0.30,
      "projected_daily_revenue": 90.00
    }
  }
}
```

#### POST /api/meeting/{lead_id}/photo
Upload a photo of the proposed location.

**Request:** Multipart form data with photo file

**Response:**
```json
{
  "success": true,
  "data": {
    "photo_url": "/uploads/meetings/lead_1_20240121_143022.jpg",
    "location_notes": "Near food court entrance"
  }
}
```

#### POST /api/meeting/{lead_id}/measurements
Record location measurements.

**Request Body:**
```json
{
  "outlet_distance": 8.5,
  "walkway_width": 4.0,
  "ceiling_height": 9.0,
  "location_notes": "Perfect spot near escalator"
}
```

### Document Management

#### GET /api/documents
Retrieve all available documents.

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Essentia One-Pager",
      "type": "flyer",
      "file_path": "/documents/essentia_onepager.pdf",
      "description": "Overview of Essentia machine and benefits"
    },
    {
      "id": 2,
      "name": "Certificate of Insurance",
      "type": "legal",
      "file_path": "/documents/coi_2024.pdf",
      "description": "Current COI for all installations"
    }
  ]
}
```

#### POST /api/leads/{id}/send-pilot-pack
Send the pilot agreement package to a lead.

**Request Body:**
```json
{
  "documents": ["pilot_agreement", "coi", "w9"],
  "custom_message": "Thanks for your time today. Here's the pilot agreement we discussed."
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "email_sent": true,
    "documents_attached": 3,
    "tracking_id": "pilot_pack_001"
  }
}
```

### Template System

#### GET /api/templates
Retrieve all communication templates.

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Initial Email",
      "type": "email",
      "subject": "New Revenue Opportunity - {{venue_name}}",
      "content": "Hi {{decision_maker}}, I wanted to reach out about a new revenue opportunity for {{venue_name}}...",
      "variables": ["venue_name", "decision_maker", "city"]
    },
    {
      "id": 2,
      "name": "Follow-up Call Script",
      "type": "call",
      "content": "Hi {{decision_maker}}, I'm calling to follow up on my email about the Essentia opportunity...",
      "variables": ["decision_maker", "venue_name"]
    }
  ]
}
```

#### POST /api/templates/{id}/send
Send a template to a lead with variable substitution.

**Request Body:**
```json
{
  "lead_id": 1,
  "custom_variables": {
    "venue_name": "Downtown Mall",
    "decision_maker": "John Smith"
  },
  "custom_message": "Additional personalized note"
}
```

### Task Management

#### GET /api/tasks/today
Get today's tasks (Today's 25).

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "type": "email",
      "lead_id": 5,
      "lead_name": "Mall of America",
      "subject": "Follow-up on meeting",
      "due_time": "09:00",
      "priority": "high"
    },
    {
      "id": 2,
      "type": "call",
      "lead_id": 12,
      "lead_name": "Fitness First",
      "subject": "Initial outreach call",
      "due_time": "10:30",
      "priority": "medium"
    }
  ],
  "total": 25
}
```

#### POST /api/tasks/{id}/complete
Mark a task as completed.

**Request Body:**
```json
{
  "outcome": "positive",
  "notes": "Lead is very interested, wants to schedule meeting",
  "next_action": "schedule_meeting",
  "next_action_date": "2024-01-23"
}
```

### Analytics

#### GET /api/analytics/dashboard
Get dashboard analytics.

**Response:**
```json
{
  "success": true,
  "data": {
    "leads": {
      "total": 200,
      "by_stage": {
        "new": 45,
        "contacted": 60,
        "meeting": 35,
        "pilot": 25,
        "installed": 30,
        "lost": 5
      }
    },
    "activities": {
      "emails_sent": 150,
      "calls_made": 85,
      "meetings_scheduled": 35,
      "pilots_signed": 25
    },
    "conversion": {
      "meeting_rate": 0.175,
      "pilot_rate": 0.714,
      "install_rate": 0.833
    },
    "revenue": {
      "projected_monthly": 22500,
      "active_installations": 30
    }
  }
}
```

#### GET /api/analytics/venue-types
Get analytics by venue type.

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "venue_type": "mall",
      "total_leads": 85,
      "conversion_rate": 0.25,
      "avg_foot_traffic": 12000,
      "success_rate": 0.80
    },
    {
      "venue_type": "gym",
      "total_leads": 65,
      "conversion_rate": 0.18,
      "avg_foot_traffic": 8000,
      "success_rate": 0.72
    }
  ]
}
```

### ROI Calculator

#### POST /api/roi/calculate
Calculate ROI for a venue.

**Request Body:**
```json
{
  "daily_guests": 10000,
  "conversion_rate": 0.02,
  "average_transaction": 15.00,
  "venue_share": 0.30,
  "machine_cost": 5000,
  "monthly_maintenance": 200
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "projected_daily_revenue": 90.00,
    "projected_monthly_revenue": 2700.00,
    "venue_daily_share": 27.00,
    "venue_monthly_share": 810.00,
    "payback_period_months": 6.2,
    "annual_venue_revenue": 9720.00
  }
}
```

### Flyer Generation

#### POST /api/flyer/generate
Generate a custom flyer for a venue.

**Request Body:**
```json
{
  "venue_name": "Downtown Mall",
  "venue_type": "mall",
    "custom_message": "Perfect for your food court area"
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "flyer_url": "/generated/downtown_mall_flyer_20240121.pdf",
    "preview_url": "/generated/downtown_mall_flyer_20240121_preview.jpg"
  }
}
```

## Error Responses

All endpoints return consistent error responses:

```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Required field 'venue_name' is missing",
    "details": {
      "field": "venue_name",
      "rule": "required"
    }
  }
}
```

## Common Error Codes

- `VALIDATION_ERROR`: Request validation failed
- `LEAD_NOT_FOUND`: Lead with specified ID not found
- `UNAUTHORIZED`: Authentication required
- `FORBIDDEN`: Insufficient permissions
- `SERVER_ERROR`: Internal server error
- `FILE_UPLOAD_ERROR`: File upload failed
- `EMAIL_SEND_ERROR`: Email delivery failed

## Rate Limiting

API endpoints are rate-limited to prevent abuse:
- 100 requests per minute per user
- 10 file uploads per minute per user
- 50 email sends per hour per user

## Pagination

List endpoints support pagination:

**Parameters:**
- `page`: Page number (default: 1)
- `limit`: Items per page (default: 25, max: 100)

**Response includes:**
```json
{
  "pagination": {
    "current_page": 1,
    "total_pages": 8,
    "total_items": 200,
    "items_per_page": 25,
    "has_next": true,
    "has_prev": false
  }
}
```