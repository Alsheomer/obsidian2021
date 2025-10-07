# Essential CRM Database Schema Documentation

Complete database schema reference for Essential CRM.

## Table of Contents

1. [Overview](#overview)
2. [Tables](#tables)
3. [Relationships](#relationships)
4. [Indexes](#indexes)
5. [Data Types](#data-types)

---

## Overview

Essential CRM uses MySQL 5.7+ with InnoDB storage engine for ACID compliance and foreign key support.

**Database Name:** `essential_crm`  
**Character Set:** `utf8mb4`  
**Collation:** `utf8mb4_unicode_ci`

---

## Tables

### 1. leads

Stores all venue lead information.

| Column | Type | Null | Default | Description |
|--------|------|------|---------|-------------|
| id | INT | NO | AUTO_INCREMENT | Primary key |
| venue_name | VARCHAR(255) | NO | | Venue name |
| venue_type | ENUM | NO | | Type: mall, gym, hotel, restaurant, airport, casino, spa, office, other |
| city | VARCHAR(100) | NO | | City location |
| state | VARCHAR(50) | YES | NULL | State/Province |
| address | TEXT | YES | NULL | Full address |
| foot_traffic_estimate | INT | YES | NULL | Estimated daily foot traffic |
| decision_maker | VARCHAR(255) | YES | NULL | Decision maker name |
| decision_maker_title | VARCHAR(100) | YES | NULL | Decision maker title |
| email | VARCHAR(255) | YES | NULL | Contact email |
| phone | VARCHAR(50) | YES | NULL | Contact phone |
| stage | ENUM | NO | 'new' | Pipeline stage: new, contacted, meeting, pilot, installed, lost |
| score | INT | NO | 0 | Priority score 1-10 |
| fit_rating | ENUM | NO | 'good' | Fit rating: excellent, good, fair, poor |
| notes | TEXT | YES | NULL | General notes |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | Created timestamp |
| updated_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | Updated timestamp (auto-update) |

**Indexes:**
- PRIMARY KEY (id)
- INDEX idx_stage (stage)
- INDEX idx_venue_type (venue_type)
- INDEX idx_score (score)
- INDEX idx_created_at (created_at)

---

### 2. activities

Logs all interactions with leads.

| Column | Type | Null | Default | Description |
|--------|------|------|---------|-------------|
| id | INT | NO | AUTO_INCREMENT | Primary key |
| lead_id | INT | NO | | Foreign key to leads.id |
| activity_type | ENUM | NO | | Type: email, call, meeting, dm, note |
| subject | VARCHAR(255) | YES | NULL | Activity subject (for emails) |
| content | TEXT | YES | NULL | Activity content/notes |
| outcome | ENUM | NO | 'neutral' | Outcome: positive, neutral, negative, no_response |
| activity_date | TIMESTAMP | NO | CURRENT_TIMESTAMP | When activity occurred |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | Created timestamp |

**Indexes:**
- PRIMARY KEY (id)
- FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE
- INDEX idx_lead_id (lead_id)
- INDEX idx_activity_type (activity_type)
- INDEX idx_activity_date (activity_date)

---

### 3. meeting_details

Stores detailed meeting information.

| Column | Type | Null | Default | Description |
|--------|------|------|---------|-------------|
| id | INT | NO | AUTO_INCREMENT | Primary key |
| lead_id | INT | NO | | Foreign key to leads.id |
| activity_id | INT | YES | NULL | Foreign key to activities.id |
| meeting_date | TIMESTAMP | YES | NULL | Meeting date/time |
| proposed_spot_photo | VARCHAR(255) | YES | NULL | Photo filename |
| outlet_distance | VARCHAR(50) | YES | NULL | Distance to nearest outlet |
| walkway_width | VARCHAR(50) | YES | NULL | Walkway clearance width |
| discovery_answers | TEXT | YES | NULL | JSON encoded Q&A |
| roi_calculation | TEXT | YES | NULL | JSON encoded ROI data |
| pilot_sent | BOOLEAN | NO | FALSE | Pilot agreement sent flag |
| pilot_sent_date | TIMESTAMP | YES | NULL | When pilot was sent |
| notes | TEXT | YES | NULL | Meeting notes |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | Created timestamp |

**Indexes:**
- PRIMARY KEY (id)
- FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE
- FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE SET NULL
- INDEX idx_lead_id (lead_id)
- INDEX idx_meeting_date (meeting_date)

**JSON Fields:**

`discovery_answers` example:
```json
{
  "peak_time": "Weekends 2-6pm",
  "customer_profile": "Ages 25-45, affluent",
  "current_vendors": "Starbucks, News stand",
  "decision_process": "Needs GM approval",
  "timeline": "2 weeks",
  "objections": "Concerned about space"
}
```

`roi_calculation` example:
```json
{
  "foot_traffic": 10000,
  "conversion_rate": "2%",
  "daily_transactions": 200,
  "daily_revenue": 3000,
  "monthly_revenue": 90000,
  "venue_monthly_share": 45000
}
```

---

### 4. documents

Stores all documents and files.

| Column | Type | Null | Default | Description |
|--------|------|------|---------|-------------|
| id | INT | NO | AUTO_INCREMENT | Primary key |
| lead_id | INT | YES | NULL | Foreign key to leads.id (NULL for templates) |
| document_type | ENUM | NO | | Type: flyer, coi, w9, pilot_agreement, other |
| document_name | VARCHAR(255) | NO | | Display name |
| file_path | VARCHAR(255) | NO | | File path on server |
| file_size | INT | YES | NULL | File size in bytes |
| mime_type | VARCHAR(100) | YES | NULL | MIME type |
| is_template | BOOLEAN | NO | FALSE | Template flag |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | Created timestamp |

**Indexes:**
- PRIMARY KEY (id)
- FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE
- INDEX idx_lead_id (lead_id)
- INDEX idx_document_type (document_type)
- INDEX idx_is_template (is_template)

---

### 5. tasks

Manages follow-up tasks and reminders.

| Column | Type | Null | Default | Description |
|--------|------|------|---------|-------------|
| id | INT | NO | AUTO_INCREMENT | Primary key |
| lead_id | INT | NO | | Foreign key to leads.id |
| task_type | ENUM | NO | | Type: call, email, meeting, follow_up, other |
| title | VARCHAR(255) | NO | | Task title |
| description | TEXT | YES | NULL | Task description |
| due_date | DATE | NO | | Due date |
| priority | ENUM | NO | 'medium' | Priority: low, medium, high |
| status | ENUM | NO | 'pending' | Status: pending, completed, cancelled |
| completed_at | TIMESTAMP | YES | NULL | Completion timestamp |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | Created timestamp |

**Indexes:**
- PRIMARY KEY (id)
- FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE
- INDEX idx_lead_id (lead_id)
- INDEX idx_due_date (due_date)
- INDEX idx_status (status)
- INDEX idx_priority (priority)

---

### 6. templates

Stores message templates.

| Column | Type | Null | Default | Description |
|--------|------|------|---------|-------------|
| id | INT | NO | AUTO_INCREMENT | Primary key |
| template_type | ENUM | NO | | Type: email, call_script, linkedin_dm, follow_up |
| template_name | VARCHAR(255) | NO | | Template name |
| subject | VARCHAR(255) | YES | NULL | Email subject (for email templates) |
| content | TEXT | NO | | Template content |
| variables | TEXT | YES | NULL | JSON array of variables |
| is_active | BOOLEAN | NO | TRUE | Active flag |
| usage_count | INT | NO | 0 | Usage counter |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | Created timestamp |
| updated_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | Updated timestamp (auto-update) |

**Indexes:**
- PRIMARY KEY (id)
- INDEX idx_template_type (template_type)
- INDEX idx_is_active (is_active)

**Variables Format:**
```json
["venue_name", "decision_maker", "city", "foot_traffic"]
```

**Variable Replacement:**
Templates use `{{variable_name}}` syntax for replacement.

---

### 7. stats

Daily statistics tracking.

| Column | Type | Null | Default | Description |
|--------|------|------|---------|-------------|
| id | INT | NO | AUTO_INCREMENT | Primary key |
| stat_date | DATE | NO | | Date for stats |
| meetings_booked | INT | NO | 0 | Meetings booked count |
| pilots_signed | INT | NO | 0 | Pilots signed count |
| installs_completed | INT | NO | 0 | Installs completed count |
| leads_added | INT | NO | 0 | Leads added count |
| emails_sent | INT | NO | 0 | Emails sent count |
| calls_made | INT | NO | 0 | Calls made count |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | Created timestamp |

**Indexes:**
- PRIMARY KEY (id)
- UNIQUE KEY unique_stat_date (stat_date)
- INDEX idx_stat_date (stat_date)

---

### 8. settings

Application settings.

| Column | Type | Null | Default | Description |
|--------|------|------|---------|-------------|
| id | INT | NO | AUTO_INCREMENT | Primary key |
| setting_key | VARCHAR(100) | NO | | Setting key (unique) |
| setting_value | TEXT | YES | NULL | Setting value |
| setting_type | ENUM | NO | 'string' | Type: string, int, boolean, json |
| description | TEXT | YES | NULL | Setting description |
| updated_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | Updated timestamp (auto-update) |

**Indexes:**
- PRIMARY KEY (id)
- UNIQUE KEY (setting_key)

**Default Settings:**
- `daily_contact_goal`: 25
- `pilot_duration_days`: 30
- `roi_calculation_formula`: JSON with base_conversion and avg_sale
- `meeting_talk_track`: Meeting workflow steps
- `auto_followup_days`: 2

---

## Relationships

### Entity Relationship Diagram

```
leads (1) ──< (N) activities
leads (1) ──< (N) meeting_details
leads (1) ──< (N) documents
leads (1) ──< (N) tasks

activities (1) ──< (1) meeting_details (optional)
```

### Cascade Rules

**ON DELETE CASCADE:**
- When a lead is deleted, all associated activities, meeting_details, documents, and tasks are automatically deleted

**ON DELETE SET NULL:**
- When an activity is deleted, related meeting_detail.activity_id is set to NULL

---

## Indexes

### Performance Optimization

1. **Stage-based queries** - idx_stage on leads
2. **Date-based filtering** - idx_created_at, idx_activity_date, idx_due_date
3. **Type filtering** - idx_venue_type, idx_activity_type, idx_template_type
4. **Priority sorting** - idx_score, idx_priority
5. **Foreign key lookups** - All FK columns are indexed

### Query Examples Using Indexes

```sql
-- Uses idx_stage
SELECT * FROM leads WHERE stage = 'meeting';

-- Uses idx_lead_id, idx_activity_date
SELECT * FROM activities 
WHERE lead_id = 1 
ORDER BY activity_date DESC;

-- Uses idx_due_date, idx_status
SELECT * FROM tasks 
WHERE due_date <= CURDATE() 
AND status = 'pending';
```

---

## Data Types

### ENUM Values

**venue_type:**
- mall
- gym
- hotel
- restaurant
- airport
- casino
- spa
- office
- other

**stage:**
- new
- contacted
- meeting
- pilot
- installed
- lost

**activity_type:**
- email
- call
- meeting
- dm
- note

**outcome:**
- positive
- neutral
- negative
- no_response

**task_type:**
- call
- email
- meeting
- follow_up
- other

**priority:**
- low
- medium
- high

**task_status:**
- pending
- completed
- cancelled

**template_type:**
- email
- call_script
- linkedin_dm
- follow_up

**document_type:**
- flyer
- coi
- w9
- pilot_agreement
- other

**fit_rating:**
- excellent
- good
- fair
- poor

**setting_type:**
- string
- int
- boolean
- json

---

## Migrations

### Initial Setup

```bash
mysql -u root -p < database/schema.sql
```

### Future Migrations

Create migration files in `database/migrations/` directory:

```sql
-- migration_001_add_column.sql
ALTER TABLE leads ADD COLUMN website VARCHAR(255) AFTER email;
```

Run migrations:
```bash
mysql -u root -p essential_crm < database/migrations/migration_001_add_column.sql
```

---

## Backup and Restore

### Backup Database

```bash
# Full backup
mysqldump -u root -p essential_crm > backup_$(date +%Y%m%d).sql

# Structure only
mysqldump -u root -p --no-data essential_crm > structure.sql

# Data only
mysqldump -u root -p --no-create-info essential_crm > data.sql
```

### Restore Database

```bash
mysql -u root -p essential_crm < backup_20251007.sql
```

---

## Performance Tips

1. **Use appropriate indexes** - Already implemented on frequently queried columns
2. **Limit result sets** - Use LIMIT in queries
3. **Avoid SELECT *** - Select only needed columns
4. **Use JOINs efficiently** - Pre-indexed foreign keys optimize JOIN performance
5. **Archive old data** - Consider archiving leads older than 2 years
6. **Regular optimization** - Run `OPTIMIZE TABLE` monthly

```sql
OPTIMIZE TABLE leads, activities, tasks;
```

---

## Security Considerations

1. **SQL Injection Prevention** - Use PDO prepared statements (implemented)
2. **Data Encryption** - Consider encrypting sensitive fields in production
3. **Access Control** - Implement user roles and permissions
4. **Audit Trail** - created_at/updated_at timestamps on all tables
5. **Backup Strategy** - Daily automated backups recommended

---

## Maintenance Queries

### Clean Up Old Activities
```sql
-- Archive activities older than 1 year
DELETE FROM activities 
WHERE activity_date < DATE_SUB(NOW(), INTERVAL 1 YEAR);
```

### Reset Demo Data
```sql
-- Clear all data (use with caution)
TRUNCATE TABLE stats;
TRUNCATE TABLE tasks;
TRUNCATE TABLE meeting_details;
TRUNCATE TABLE documents;
TRUNCATE TABLE activities;
TRUNCATE TABLE leads;
```

### Database Statistics
```sql
-- Table sizes
SELECT 
    table_name,
    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'Size (MB)'
FROM information_schema.TABLES
WHERE table_schema = 'essential_crm'
ORDER BY (data_length + index_length) DESC;

-- Row counts
SELECT 
    'leads' AS table_name, COUNT(*) AS row_count FROM leads
UNION ALL
SELECT 'activities', COUNT(*) FROM activities
UNION ALL
SELECT 'tasks', COUNT(*) FROM tasks
UNION ALL
SELECT 'documents', COUNT(*) FROM documents;
```

---

## Version History

### v1.0 (Current)
- Initial schema design
- 8 core tables
- Foreign key relationships
- Comprehensive indexing
- Default data seeding
