# Essential CRM - Function Documentation

## Overview

This document covers all public PHP functions, classes, and methods in the Essential CRM system. The application follows a simple MVC pattern with utility functions for common operations.

## Core Classes

### LeadManager Class

The main class for managing venue leads and their lifecycle.

#### Constructor
```php
public function __construct(PDO $db)
```
**Parameters:**
- `$db` (PDO): Database connection object

**Usage:**
```php
$leadManager = new LeadManager($database);
```

#### Methods

##### createLead($data)
Creates a new venue lead in the system.

**Parameters:**
- `$data` (array): Lead data including venue_name, venue_type, city, foot_traffic, decision_maker, email, phone, notes

**Returns:** (int) Lead ID on success, false on failure

**Example:**
```php
$leadData = [
    'venue_name' => 'Downtown Mall',
    'venue_type' => 'mall',
    'city' => 'Austin',
    'foot_traffic' => 10000,
    'decision_maker' => 'John Smith',
    'email' => 'john@downtownmall.com',
    'phone' => '555-0123',
    'notes' => 'High foot traffic, good location'
];

$leadId = $leadManager->createLead($leadData);
```

##### getLead($id)
Retrieves a specific lead by ID.

**Parameters:**
- `$id` (int): Lead ID

**Returns:** (array|false) Lead data array or false if not found

**Example:**
```php
$lead = $leadManager->getLead(123);
if ($lead) {
    echo "Lead: " . $lead['venue_name'];
}
```

##### updateLead($id, $data)
Updates an existing lead.

**Parameters:**
- `$id` (int): Lead ID
- `$data` (array): Fields to update

**Returns:** (bool) Success status

**Example:**
```php
$updateData = [
    'stage' => 'contacted',
    'score' => 75,
    'notes' => 'Initial contact made'
];
$success = $leadManager->updateLead(123, $updateData);
```

##### getLeads($filters = [])
Retrieves leads with optional filtering and sorting.

**Parameters:**
- `$filters` (array): Optional filters (stage, venue_type, city, sort, order)

**Returns:** (array) Array of lead data

**Example:**
```php
$filters = [
    'stage' => 'new',
    'venue_type' => 'mall',
    'sort' => 'foot_traffic',
    'order' => 'desc'
];
$leads = $leadManager->getLeads($filters);
```

##### deleteLead($id)
Soft deletes a lead (moves to 'lost' stage).

**Parameters:**
- `$id` (int): Lead ID

**Returns:** (bool) Success status

### ActivityManager Class

Manages all activities (emails, calls, meetings) for leads.

#### Constructor
```php
public function __construct(PDO $db)
```

#### Methods

##### createActivity($leadId, $data)
Creates a new activity for a lead.

**Parameters:**
- `$leadId` (int): Lead ID
- `$data` (array): Activity data (type, subject, content, outcome, next_action, next_action_date)

**Returns:** (int) Activity ID on success, false on failure

**Example:**
```php
$activityData = [
    'type' => 'email',
    'subject' => 'Follow-up on meeting',
    'content' => 'Thanks for meeting today...',
    'outcome' => 'sent',
    'next_action' => 'follow_up_call',
    'next_action_date' => '2024-01-23'
];
$activityId = $activityManager->createActivity(123, $activityData);
```

##### getActivities($leadId)
Gets all activities for a specific lead.

**Parameters:**
- `$leadId` (int): Lead ID

**Returns:** (array) Array of activity data

##### getTodaysTasks()
Gets today's tasks (Today's 25).

**Returns:** (array) Array of tasks due today

**Example:**
```php
$todaysTasks = $activityManager->getTodaysTasks();
foreach ($todaysTasks as $task) {
    echo "Task: " . $task['subject'] . " for " . $task['lead_name'];
}
```

### MeetingManager Class

Handles meeting mode functionality and ROI calculations.

#### Constructor
```php
public function __construct(PDO $db)
```

#### Methods

##### getMeetingData($leadId)
Gets meeting mode data for a lead.

**Parameters:**
- `$leadId` (int): Lead ID

