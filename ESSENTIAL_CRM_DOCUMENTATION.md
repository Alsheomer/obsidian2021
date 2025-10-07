# Essential CRM - Comprehensive Documentation

## Table of Contents
1. [Overview](#overview)
2. [System Architecture](#system-architecture)
3. [Database Schema](#database-schema)
4. [API Documentation](#api-documentation)
5. [Frontend Components](#frontend-components)
6. [User Workflows](#user-workflows)
7. [Installation & Setup](#installation--setup)
8. [Configuration](#configuration)

## Overview

Essential CRM is a lightweight, purpose-built CRM system designed specifically for managing Essentia venue placements. Built with classic LAMP stack technology (PHP + MySQL + jQuery), it provides a simple, reliable solution for tracking leads, managing meetings, and converting venues into live placements.

### Key Features
- **Lead Management**: Track 200+ venues with customizable stages
- **Meeting Mode**: Guided on-site presentation tools with ROI calculator
- **Template System**: Pre-built email, call, and follow-up templates
- **Document Management**: Centralized storage for agreements, COIs, and W-9s
- **Task Automation**: Automatic follow-up scheduling and reminders
- **Analytics**: Simple reporting on conversion rates and venue performance

## System Architecture

### Technology Stack
- **Backend**: PHP 7.4+ with MySQL 5.7+
- **Frontend**: HTML5, CSS3, jQuery 3.6+
- **Server**: Apache 2.4+ with mod_rewrite
- **File Storage**: Local filesystem with backup to cloud storage

### Directory Structure
```
/essential-crm/
├── /api/                    # API endpoints
│   ├── leads.php
│   ├── meetings.php
│   ├── documents.php
│   └── analytics.php
├── /assets/                 # Static assets
│   ├── /css/
│   ├── /js/
│   └── /images/
├── /config/                 # Configuration files
│   ├── database.php
│   └── settings.php
├── /includes/               # Shared PHP functions
│   ├── auth.php
│   ├── database.php
│   └── utils.php
├── /templates/              # Email and document templates
├── /uploads/                # File uploads
└── /views/                  # HTML templates
```

## Database Schema

### Core Tables

#### venues
```sql
CREATE TABLE venues (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    type ENUM('mall', 'gym', 'hotel', 'airport', 'hospital', 'other') NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(50) NOT NULL,
    foot_traffic_estimate INT,
    decision_maker_name VARCHAR(255),
    decision_maker_title VARCHAR(255),
    email VARCHAR(255),
    phone VARCHAR(50),
    stage ENUM('New', 'Contacted', 'Meeting', 'Pilot', 'Installed', 'Lost') DEFAULT 'New',
    fit_score TINYINT(1) CHECK (fit_score >= 1 AND fit_score <= 10),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

#### activities
```sql
CREATE TABLE activities (
    id INT PRIMARY KEY AUTO_INCREMENT,
    venue_id INT NOT NULL,
    type ENUM('email', 'call', 'meeting', 'linkedin', 'follow_up') NOT NULL,
    subject VARCHAR(255),
    outcome ENUM('positive', 'neutral', 'negative', 'no_response') DEFAULT 'neutral',
    notes TEXT,
    scheduled_date DATETIME,
    completed_date DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (venue_id) REFERENCES venues(id) ON DELETE CASCADE
);
```

#### meetings
```sql
CREATE TABLE meetings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    venue_id INT NOT NULL,
    meeting_date DATETIME NOT NULL,
    duration_minutes INT,
    attendees TEXT,
    discovery_answers JSON,
    proposed_location TEXT,
    outlet_distance_feet INT,
    walkway_width_feet DECIMAL(5,2),
    location_photo_path VARCHAR(500),
    roi_calculation JSON,
    next_action VARCHAR(255),
    next_action_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (venue_id) REFERENCES venues(id) ON DELETE CASCADE
);
```

#### documents
```sql
CREATE TABLE documents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    venue_id INT NOT NULL,
    document_type ENUM('pilot_agreement', 'coi', 'w9', 'flyer', 'other') NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_size INT,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (venue_id) REFERENCES venues(id) ON DELETE CASCADE
);
```

#### tasks
```sql
CREATE TABLE tasks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    venue_id INT,
    activity_id INT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    due_date DATE NOT NULL,
    completed BOOLEAN DEFAULT FALSE,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (venue_id) REFERENCES venues(id) ON DELETE CASCADE,
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE
);
```

## API Documentation

### Authentication
All API endpoints require authentication via session-based login.

### Base URL
```
/api/
```

### Lead Management API

#### GET /api/leads.php
Retrieve all leads with optional filtering.

**Parameters:**
- `stage` (optional): Filter by stage
- `type` (optional): Filter by venue type
- `limit` (optional): Number of results (default: 50)
- `offset` (optional): Pagination offset

**Response:**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "name": "Westfield Shopping Center",
            "type": "mall",
            "city": "San Francisco",
            "stage": "Contacted",
            "fit_score": 8,
            "foot_traffic_estimate": 50000,
            "decision_maker_name": "John Smith",
            "email": "john@westfield.com",
            "phone": "(555) 123-4567",
            "created_at": "2024-01-15T10:30:00Z"
        }
    ],
    "total": 1
}
```

#### POST /api/leads.php
Create a new lead.

**Request Body:**
```json
{
    "name": "New Venue Name",
    "type": "gym",
    "city": "Los Angeles",
    "state": "CA",
    "foot_traffic_estimate": 25000,
    "decision_maker_name": "Jane Doe",
    "email": "jane@venue.com",
    "phone": "(555) 987-6543",
    "notes": "High potential venue"
}
```

**Response:**
```json
{
    "success": true,
    "data": {
        "id": 2,
        "message": "Lead created successfully"
    }
}
```

#### PUT /api/leads.php?id={id}
Update an existing lead.

#### DELETE /api/leads.php?id={id}
Delete a lead.

### Meeting Management API

#### GET /api/meetings.php
Retrieve meetings for a venue or all meetings.

**Parameters:**
- `venue_id` (optional): Filter by venue ID

#### POST /api/meetings.php
Create a new meeting record.

**Request Body:**
```json
{
    "venue_id": 1,
    "meeting_date": "2024-01-20T14:00:00Z",
    "duration_minutes": 60,
    "attendees": "John Smith, Jane Manager",
    "discovery_answers": {
        "foot_traffic": "50000 daily",
        "peak_hours": "12-2pm, 6-8pm",
        "target_demographic": "families",
        "competitors": "none"
    },
    "proposed_location": "Main entrance, left side",
    "outlet_distance_feet": 15,
    "walkway_width_feet": 8.5,
    "roi_calculation": {
        "daily_potential": 150,
        "monthly_revenue": 4500,
        "venue_share": 2250
    }
}
```

### Document Management API

#### GET /api/documents.php
Retrieve documents for a venue.

**Parameters:**
- `venue_id` (required): Venue ID

#### POST /api/documents.php
Upload a new document.

**Request:** Multipart form data
- `venue_id`: Venue ID
- `document_type`: Type of document
- `file`: File upload

### Task Management API

#### GET /api/tasks.php
Retrieve tasks, optionally filtered by date.

**Parameters:**
- `due_date` (optional): Filter by due date (YYYY-MM-DD)
- `completed` (optional): Filter by completion status

#### POST /api/tasks.php
Create a new task.

**Request Body:**
```json
{
    "venue_id": 1,
    "title": "Follow up call",
    "description": "Call to discuss pilot agreement",
    "due_date": "2024-01-25"
}
```

### Analytics API

#### GET /api/analytics.php
Retrieve analytics data.

**Parameters:**
- `period` (optional): Time period (week, month, quarter, year)
- `metric` (optional): Specific metric to retrieve

**Response:**
```json
{
    "success": true,
    "data": {
        "meetings_booked": 25,
        "pilots_signed": 8,
        "installs_live": 5,
        "conversion_rate": 32,
        "venue_type_performance": {
            "mall": {"total": 15, "converted": 6},
            "gym": {"total": 20, "converted": 8},
            "hotel": {"total": 10, "converted": 2}
        }
    }
}
```

## Frontend Components

### Lead List Component
```html
<!-- Lead List with filtering and sorting -->
<div class="lead-list-container">
    <div class="filters">
        <select id="stage-filter">
            <option value="">All Stages</option>
            <option value="New">New</option>
            <option value="Contacted">Contacted</option>
            <option value="Meeting">Meeting</option>
            <option value="Pilot">Pilot</option>
            <option value="Installed">Installed</option>
            <option value="Lost">Lost</option>
        </select>
        
        <select id="type-filter">
            <option value="">All Types</option>
            <option value="mall">Mall</option>
            <option value="gym">Gym</option>
            <option value="hotel">Hotel</option>
        </select>
        
        <input type="text" id="search-input" placeholder="Search venues...">
    </div>
    
    <div class="lead-table">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Type</th>
                    <th>City</th>
                    <th>Stage</th>
                    <th>Fit Score</th>
                    <th>Decision Maker</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="leads-tbody">
                <!-- Populated via JavaScript -->
            </tbody>
        </table>
    </div>
</div>
```

### Meeting Mode Component
```html
<!-- Meeting Mode Interface -->
<div class="meeting-mode" id="meeting-mode">
    <div class="meeting-header">
        <h2>Meeting Mode - <span id="venue-name"></span></h2>
        <button id="exit-meeting-mode" class="btn-secondary">Exit Meeting</button>
    </div>
    
    <div class="meeting-content">
        <div class="talk-track">
            <h3>Talk Track</h3>
            <ol>
                <li>Introduction & what Essentia is</li>
                <li>What guests get</li>
                <li>What the venue gets (no money yet)</li>
                <li>Quick demo</li>
                <li>Discovery questions</li>
                <li>ROI calculation</li>
                <li>Walk the floor</li>
                <li>Close on 30-day pilot</li>
            </ol>
        </div>
        
        <div class="discovery-questions">
            <h3>Discovery Questions</h3>
            <form id="discovery-form">
                <div class="question">
                    <label>Daily foot traffic?</label>
                    <input type="text" name="foot_traffic" required>
                </div>
                <div class="question">
                    <label>Peak hours?</label>
                    <input type="text" name="peak_hours" required>
                </div>
                <div class="question">
                    <label>Target demographic?</label>
                    <input type="text" name="demographic" required>
                </div>
            </form>
        </div>
        
        <div class="roi-calculator">
            <h3>ROI Calculator</h3>
            <div class="roi-inputs">
                <label>Daily foot traffic: <span id="foot-traffic-display">0</span></label>
                <input type="range" id="foot-traffic-slider" min="1000" max="100000" value="10000">
                
                <label>Estimated conversion rate: <span id="conversion-display">1.5%</span></label>
                <input type="range" id="conversion-slider" min="0.5" max="5" step="0.1" value="1.5">
                
                <label>Average purchase price: $<span id="price-display">30</span></label>
                <input type="range" id="price-slider" min="20" max="50" value="30">
            </div>
            
            <div class="roi-results">
                <div class="result">
                    <strong>Daily Potential:</strong> <span id="daily-potential">$450</span>
                </div>
                <div class="result">
                    <strong>Monthly Revenue:</strong> <span id="monthly-revenue">$13,500</span>
                </div>
                <div class="result">
                    <strong>Venue Share (50%):</strong> <span id="venue-share">$6,750</span>
                </div>
            </div>
        </div>
        
        <div class="location-details">
            <h3>Location Details</h3>
            <form id="location-form">
                <div class="form-group">
                    <label>Proposed location:</label>
                    <textarea name="proposed_location" required></textarea>
                </div>
                <div class="form-group">
                    <label>Outlet distance (feet):</label>
                    <input type="number" name="outlet_distance" min="1" max="100" required>
                </div>
                <div class="form-group">
                    <label>Walkway width (feet):</label>
                    <input type="number" name="walkway_width" min="3" max="20" step="0.1" required>
                </div>
                <div class="form-group">
                    <label>Location photo:</label>
                    <input type="file" name="location_photo" accept="image/*">
                </div>
            </form>
        </div>
        
        <div class="meeting-actions">
            <button id="send-pilot-pack" class="btn-primary">Send Pilot Pack</button>
            <button id="schedule-follow-up" class="btn-secondary">Schedule Follow-up</button>
        </div>
    </div>
</div>
```

### Template System Component
```html
<!-- Email Template Selector -->
<div class="template-selector">
    <h3>Send Communication</h3>
    <div class="template-tabs">
        <button class="tab-btn active" data-type="email">Email</button>
        <button class="tab-btn" data-type="call">Call Script</button>
        <button class="tab-btn" data-type="linkedin">LinkedIn DM</button>
        <button class="tab-btn" data-type="followup">Follow-up</button>
    </div>
    
    <div class="template-content">
        <div class="template-list">
            <select id="template-select">
                <option value="">Select a template...</option>
                <option value="initial_contact">Initial Contact Email</option>
                <option value="meeting_followup">Meeting Follow-up</option>
                <option value="pilot_reminder">Pilot Agreement Reminder</option>
                <option value="install_confirmation">Installation Confirmation</option>
            </select>
        </div>
        
        <div class="template-preview">
            <h4>Preview:</h4>
            <div id="template-preview-content">
                <!-- Template content will be loaded here -->
            </div>
        </div>
        
        <div class="template-actions">
            <button id="send-communication" class="btn-primary">Send</button>
            <button id="edit-template" class="btn-secondary">Edit Template</button>
        </div>
    </div>
</div>
```

### Document Manager Component
```html
<!-- Document Management -->
<div class="document-manager">
    <h3>Documents</h3>
    
    <div class="document-actions">
        <button id="upload-document" class="btn-primary">Upload Document</button>
        <button id="generate-flyer" class="btn-secondary">Generate Flyer</button>
    </div>
    
    <div class="document-list">
        <table>
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Name</th>
                    <th>Size</th>
                    <th>Uploaded</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="documents-tbody">
                <!-- Documents will be populated here -->
            </tbody>
        </table>
    </div>
    
    <!-- Flyer Generator -->
    <div class="flyer-generator" id="flyer-generator" style="display: none;">
        <h4>Generate Custom Flyer</h4>
        <form id="flyer-form">
            <div class="form-group">
                <label>Venue Name:</label>
                <input type="text" id="flyer-venue-name" required>
            </div>
            <div class="form-group">
                <label>Machine Image:</label>
                <input type="file" id="machine-image" accept="image/*" required>
            </div>
            <div class="form-group">
                <label>Custom Message:</label>
                <textarea id="custom-message" placeholder="Optional custom message..."></textarea>
            </div>
            <button type="submit" class="btn-primary">Generate Flyer</button>
        </form>
        
        <div class="flyer-preview" id="flyer-preview">
            <!-- Generated flyer preview will appear here -->
        </div>
    </div>
</div>
```

### Task Management Component
```html
<!-- Today's Tasks -->
<div class="tasks-container">
    <h3>Today's Tasks</h3>
    
    <div class="task-filters">
        <button class="filter-btn active" data-filter="today">Today</button>
        <button class="filter-btn" data-filter="week">This Week</button>
        <button class="filter-btn" data-filter="overdue">Overdue</button>
    </div>
    
    <div class="task-list" id="task-list">
        <!-- Tasks will be populated here -->
    </div>
    
    <div class="task-actions">
        <button id="add-task" class="btn-primary">Add Task</button>
        <button id="mark-all-complete" class="btn-secondary">Mark All Complete</button>
    </div>
</div>
```

## User Workflows

### Daily Morning Routine (10 minutes)

1. **Open "Today's 25" Dashboard**
   - System automatically selects 25 high-priority leads
   - Prioritized by fit score, stage, and days since last contact

2. **Batch Communication**
   - Send 10 Email #1 templates to new leads
   - Make 5 phone calls using call scripts
   - Send 3 LinkedIn DMs with personalized messages
   - All activities auto-log with timestamps

3. **Automatic Follow-up Scheduling**
   - System creates next tasks based on response patterns
   - Emails → follow-up in 3 days
   - Calls → follow-up in 1 week
   - No response → LinkedIn DM in 2 days

### Meeting Workflow

1. **Pre-Meeting Setup**
   - Select venue from lead list
   - Click "Start Meeting Mode"
   - Review venue details and previous interactions

2. **Meeting Mode Interface**
   - Follow guided talk track
   - Record discovery answers in real-time
   - Use ROI calculator with venue's foot traffic data
   - Take location photo and measure distances

3. **Post-Meeting Actions**
   - Click "Send Pilot Pack" button
   - System automatically emails:
     - One-page pilot agreement
     - Certificate of Insurance (COI)
     - W-9 form
     - Location photo with measurements

4. **Follow-up Automation**
   - System schedules 48-hour reminder if no response
   - Creates tasks for next steps based on meeting outcome

### Lead Management Workflow

1. **Adding New Leads**
   - Manual entry via form
   - Import from CSV
   - Auto-import from website contact forms

2. **Lead Scoring**
   - Fit score (1-10) based on venue type and foot traffic
   - Automatic stage progression based on activities
   - Priority ranking for daily task selection

3. **Stage Progression**
   - New → Contacted (first email/call sent)
   - Contacted → Meeting (meeting scheduled)
   - Meeting → Pilot (pilot agreement signed)
   - Pilot → Installed (machine deployed)
   - Any stage → Lost (declined or no response after 3 attempts)

### Document Management Workflow

1. **Document Storage**
   - Centralized storage for all venue documents
   - Automatic categorization by document type
   - Version control for updated documents

2. **Flyer Generation**
   - Custom flyer with venue-specific information
   - Automatic inclusion of machine image and callouts
   - Print-ready PDF generation

3. **Email Attachments**
   - One-click attachment of relevant documents
   - Automatic document selection based on stage
   - Template integration for document packages

### Analytics and Reporting

1. **Daily Metrics**
   - Meetings booked
   - Pilots signed
   - Installs completed
   - Conversion rates by stage

2. **Performance Analysis**
   - Venue type performance comparison
   - Geographic performance mapping
   - Time-to-conversion tracking
   - Revenue forecasting

3. **Export Capabilities**
   - CSV export for external analysis
   - PDF reports for management
   - Automated weekly/monthly reports

## Installation & Setup

### System Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache 2.4 with mod_rewrite
- 100MB disk space minimum
- SSL certificate recommended

### Installation Steps

1. **Download and Extract**
   ```bash
   wget https://github.com/your-org/essential-crm/archive/main.zip
   unzip main.zip
   mv essential-crm-main /var/www/html/essential-crm
   ```

2. **Set Permissions**
   ```bash
   chown -R www-data:www-data /var/www/html/essential-crm
   chmod -R 755 /var/www/html/essential-crm
   chmod 777 /var/www/html/essential-crm/uploads
   ```

3. **Database Setup**
   ```bash
   mysql -u root -p
   CREATE DATABASE essential_crm;
   CREATE USER 'crm_user'@'localhost' IDENTIFIED BY 'secure_password';
   GRANT ALL PRIVILEGES ON essential_crm.* TO 'crm_user'@'localhost';
   FLUSH PRIVILEGES;
   ```

4. **Import Database Schema**
   ```bash
   mysql -u crm_user -p essential_crm < /var/www/html/essential-crm/database/schema.sql
   ```

5. **Configure Application**
   ```bash
   cp /var/www/html/essential-crm/config/database.php.example /var/www/html/essential-crm/config/database.php
   nano /var/www/html/essential-crm/config/database.php
   ```

6. **Apache Configuration**
   ```apache
   <VirtualHost *:80>
       ServerName essential-crm.local
       DocumentRoot /var/www/html/essential-crm
       
       <Directory /var/www/html/essential-crm>
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

## Configuration

### Database Configuration
```php
// config/database.php
<?php
return [
    'host' => 'localhost',
    'database' => 'essential_crm',
    'username' => 'crm_user',
    'password' => 'secure_password',
    'charset' => 'utf8mb4'
];
```

### Application Settings
```php
// config/settings.php
<?php
return [
    'app_name' => 'Essential CRM',
    'app_version' => '1.0.0',
    'timezone' => 'America/Los_Angeles',
    'upload_path' => '/var/www/html/essential-crm/uploads',
    'max_file_size' => '10MB',
    'allowed_file_types' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'],
    'email_settings' => [
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => 587,
        'smtp_username' => 'your-email@gmail.com',
        'smtp_password' => 'your-app-password',
        'from_email' => 'your-email@gmail.com',
        'from_name' => 'Essential CRM'
    ]
];
```

### Email Templates Configuration
```php
// config/templates.php
<?php
return [
    'initial_contact' => [
        'subject' => 'Introducing Essentia - New Revenue Opportunity for {{venue_name}}',
        'body' => file_get_contents(__DIR__ . '/../templates/initial_contact.html')
    ],
    'meeting_followup' => [
        'subject' => 'Thank you for meeting - Next steps for {{venue_name}}',
        'body' => file_get_contents(__DIR__ . '/../templates/meeting_followup.html')
    ]
];
```

This comprehensive documentation covers all aspects of Essential CRM, from system architecture to user workflows. The system is designed to be simple, reliable, and purpose-built for managing Essentia venue placements efficiently.