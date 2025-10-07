# Essential CRM - Complete API Documentation

## Overview

Essential CRM is a lightweight, PHP/MySQL-based customer relationship management system specifically designed for Essentia venue placements. Built on the LAMP stack with server-rendered HTML and jQuery, it provides a simple, reliable solution for managing venue leads, meetings, and document workflows.

## Table of Contents

1. [System Architecture](#system-architecture)
2. [Database Schema](#database-schema)
3. [REST API Endpoints](#rest-api-endpoints)
4. [Core Functions](#core-functions)
5. [Components](#components)
6. [Usage Examples](#usage-examples)
7. [Configuration](#configuration)
8. [Security](#security)

---

## System Architecture

### Technology Stack
- **Backend**: PHP 8.0+
- **Database**: MySQL 8.0+
- **Frontend**: HTML5, CSS3, jQuery 3.6+
- **Server**: Apache/Nginx
- **File Storage**: Local filesystem with backup support

### Directory Structure
```
essential-crm/
├── api/                    # REST API endpoints
│   ├── leads/             # Lead management endpoints
│   ├── meetings/          # Meeting management endpoints
│   ├── documents/         # Document management endpoints
│   ├── templates/         # Template management endpoints
│   └── analytics/         # Analytics endpoints
├── config/                # Configuration files
├── includes/              # Core PHP classes and functions
├── assets/                # CSS, JS, images
├── uploads/               # User uploaded files
├── templates/             # Email/document templates
├── exports/               # CSV export files
└── docs/                  # Documentation

```

---

## Database Schema

### Tables Overview

#### `leads` Table
Stores all venue information and lead data.

```sql
CREATE TABLE leads (
    id INT PRIMARY KEY AUTO_INCREMENT,
    venue_name VARCHAR(255) NOT NULL,
    venue_type ENUM('mall', 'gym', 'hotel', 'restaurant', 'retail', 'other') NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(50),
    foot_traffic_estimate INT,
    decision_maker_name VARCHAR(255),
    decision_maker_email VARCHAR(255),
    decision_maker_phone VARCHAR(20),
    stage ENUM('new', 'contacted', 'meeting', 'pilot', 'installed', 'lost') DEFAULT 'new',
    score TINYINT DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_stage (stage),
    INDEX idx_venue_type (venue_type),
    INDEX idx_city (city)
);
```

#### `activities` Table
Tracks all interactions with leads.

```sql
CREATE TABLE activities (
    id INT PRIMARY KEY AUTO_INCREMENT,
    lead_id INT NOT NULL,
    activity_type ENUM('email', 'call', 'meeting', 'linkedin', 'note') NOT NULL,
    subject VARCHAR(255),
    description TEXT,
    outcome ENUM('positive', 'neutral', 'negative', 'no_response'),
    activity_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
    INDEX idx_lead_id (lead_id),
    INDEX idx_activity_type (activity_type),
    INDEX idx_activity_date (activity_date)
);
```

#### `meetings` Table
Stores meeting-specific data and discovery information.

```sql
CREATE TABLE meetings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    lead_id INT NOT NULL,
    meeting_date TIMESTAMP,
    location VARCHAR(255),
    spot_photo_path VARCHAR(500),
    outlet_distance_feet DECIMAL(5,2),
    walkway_width_feet DECIMAL(5,2),
    foot_traffic_confirmed INT,
    roi_calculation DECIMAL(10,2),
    discovery_notes TEXT,
    pilot_sent BOOLEAN DEFAULT FALSE,
    pilot_signed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
    INDEX idx_lead_id (lead_id),
    INDEX idx_meeting_date (meeting_date)
);
```

#### `documents` Table
Manages document storage and associations.

```sql
CREATE TABLE documents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    lead_id INT,
    document_type ENUM('one_pager', 'coi', 'w9', 'pilot_agreement', 'photo', 'other') NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT,
    mime_type VARCHAR(100),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE SET NULL,
    INDEX idx_lead_id (lead_id),
    INDEX idx_document_type (document_type)
);
```

#### `tasks` Table
Manages follow-up tasks and reminders.

```sql
CREATE TABLE tasks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    lead_id INT NOT NULL,
    task_type ENUM('call', 'email', 'meeting', 'follow_up', 'pilot_check') NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    due_date DATE NOT NULL,
    completed BOOLEAN DEFAULT FALSE,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
    INDEX idx_lead_id (lead_id),
    INDEX idx_due_date (due_date),
    INDEX idx_completed (completed)
);
```

#### `templates` Table
Stores email and document templates.

```sql
CREATE TABLE templates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    template_type ENUM('email', 'call_script', 'linkedin', 'follow_up') NOT NULL,
    name VARCHAR(255) NOT NULL,
    subject VARCHAR(255),
    content TEXT NOT NULL,
    variables JSON,
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_template_type (template_type),
    INDEX idx_active (active)
);
```

---

## REST API Endpoints

### Authentication
All API endpoints require authentication via session or API key.

```php
// Authentication header
Authorization: Bearer {api_key}
// OR session-based authentication
```

### Lead Management Endpoints

#### GET /api/leads
Retrieve leads with filtering and pagination.

**Parameters:**
- `stage` (optional): Filter by lead stage
- `venue_type` (optional): Filter by venue type
- `city` (optional): Filter by city
- `limit` (optional): Number of results (default: 25)
- `offset` (optional): Pagination offset (default: 0)
- `sort` (optional): Sort field (default: 'updated_at')
- `order` (optional): Sort order 'ASC' or 'DESC' (default: 'DESC')

**Response:**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "venue_name": "Downtown Fitness Center",
            "venue_type": "gym",
            "city": "San Francisco",
            "state": "CA",
            "foot_traffic_estimate": 10000,
            "decision_maker_name": "John Smith",
            "decision_maker_email": "john@downtownfitness.com",
            "decision_maker_phone": "(555) 123-4567",
            "stage": "contacted",
            "score": 8,
            "notes": "Very interested, wants to see ROI calculations",
            "created_at": "2024-01-15T10:30:00Z",
            "updated_at": "2024-01-16T14:22:00Z"
        }
    ],
    "pagination": {
        "total": 156,
        "limit": 25,
        "offset": 0,
        "has_more": true
    }
}
```

#### POST /api/leads
Create a new lead.

**Request Body:**
```json
{
    "venue_name": "New Venue Name",
    "venue_type": "mall",
    "city": "Los Angeles",
    "state": "CA",
    "foot_traffic_estimate": 15000,
    "decision_maker_name": "Jane Doe",
    "decision_maker_email": "jane@venue.com",
    "decision_maker_phone": "(555) 987-6543",
    "notes": "Initial contact notes"
}
```

**Response:**
```json
{
    "success": true,
    "data": {
        "id": 157,
        "venue_name": "New Venue Name",
        "stage": "new",
        "created_at": "2024-01-17T09:15:00Z"
    },
    "message": "Lead created successfully"
}
```

#### PUT /api/leads/{id}
Update an existing lead.

**Request Body:**
```json
{
    "stage": "meeting",
    "score": 9,
    "notes": "Meeting scheduled for next week"
}
```

#### DELETE /api/leads/{id}
Delete a lead (soft delete - marks as inactive).

#### GET /api/leads/{id}
Get detailed information about a specific lead.

**Response:**
```json
{
    "success": true,
    "data": {
        "lead": {
            "id": 1,
            "venue_name": "Downtown Fitness Center",
            // ... full lead data
        },
        "activities": [
            {
                "id": 1,
                "activity_type": "email",
                "subject": "Introduction to Essentia",
                "description": "Sent initial introduction email",
                "outcome": "positive",
                "activity_date": "2024-01-15T10:30:00Z"
            }
        ],
        "meetings": [
            {
                "id": 1,
                "meeting_date": "2024-01-20T14:00:00Z",
                "location": "Downtown Fitness Center",
                "roi_calculation": 2500.00
            }
        ],
        "tasks": [
            {
                "id": 1,
                "task_type": "follow_up",
                "title": "Follow up on pilot agreement",
                "due_date": "2024-01-22",
                "completed": false
            }
        ]
    }
}
```

### Activity Management Endpoints

#### POST /api/activities
Log a new activity for a lead.

**Request Body:**
```json
{
    "lead_id": 1,
    "activity_type": "call",
    "subject": "Follow-up call",
    "description": "Discussed pilot timeline and requirements",
    "outcome": "positive"
}
```

#### GET /api/activities
Get activities with filtering.

**Parameters:**
- `lead_id` (optional): Filter by lead
- `activity_type` (optional): Filter by activity type
- `date_from` (optional): Start date filter
- `date_to` (optional): End date filter

### Meeting Management Endpoints

#### POST /api/meetings
Create a new meeting record.

**Request Body:**
```json
{
    "lead_id": 1,
    "meeting_date": "2024-01-20T14:00:00Z",
    "location": "Downtown Fitness Center",
    "outlet_distance_feet": 3.5,
    "walkway_width_feet": 8.0,
    "foot_traffic_confirmed": 12000,
    "roi_calculation": 2800.00,
    "discovery_notes": "Perfect location near entrance, high visibility"
}
```

#### PUT /api/meetings/{id}
Update meeting information.

#### POST /api/meetings/{id}/upload-photo
Upload spot photo for a meeting.

**Request:** Multipart form data with file upload.

### Document Management Endpoints

#### POST /api/documents/upload
Upload a document.

**Request:** Multipart form data
- `file`: The document file
- `lead_id`: Associated lead ID
- `document_type`: Type of document

#### GET /api/documents/{id}
Download a document.

#### DELETE /api/documents/{id}
Delete a document.

### Template Management Endpoints

#### GET /api/templates
Get all templates by type.

**Parameters:**
- `template_type`: Filter by template type

#### POST /api/templates/{id}/generate
Generate content from template with lead data.

**Request Body:**
```json
{
    "lead_id": 1,
    "variables": {
        "custom_variable": "value"
    }
}
```

### Analytics Endpoints

#### GET /api/analytics/dashboard
Get dashboard analytics.

**Response:**
```json
{
    "success": true,
    "data": {
        "total_leads": 156,
        "leads_by_stage": {
            "new": 23,
            "contacted": 45,
            "meeting": 12,
            "pilot": 8,
            "installed": 15,
            "lost": 53
        },
        "meetings_this_month": 18,
        "pilots_signed_this_month": 5,
        "conversion_rates": {
            "contact_to_meeting": 0.267,
            "meeting_to_pilot": 0.667,
            "pilot_to_install": 0.875
        },
        "venue_type_performance": {
            "gym": {"total": 45, "converted": 12},
            "mall": {"total": 38, "converted": 8},
            "hotel": {"total": 29, "converted": 7}
        }
    }
}
```

#### GET /api/analytics/export
Export data to CSV.

**Parameters:**
- `type`: Export type ('leads', 'activities', 'meetings')
- `date_from`: Start date
- `date_to`: End date

---

## Core Functions

### Lead Management Functions

#### `LeadManager` Class

```php
class LeadManager {
    
    /**
     * Create a new lead
     * @param array $data Lead data
     * @return array Result with lead ID
     */
    public function createLead(array $data): array
    
    /**
     * Update lead information
     * @param int $leadId Lead ID
     * @param array $data Updated data
     * @return bool Success status
     */
    public function updateLead(int $leadId, array $data): bool
    
    /**
     * Get leads with filtering and pagination
     * @param array $filters Filter criteria
     * @param int $limit Results limit
     * @param int $offset Pagination offset
     * @return array Leads data with pagination
     */
    public function getLeads(array $filters = [], int $limit = 25, int $offset = 0): array
    
    /**
     * Get detailed lead information with related data
     * @param int $leadId Lead ID
     * @return array Complete lead data
     */
    public function getLeadDetails(int $leadId): array
    
    /**
     * Calculate ROI for a lead based on foot traffic
     * @param int $footTraffic Daily foot traffic estimate
     * @param float $conversionRate Expected conversion rate (default: 0.02)
     * @param float $avgPurchase Average purchase amount (default: 25.00)
     * @return float Monthly ROI estimate
     */
    public function calculateROI(int $footTraffic, float $conversionRate = 0.02, float $avgPurchase = 25.00): float
}
```

**Usage Example:**
```php
$leadManager = new LeadManager();

// Create new lead
$newLead = $leadManager->createLead([
    'venue_name' => 'Westfield Mall',
    'venue_type' => 'mall',
    'city' => 'San Jose',
    'foot_traffic_estimate' => 25000,
    'decision_maker_name' => 'Sarah Johnson',
    'decision_maker_email' => 'sarah@westfield.com'
]);

// Calculate ROI
$roi = $leadManager->calculateROI(25000); // Returns ~7500.00 (monthly)
```

### Activity Tracking Functions

#### `ActivityTracker` Class

```php
class ActivityTracker {
    
    /**
     * Log a new activity
     * @param int $leadId Lead ID
     * @param string $type Activity type
     * @param array $data Activity data
     * @return int Activity ID
     */
    public function logActivity(int $leadId, string $type, array $data): int
    
    /**
     * Get activities for a lead
     * @param int $leadId Lead ID
     * @param array $filters Optional filters
     * @return array Activities
     */
    public function getActivities(int $leadId, array $filters = []): array
    
    /**
     * Auto-create follow-up task based on activity
     * @param int $activityId Activity ID
     * @return int Task ID
     */
    public function createFollowUpTask(int $activityId): int
}
```

### Meeting Management Functions

#### `MeetingManager` Class

```php
class MeetingManager {
    
    /**
     * Schedule a new meeting
     * @param array $data Meeting data
     * @return int Meeting ID
     */
    public function scheduleMeeting(array $data): int
    
    /**
     * Get meeting mode data for onsite use
     * @param int $meetingId Meeting ID
     * @return array Meeting mode data including talk track and checklist
     */
    public function getMeetingModeData(int $meetingId): array
    
    /**
     * Upload and process spot photo
     * @param int $meetingId Meeting ID
     * @param array $file Uploaded file data
     * @return string File path
     */
    public function uploadSpotPhoto(int $meetingId, array $file): string
    
    /**
     * Generate pilot agreement
     * @param int $meetingId Meeting ID
     * @return array Generated document data
     */
    public function generatePilotAgreement(int $meetingId): array
}
```

### Template System Functions

#### `TemplateEngine` Class

```php
class TemplateEngine {
    
    /**
     * Generate content from template
     * @param int $templateId Template ID
     * @param int $leadId Lead ID for variable substitution
     * @param array $customVars Additional variables
     * @return string Generated content
     */
    public function generateContent(int $templateId, int $leadId, array $customVars = []): string
    
    /**
     * Get available template variables
     * @param string $templateType Template type
     * @return array Available variables
     */
    public function getAvailableVariables(string $templateType): array
    
    /**
     * Send templated email
     * @param int $templateId Template ID
     * @param int $leadId Lead ID
     * @param array $attachments Optional attachments
     * @return bool Success status
     */
    public function sendTemplatedEmail(int $templateId, int $leadId, array $attachments = []): bool
}
```

### Document Management Functions

#### `DocumentManager` Class

```php
class DocumentManager {
    
    /**
     * Upload document
     * @param array $file File data
     * @param int $leadId Associated lead ID
     * @param string $type Document type
     * @return array Document data
     */
    public function uploadDocument(array $file, int $leadId, string $type): array
    
    /**
     * Generate flyer with callouts
     * @param int $leadId Lead ID for customization
     * @return string Generated flyer path
     */
    public function generateFlyer(int $leadId): string
    
    /**
     * Get document by ID
     * @param int $documentId Document ID
     * @return array Document data
     */
    public function getDocument(int $documentId): array
    
    /**
     * Create pilot pack (combined documents)
     * @param int $leadId Lead ID
     * @return array Pilot pack data
     */
    public function createPilotPack(int $leadId): array
}
```

### Task Management Functions

#### `TaskManager` Class

```php
class TaskManager {
    
    /**
     * Create a new task
     * @param array $data Task data
     * @return int Task ID
     */
    public function createTask(array $data): int
    
    /**
     * Get today's tasks (Daily "Do List")
     * @param string $date Date (default: today)
     * @return array Today's tasks
     */
    public function getTodaysTasks(string $date = null): array
    
    /**
     * Mark task as completed
     * @param int $taskId Task ID
     * @return bool Success status
     */
    public function completeTask(int $taskId): bool
    
    /**
     * Get "Today's 25" - prioritized daily contact list
     * @return array Prioritized leads for today
     */
    public function getTodaysTwentyFive(): array
}
```

---

## Components

### Frontend Components

#### Lead List Component
Displays paginated list of leads with filtering and sorting.

**HTML Structure:**
```html
<div id="lead-list-component">
    <div class="filters">
        <select id="stage-filter">
            <option value="">All Stages</option>
            <option value="new">New</option>
            <option value="contacted">Contacted</option>
            <!-- ... -->
        </select>
        <select id="venue-type-filter">
            <option value="">All Types</option>
            <option value="mall">Mall</option>
            <option value="gym">Gym</option>
            <!-- ... -->
        </select>
        <input type="text" id="city-filter" placeholder="Filter by city">
    </div>
    <div class="lead-list">
        <!-- Dynamically populated -->
    </div>
    <div class="pagination">
        <!-- Pagination controls -->
    </div>
</div>
```

**JavaScript:**
```javascript
class LeadListComponent {
    constructor(containerId) {
        this.container = document.getElementById(containerId);
        this.currentPage = 0;
        this.filters = {};
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.loadLeads();
    }
    
    bindEvents() {
        // Filter change events
        this.container.querySelector('#stage-filter').addEventListener('change', (e) => {
            this.filters.stage = e.target.value;
            this.loadLeads();
        });
        // ... other filter events
    }
    
    async loadLeads() {
        const response = await fetch('/api/leads?' + new URLSearchParams({
            ...this.filters,
            limit: 25,
            offset: this.currentPage * 25
        }));
        const data = await response.json();
        this.renderLeads(data.data);
        this.renderPagination(data.pagination);
    }
    
    renderLeads(leads) {
        const listContainer = this.container.querySelector('.lead-list');
        listContainer.innerHTML = leads.map(lead => `
            <div class="lead-item" data-id="${lead.id}">
                <h3>${lead.venue_name}</h3>
                <p>${lead.venue_type} in ${lead.city}</p>
                <span class="stage stage-${lead.stage}">${lead.stage}</span>
                <span class="score">Score: ${lead.score}/10</span>
            </div>
        `).join('');
    }
}

// Usage
const leadList = new LeadListComponent('lead-list-component');
```

#### Meeting Mode Component
Provides guided interface for onsite meetings.

**HTML Structure:**
```html
<div id="meeting-mode-component">
    <div class="talk-track">
        <h2>Talk Track</h2>
        <div class="steps">
            <div class="step active" data-step="1">
                <h3>1. Introduction</h3>
                <p>"Hi [Name], I'm here about the Essentia opportunity we discussed..."</p>
            </div>
            <!-- ... other steps -->
        </div>
    </div>
    
    <div class="checklist">
        <h2>Meeting Checklist</h2>
        <label><input type="checkbox"> Measure outlet distance</label>
        <label><input type="checkbox"> Check walkway width</label>
        <label><input type="checkbox"> Take spot photo</label>
        <label><input type="checkbox"> Confirm foot traffic</label>
    </div>
    
    <div class="roi-calculator">
        <h2>Live ROI Calculator</h2>
        <input type="number" id="foot-traffic" placeholder="Daily foot traffic">
        <div id="roi-result"></div>
    </div>
    
    <div class="actions">
        <button id="take-photo">Take Spot Photo</button>
        <button id="send-pilot-pack">Send Pilot Pack</button>
    </div>
</div>
```

**JavaScript:**
```javascript
class MeetingModeComponent {
    constructor(meetingId) {
        this.meetingId = meetingId;
        this.currentStep = 1;
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.loadMeetingData();
    }
    
    bindEvents() {
        // ROI calculator
        document.getElementById('foot-traffic').addEventListener('input', (e) => {
            this.calculateROI(parseInt(e.target.value));
        });
        
        // Photo capture
        document.getElementById('take-photo').addEventListener('click', () => {
            this.capturePhoto();
        });
        
        // Send pilot pack
        document.getElementById('send-pilot-pack').addEventListener('click', () => {
            this.sendPilotPack();
        });
    }
    
    calculateROI(footTraffic) {
        if (footTraffic > 0) {
            const monthlyROI = footTraffic * 30 * 0.02 * 25; // 2% conversion, $25 avg
            document.getElementById('roi-result').innerHTML = 
                `Estimated Monthly Revenue: $${monthlyROI.toLocaleString()}`;
        }
    }
    
    async capturePhoto() {
        // Implementation for photo capture
        // Could use device camera API or file upload
    }
    
    async sendPilotPack() {
        const response = await fetch(`/api/meetings/${this.meetingId}/send-pilot-pack`, {
            method: 'POST'
        });
        if (response.ok) {
            alert('Pilot pack sent successfully!');
        }
    }
}
```

#### Dashboard Analytics Component
Displays key metrics and performance data.

**HTML Structure:**
```html
<div id="dashboard-component">
    <div class="metrics-grid">
        <div class="metric-card">
            <h3>Total Leads</h3>
            <span class="metric-value" id="total-leads">-</span>
        </div>
        <div class="metric-card">
            <h3>Meetings This Month</h3>
            <span class="metric-value" id="meetings-month">-</span>
        </div>
        <!-- ... other metrics -->
    </div>
    
    <div class="charts">
        <canvas id="conversion-chart"></canvas>
        <canvas id="venue-performance-chart"></canvas>
    </div>
</div>
```

---

## Usage Examples

### Daily Workflow Implementation

#### Morning Routine - "Today's 25"
```php
// Get prioritized daily contact list
$taskManager = new TaskManager();
$todaysTasks = $taskManager->getTodaysTwentyFive();

// Display in UI
foreach ($todaysTasks as $task) {
    echo "<div class='daily-task' data-lead-id='{$task['lead_id']}'>";
    echo "<h4>{$task['venue_name']}</h4>";
    echo "<p>Action: {$task['action_type']}</p>";
    echo "<button onclick='executeTask({$task['id']})'>Complete</button>";
    echo "</div>";
}
```

#### Sending Templated Email
```php
$templateEngine = new TemplateEngine();
$leadId = 123;
$templateId = 1; // "Initial Introduction" template

// Generate and send email
$success = $templateEngine->sendTemplatedEmail($templateId, $leadId, [
    'documents/one_pager.pdf',
    'documents/coi.pdf'
]);

if ($success) {
    // Log activity
    $activityTracker = new ActivityTracker();
    $activityTracker->logActivity($leadId, 'email', [
        'subject' => 'Introduction to Essentia',
        'template_id' => $templateId
    ]);
}
```

#### Meeting Mode Usage
```javascript
// Initialize meeting mode when arriving onsite
const meetingMode = new MeetingModeComponent(meetingId);

// ROI calculation during presentation
document.getElementById('foot-traffic').value = 15000;
meetingMode.calculateROI(15000); // Shows $22,500 monthly estimate

// Complete meeting and send pilot pack
await meetingMode.sendPilotPack();
```

#### Automated Follow-up System
```php
class FollowUpAutomation {
    public function processActivityFollowUps() {
        $activities = $this->getActivitiesNeedingFollowUp();
        
        foreach ($activities as $activity) {
            $followUpDays = $this->getFollowUpDays($activity['type'], $activity['outcome']);
            
            $taskManager = new TaskManager();
            $taskManager->createTask([
                'lead_id' => $activity['lead_id'],
                'task_type' => 'follow_up',
                'title' => "Follow up on {$activity['subject']}",
                'due_date' => date('Y-m-d', strtotime("+{$followUpDays} days"))
            ]);
        }
    }
    
    private function getFollowUpDays($activityType, $outcome) {
        $followUpMatrix = [
            'email' => ['no_response' => 2, 'positive' => 7, 'neutral' => 5],
            'call' => ['no_response' => 1, 'positive' => 3, 'neutral' => 2],
            'meeting' => ['positive' => 1, 'neutral' => 2]
        ];
        
        return $followUpMatrix[$activityType][$outcome] ?? 7;
    }
}
```

### Export and Reporting
```php
// Export leads to CSV
$leadManager = new LeadManager();
$leads = $leadManager->getLeads(['stage' => 'pilot']);

$csvData = "Venue Name,Type,City,Decision Maker,Email,Phone,Stage\n";
foreach ($leads['data'] as $lead) {
    $csvData .= "\"{$lead['venue_name']}\",\"{$lead['venue_type']}\",\"{$lead['city']}\",";
    $csvData .= "\"{$lead['decision_maker_name']}\",\"{$lead['decision_maker_email']}\",";
    $csvData .= "\"{$lead['decision_maker_phone']}\",\"{$lead['stage']}\"\n";
}

file_put_contents('exports/pilot_leads_' . date('Y-m-d') . '.csv', $csvData);
```

---

## Configuration

### Database Configuration
```php
// config/database.php
return [
    'host' => $_ENV['DB_HOST'] ?? 'localhost',
    'database' => $_ENV['DB_NAME'] ?? 'essential_crm',
    'username' => $_ENV['DB_USER'] ?? 'crm_user',
    'password' => $_ENV['DB_PASS'] ?? '',
    'charset' => 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
];
```

### Email Configuration
```php
// config/email.php
return [
    'smtp_host' => $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com',
    'smtp_port' => $_ENV['SMTP_PORT'] ?? 587,
    'smtp_username' => $_ENV['SMTP_USER'] ?? '',
    'smtp_password' => $_ENV['SMTP_PASS'] ?? '',
    'from_email' => $_ENV['FROM_EMAIL'] ?? 'noreply@essentia.com',
    'from_name' => $_ENV['FROM_NAME'] ?? 'Essentia CRM'
];
```

### Application Configuration
```php
// config/app.php
return [
    'app_name' => 'Essential CRM',
    'app_url' => $_ENV['APP_URL'] ?? 'http://localhost',
    'timezone' => $_ENV['TIMEZONE'] ?? 'America/Los_Angeles',
    'upload_max_size' => $_ENV['UPLOAD_MAX_SIZE'] ?? '10M',
    'session_lifetime' => $_ENV['SESSION_LIFETIME'] ?? 7200,
    'api_rate_limit' => $_ENV['API_RATE_LIMIT'] ?? 100, // requests per minute
];
```

---

## Security

### Authentication & Authorization
- Session-based authentication for web interface
- API key authentication for programmatic access
- Role-based access control (Admin, User, Read-only)
- Password hashing using PHP's `password_hash()`

### Data Protection
- SQL injection prevention via prepared statements
- XSS protection through output escaping
- CSRF protection for forms
- File upload validation and sanitization
- Secure file storage outside web root

### API Security
```php
// Rate limiting middleware
class RateLimitMiddleware {
    public function handle($request, $next) {
        $key = 'api_rate_limit:' . $request->ip();
        $requests = Cache::get($key, 0);
        
        if ($requests >= 100) { // 100 requests per minute
            return response()->json(['error' => 'Rate limit exceeded'], 429);
        }
        
        Cache::put($key, $requests + 1, 60);
        return $next($request);
    }
}
```

### Backup & Recovery
- Automated daily database backups
- File system backup of uploads and documents
- Backup retention policy (30 days local, 1 year cloud)
- Disaster recovery procedures documented

---

## Error Handling

### API Error Responses
```json
{
    "success": false,
    "error": {
        "code": "VALIDATION_ERROR",
        "message": "Invalid input data",
        "details": {
            "venue_name": ["Venue name is required"],
            "email": ["Invalid email format"]
        }
    }
}
```

### Common Error Codes
- `VALIDATION_ERROR`: Input validation failed
- `NOT_FOUND`: Resource not found
- `UNAUTHORIZED`: Authentication required
- `FORBIDDEN`: Insufficient permissions
- `RATE_LIMITED`: Too many requests
- `SERVER_ERROR`: Internal server error

---

This comprehensive documentation provides a complete reference for the Essential CRM system, covering all APIs, functions, components, and usage patterns. The system is designed to be simple, reliable, and efficient for managing Essentia venue placements with minimal technical overhead.