**Returns:** (array) Meeting data including talk track, checklist, and ROI calculator

**Example:**
```php
$meetingData = $meetingManager->getMeetingData(123);
$talkTrack = $meetingData['talk_track'];
$checklist = $meetingData['checklist'];
$roiData = $meetingData['roi_calculator'];
```

##### calculateROI($data)
Calculates ROI for a venue.

**Parameters:**
- `$data` (array): ROI calculation parameters (daily_guests, conversion_rate, average_transaction, venue_share, etc.)

**Returns:** (array) ROI calculation results

**Example:**
```php
$roiParams = [
    'daily_guests' => 10000,
    'conversion_rate' => 0.02,
    'average_transaction' => 15.00,
    'venue_share' => 0.30
];
$roiResults = $meetingManager->calculateROI($roiParams);
echo "Daily revenue: $" . $roiResults['projected_daily_revenue'];
```

##### uploadLocationPhoto($leadId, $photoFile)
Uploads a photo of the proposed location.

**Parameters:**
- `$leadId` (int): Lead ID
- `$photoFile` (array): $_FILES array for the uploaded photo

**Returns:** (string|false) Photo URL on success, false on failure

##### recordMeasurements($leadId, $measurements)
Records location measurements.

**Parameters:**
- `$leadId` (int): Lead ID
- `$measurements` (array): Measurement data (outlet_distance, walkway_width, ceiling_height, location_notes)

**Returns:** (bool) Success status

### DocumentManager Class

Manages documents and file attachments.

#### Constructor
```php
public function __construct(PDO $db)
```

#### Methods

##### getDocuments()
Gets all available documents.

**Returns:** (array) Array of document data

##### sendPilotPack($leadId, $documents, $customMessage)
Sends pilot agreement package to a lead.

**Parameters:**
- `$leadId` (int): Lead ID
- `$documents` (array): Array of document IDs to include
- `$customMessage` (string): Custom message for the email

**Returns:** (array) Send status and tracking information

**Example:**
```php
$documents = ['pilot_agreement', 'coi', 'w9'];
$message = "Thanks for your time today. Here's the pilot agreement we discussed.";
$result = $documentManager->sendPilotPack(123, $documents, $message);
```

### TemplateManager Class

Handles communication templates and variable substitution.

#### Constructor
```php
public function __construct(PDO $db)
```

#### Methods

##### getTemplates()
Gets all communication templates.

**Returns:** (array) Array of template data

##### sendTemplate($templateId, $leadId, $customVariables = [])
Sends a template to a lead with variable substitution.

**Parameters:**
- `$templateId` (int): Template ID
- `$leadId` (int): Lead ID
- `$customVariables` (array): Additional variables for substitution

**Returns:** (array) Send status and tracking information

**Example:**
```php
$customVars = [
    'venue_name' => 'Downtown Mall',
    'decision_maker' => 'John Smith'
];
$result = $templateManager->sendTemplate(1, 123, $customVars);
```

### AnalyticsManager Class

Provides analytics and reporting functionality.

#### Constructor
```php
public function __construct(PDO $db)
```

#### Methods

##### getDashboardData()
Gets dashboard analytics data.

**Returns:** (array) Dashboard analytics including leads, activities, conversion rates, and revenue

**Example:**
```php
$analytics = $analyticsManager->getDashboardData();
echo "Total leads: " . $analytics['leads']['total'];
echo "Meeting rate: " . ($analytics['conversion']['meeting_rate'] * 100) . "%";
```

##### getVenueTypeAnalytics()
Gets analytics broken down by venue type.

**Returns:** (array) Analytics data by venue type

##### getConversionFunnel()
Gets conversion funnel data.

**Returns:** (array) Conversion funnel metrics

## Utility Functions

### Database Functions

#### db_connect()
Establishes database connection.

**Returns:** (PDO|false) Database connection object or false on failure

**Example:**
```php
$db = db_connect();
if (!$db) {
    die("Database connection failed");
}
```

#### sanitize_input($data)
Sanitizes user input data.

**Parameters:**
- `$data` (mixed): Input data to sanitize

**Returns:** (mixed) Sanitized data

#### validate_email($email)
Validates email address format.

**Parameters:**
- `$email` (string): Email address to validate

**Returns:** (bool) True if valid, false otherwise

### File Upload Functions

#### upload_file($file, $directory, $allowedTypes = [])
Handles file uploads with validation.

**Parameters:**
- `$file` (array): $_FILES array
- `$directory` (string): Upload directory
- `$allowedTypes` (array): Allowed file types

**Returns:** (string|false) Uploaded file path or false on failure

**Example:**
```php
$allowedTypes = ['jpg', 'jpeg', 'png', 'pdf'];
$uploadPath = upload_file($_FILES['photo'], '/uploads/meetings/', $allowedTypes);
```

#### generate_filename($originalName, $prefix = '')
Generates a unique filename.

**Parameters:**
- `$originalName` (string): Original filename
- `$prefix` (string): Optional prefix

**Returns:** (string) Generated filename

### Email Functions

#### send_email($to, $subject, $message, $attachments = [])
Sends email with optional attachments.

**Parameters:**
- `$to` (string|array): Recipient email(s)
- `$subject` (string): Email subject
- `$message` (string): Email message
- `$attachments` (array): Optional file attachments

**Returns:** (bool) Success status

**Example:**
```php
$attachments = ['/documents/pilot_agreement.pdf'];
$success = send_email('john@downtownmall.com', 'Pilot Agreement', $message, $attachments);
```

#### process_template($template, $variables)
Processes template with variable substitution.

**Parameters:**
- `$template` (string): Template content
- `$variables` (array): Variables for substitution

**Returns:** (string) Processed template

**Example:**
```php
$template = "Hi {{decision_maker}}, I wanted to reach out about {{venue_name}}...";
$variables = [
    'decision_maker' => 'John Smith',
    'venue_name' => 'Downtown Mall'
];
$processed = process_template($template, $variables);
```

### Validation Functions

#### validate_lead_data($data)
Validates lead creation/update data.

**Parameters:**
- `$data` (array): Lead data to validate

**Returns:** (array) Validation results with errors

**Example:**
```php
$validation = validate_lead_data($leadData);
if (!$validation['valid']) {
    foreach ($validation['errors'] as $error) {
        echo "Error: " . $error;
    }
}
```

#### validate_activity_data($data)
Validates activity creation data.

**Parameters:**
- `$data` (array): Activity data to validate

**Returns:** (array) Validation results

### Helper Functions

#### format_currency($amount)
Formats currency values.

**Parameters:**
- `$amount` (float): Amount to format

**Returns:** (string) Formatted currency string

**Example:**
```php
echo format_currency(1234.56); // Output: $1,234.56
```

#### format_date($date, $format = 'Y-m-d')
Formats date values.

**Parameters:**
- `$date` (string): Date to format
- `$format` (string): Date format string

**Returns:** (string) Formatted date

#### calculate_days_between($date1, $date2)
Calculates days between two dates.

**Parameters:**
- `$date1` (string): First date
- `$date2` (string): Second date

**Returns:** (int) Number of days between dates

#### generate_roi_flyer($leadData)
Generates a custom flyer for a lead.

**Parameters:**
- `$leadData` (array): Lead data for flyer generation

**Returns:** (array) Flyer generation results (URLs, preview)

#### get_venue_type_icon($venueType)
Gets icon class for venue type.

**Parameters:**
- `$venueType` (string): Venue type

**Returns:** (string) CSS icon class

#### calculate_lead_score($leadData)
Calculates lead scoring based on various factors.

**Parameters:**
- `$leadData` (array): Lead data for scoring

**Returns:** (int) Lead score (0-100)

### Session Management Functions

#### start_session()
Starts user session.

**Returns:** (bool) Success status

#### check_authentication()
Checks if user is authenticated.

**Returns:** (bool) Authentication status

#### logout_user()
Logs out current user.

**Returns:** (bool) Success status

### Configuration Functions

#### get_config($key)
Gets configuration value.

**Parameters:**
- `$key` (string): Configuration key

**Returns:** (mixed) Configuration value

**Example:**
```php
$smtpHost = get_config('smtp_host');
$maxFileSize = get_config('max_upload_size');
```

#### set_config($key, $value)
Sets configuration value.

**Parameters:**
- `$key` (string): Configuration key
- `$value` (mixed): Configuration value

**Returns:** (bool) Success status

## Error Handling

### Exception Classes

#### CRMException
Base exception class for CRM-specific errors.

```php
class CRMException extends Exception
{
    public function __construct($message, $code = 0, Exception $previous = null)
}
```

#### ValidationException
Exception for validation errors.

```php
class ValidationException extends CRMException
{
    protected $errors = [];
    
    public function getErrors()
    public function addError($field, $message)
}
```

#### DatabaseException
Exception for database errors.

```php
class DatabaseException extends CRMException
{
    public function __construct($message, $sql = '', $code = 0)
}
```

### Error Handling Functions

#### handle_error($error, $context = [])
Handles application errors.

**Parameters:**
- `$error` (string|Exception): Error message or exception
- `$context` (array): Additional context data

**Returns:** (array) Error response data

#### log_error($message, $level = 'ERROR')
Logs error messages.

**Parameters:**
- `$message` (string): Error message
- `$level` (string): Log level (DEBUG, INFO, WARNING, ERROR, CRITICAL)

**Returns:** (bool) Success status

## Usage Examples

### Complete Lead Creation Workflow

```php
<?php
require_once 'includes/autoload.php';

try {
    // Initialize managers
    $db = db_connect();
    $leadManager = new LeadManager($db);
    $activityManager = new ActivityManager($db);
    
    // Create new lead
    $leadData = [
        'venue_name' => 'New Shopping Center',
        'venue_type' => 'mall',
        'city' => 'Dallas',
        'foot_traffic' => 15000,
        'decision_maker' => 'Sarah Johnson',
        'email' => 'sarah@shoppingcenter.com',
        'phone' => '555-0789',
        'notes' => 'High-end shopping center with good demographics'
    ];
    
    $leadId = $leadManager->createLead($leadData);
    
    if ($leadId) {
        // Create initial activity
        $activityData = [
            'type' => 'email',
            'subject' => 'New Revenue Opportunity',
            'content' => 'Hi Sarah, I wanted to reach out about a new revenue opportunity...',
            'outcome' => 'sent',
            'next_action' => 'follow_up_call',
            'next_action_date' => date('Y-m-d', strtotime('+2 days'))
        ];
        
        $activityManager->createActivity($leadId, $activityData);
        
        echo "Lead created successfully with ID: " . $leadId;
    }
    
} catch (CRMException $e) {
    echo "CRM Error: " . $e->getMessage();
} catch (Exception $e) {
    echo "General Error: " . $e->getMessage();
}
?>
```

### Meeting Mode Workflow

```php
<?php
// Get meeting data for a lead
$meetingManager = new MeetingManager($db);
$meetingData = $meetingManager->getMeetingData(123);

// Display talk track
echo "<h3>Talk Track:</h3>";
foreach ($meetingData['talk_track'] as $step) {
    echo "<li>" . $step . "</li>";
}

// Calculate ROI
$roiParams = [
    'daily_guests' => $meetingData['lead']['foot_traffic'],
    'conversion_rate' => 0.02,
    'average_transaction' => 15.00,
    'venue_share' => 0.30
];

$roiResults = $meetingManager->calculateROI($roiParams);

echo "<h3>ROI Projection:</h3>";
echo "Daily Revenue: " . format_currency($roiResults['projected_daily_revenue']);
echo "Monthly Revenue: " . format_currency($roiResults['projected_monthly_revenue']);
echo "Venue Monthly Share: " . format_currency($roiResults['venue_monthly_share']);
?>
```

This comprehensive function documentation covers all the major components and utilities that would be part of the Essential CRM system, providing developers with clear usage examples and parameter descriptions for each function and class method.