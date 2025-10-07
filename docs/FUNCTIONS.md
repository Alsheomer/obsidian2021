# Essential CRM Function Reference

Complete reference for all PHP classes and JavaScript functions.

## Table of Contents

1. [PHP Classes](#php-classes)
   - [Database](#database-class)
   - [Lead](#lead-class)
   - [Activity](#activity-class)
   - [Task](#task-class)
   - [Template](#template-class)
   - [MeetingDetail](#meetingdetail-class)
   - [Document](#document-class)
   - [Analytics](#analytics-class)
2. [Helper Functions](#helper-functions)
3. [JavaScript Functions](#javascript-functions)

---

## PHP Classes

### Database Class

**File:** `/includes/Database.php`

Singleton database connection and query handler using PDO.

#### Methods

##### `getInstance()`
```php
public static function getInstance(): Database
```
Returns singleton instance of Database class.

**Example:**
```php
$db = Database::getInstance();
```

---

##### `getConnection()`
```php
public function getConnection(): PDO
```
Returns PDO connection object.

**Example:**
```php
$pdo = $db->getConnection();
```

---

##### `select()`
```php
public function select(string $query, array $params = []): array
```
Execute SELECT query and return all results.

**Parameters:**
- `$query` - SQL query string
- `$params` - Array of bound parameters

**Returns:** Array of associative arrays

**Example:**
```php
$results = $db->select(
    "SELECT * FROM leads WHERE stage = :stage",
    ['stage' => 'meeting']
);
```

---

##### `selectOne()`
```php
public function selectOne(string $query, array $params = []): ?array
```
Execute SELECT query and return single row.

**Returns:** Associative array or null

**Example:**
```php
$lead = $db->selectOne(
    "SELECT * FROM leads WHERE id = :id",
    ['id' => 1]
);
```

---

##### `insert()`
```php
public function insert(string $table, array $data): int|bool
```
Insert row into table.

**Parameters:**
- `$table` - Table name
- `$data` - Associative array of column => value

**Returns:** Last insert ID or false

**Example:**
```php
$id = $db->insert('leads', [
    'venue_name' => 'New Venue',
    'venue_type' => 'mall',
    'city' => 'Chicago'
]);
```

---

##### `update()`
```php
public function update(string $table, array $data, string $where, array $whereParams = []): bool
```
Update table rows.

**Parameters:**
- `$table` - Table name
- `$data` - Columns to update
- `$where` - WHERE clause
- `$whereParams` - Parameters for WHERE

**Returns:** Success boolean

**Example:**
```php
$success = $db->update(
    'leads',
    ['score' => 9],
    'id = :id',
    ['id' => 1]
);
```

---

##### `delete()`
```php
public function delete(string $table, string $where, array $params = []): bool
```
Delete from table.

**Example:**
```php
$db->delete('leads', 'id = :id', ['id' => 1]);
```

---

##### `execute()`
```php
public function execute(string $query, array $params = []): bool
```
Execute any SQL query.

**Example:**
```php
$db->execute("UPDATE leads SET score = score + 1 WHERE stage = :stage", ['stage' => 'pilot']);
```

---

##### `beginTransaction()`, `commit()`, `rollback()`
```php
public function beginTransaction(): bool
public function commit(): bool
public function rollback(): bool
```
Transaction control.

**Example:**
```php
$db->beginTransaction();
try {
    $db->insert('leads', [...]);
    $db->insert('activities', [...]);
    $db->commit();
} catch (Exception $e) {
    $db->rollback();
}
```

---

### Lead Class

**File:** `/includes/Lead.php`

Manages venue leads.

#### Methods

##### `create()`
```php
public function create(array $data): int|bool
```
Create new lead.

**Required fields:** venue_name, venue_type, city

**Example:**
```php
$lead = new Lead();
$id = $lead->create([
    'venue_name' => 'Fitness Center',
    'venue_type' => 'gym',
    'city' => 'Los Angeles',
    'foot_traffic_estimate' => 5000,
    'score' => 7
]);
```

---

##### `getById()`
```php
public function getById(int $id): ?array
```
Get single lead by ID.

**Example:**
```php
$leadData = $lead->getById(1);
echo $leadData['venue_name']; // "Downtown Mall"
```

---

##### `getAll()`
```php
public function getAll(array $filters = [], string $orderBy = 'created_at', string $order = 'DESC'): array
```
Get all leads with optional filters.

**Filters:**
- `stage` - Filter by stage
- `venue_type` - Filter by type
- `score_min` - Minimum score
- `search` - Search term

**Example:**
```php
$leads = $lead->getAll([
    'stage' => 'meeting',
    'score_min' => 7
], 'score', 'DESC');
```

---

##### `update()`
```php
public function update(int $id, array $data): bool
```
Update lead.

**Example:**
```php
$lead->update(1, [
    'score' => 9,
    'notes' => 'Very interested'
]);
```

---

##### `updateStage()`
```php
public function updateStage(int $id, string $stage): bool
```
Update lead stage.

**Valid stages:** new, contacted, meeting, pilot, installed, lost

**Example:**
```php
$lead->updateStage(1, 'pilot');
```

---

##### `getByStage()`
```php
public function getByStage(string $stage): array
```
Get all leads in specific stage.

**Example:**
```php
$meetingLeads = $lead->getByStage('meeting');
```

---

##### `getTodaysOutreach()`
```php
public function getTodaysOutreach(int $limit = 25): array
```
Get prioritized leads for daily outreach.

**Returns:** Leads sorted by:
1. Days since last contact
2. Score (highest first)
3. Created date

**Example:**
```php
$outreach = $lead->getTodaysOutreach(25);
```

---

##### `getStageStats()`
```php
public function getStageStats(): array
```
Get count of leads by stage.

**Returns:**
```php
[
    'new' => 45,
    'contacted' => 30,
    'meeting' => 12,
    // ...
]
```

---

##### `getConversionByVenueType()`
```php
public function getConversionByVenueType(): array
```
Get conversion statistics by venue type.

**Returns:**
```php
[
    [
        'venue_type' => 'mall',
        'total' => 45,
        'installed' => 8,
        'conversion_rate' => 17.78
    ],
    // ...
]
```

---

##### `calculateROI()`
```php
public function calculateROI(int $leadId, ?float $conversionRate = null, ?float $avgSale = null): ?array
```
Calculate ROI for a lead.

**Parameters:**
- `$leadId` - Lead ID
- `$conversionRate` - Conversion rate (default: 0.02)
- `$avgSale` - Average sale (default: 15)

**Returns:**
```php
[
    'foot_traffic' => 10000,
    'conversion_rate' => '2%',
    'daily_transactions' => 200,
    'daily_revenue' => 3000,
    'monthly_revenue' => 90000,
    'venue_monthly_share' => 45000
]
```

**Example:**
```php
$roi = $lead->calculateROI(1, 0.025, 18);
```

---

### Activity Class

**File:** `/includes/Activity.php`

Manages activities (emails, calls, meetings, DMs).

#### Methods

##### `log()`
```php
public function log(array $data): int|bool
```
Log an activity.

**Required:** lead_id, activity_type

**Example:**
```php
$activity = new Activity();
$id = $activity->log([
    'lead_id' => 1,
    'activity_type' => 'email',
    'subject' => 'Follow up',
    'content' => 'Hi John...',
    'outcome' => 'positive'
]);
```

---

##### `logEmail()`
```php
public function logEmail(int $leadId, string $subject, string $content): int|bool
```
Shortcut for logging email.

**Example:**
```php
$activity->logEmail(1, 'Subject Line', 'Email body...');
```

---

##### `logCall()`
```php
public function logCall(int $leadId, string $notes, string $outcome = 'neutral'): int|bool
```
Log call activity.

**Outcomes:** positive, neutral, negative, no_response

---

##### `logMeeting()`
```php
public function logMeeting(int $leadId, string $notes, string $outcome = 'positive'): int|bool
```
Log meeting activity.

---

##### `logDM()`
```php
public function logDM(int $leadId, string $message): int|bool
```
Log LinkedIn DM.

---

##### `getByLead()`
```php
public function getByLead(int $leadId, ?string $type = null): array
```
Get activities for a lead, optionally filtered by type.

**Example:**
```php
$emails = $activity->getByLead(1, 'email');
$all = $activity->getByLead(1);
```

---

##### `getTimeline()`
```php
public function getTimeline(int $leadId): array
```
Get activity timeline with lead details.

---

##### `getRecent()`
```php
public function getRecent(int $limit = 50): array
```
Get recent activities across all leads.

---

### Task Class

**File:** `/includes/Task.php`

Manages follow-up tasks.

#### Methods

##### `create()`
```php
public function create(array $data): int|bool
```
Create task.

**Required:** lead_id, task_type, title, due_date

**Example:**
```php
$task = new Task();
$id = $task->create([
    'lead_id' => 1,
    'task_type' => 'call',
    'title' => 'Follow up call',
    'due_date' => '2025-10-09',
    'priority' => 'high'
]);
```

---

##### `getTodaysTasks()`
```php
public function getTodaysTasks(): array
```
Get all tasks due today with lead details.

**Example:**
```php
$tasks = $task->getTodaysTasks();
foreach ($tasks as $t) {
    echo $t['title'] . ' - ' . $t['venue_name'];
}
```

---

##### `getOverdue()`
```php
public function getOverdue(): array
```
Get overdue tasks.

---

##### `getUpcoming()`
```php
public function getUpcoming(int $days = 7): array
```
Get tasks due in next N days.

---

##### `markCompleted()`
```php
public function markCompleted(int $id): bool
```
Mark task as completed.

**Example:**
```php
$task->markCompleted(5);
```

---

##### `createAutoFollowUp()`
```php
public function createAutoFollowUp(int $leadId, string $activityType, int $daysUntilDue = 2): int|bool
```
Create automatic follow-up task after activity.

**Example:**
```php
// After logging email
$task->createAutoFollowUp(1, 'email', 2); // Follow up in 2 days
```

---

##### `snooze()`
```php
public function snooze(int $id, string $newDate): bool
```
Postpone task to new date.

---

### Template Class

**File:** `/includes/Template.php`

Manages message templates.

#### Methods

##### `create()`
```php
public function create(array $data): int|bool
```
Create template.

**Required:** template_type, template_name, content

**Example:**
```php
$template = new Template();
$id = $template->create([
    'template_type' => 'email',
    'template_name' => 'Custom Outreach',
    'subject' => 'Opportunity for {{venue_name}}',
    'content' => 'Hi {{decision_maker}}...'
]);
```

---

##### `getByType()`
```php
public function getByType(string $type): array
```
Get all templates of specific type.

**Types:** email, call_script, linkedin_dm, follow_up

---

##### `render()`
```php
public function render(int $templateId, array $leadData): ?array
```
Render template with lead data.

**Returns:**
```php
[
    'subject' => 'Filled subject',
    'content' => 'Filled content',
    'template_type' => 'email'
]
```

**Example:**
```php
$rendered = $template->render(1, [
    'venue_name' => 'Downtown Mall',
    'decision_maker' => 'John Smith',
    'city' => 'New York'
]);

echo $rendered['subject']; // "Opportunity for Downtown Mall"
```

---

##### `extractVariables()`
```php
public function extractVariables(string $content): array
```
Extract variable names from template content.

**Example:**
```php
$vars = $template->extractVariables("Hi {{name}}, welcome to {{venue}}!");
// Returns: ['name', 'venue']
```

---

### MeetingDetail Class

**File:** `/includes/MeetingDetail.php`

Manages meeting details.

#### Methods

##### `create()`
```php
public function create(array $data): int|bool
```
Create meeting detail record.

**Required:** lead_id

---

##### `getByLead()`
```php
public function getByLead(int $leadId): array
```
Get all meetings for a lead.

---

##### `getLatestByLead()`
```php
public function getLatestByLead(int $leadId): ?array
```
Get most recent meeting for lead.

---

##### `saveDiscoveryAnswers()`
```php
public function saveDiscoveryAnswers(int $id, array $answers): bool
```
Save discovery Q&A as JSON.

**Example:**
```php
$meeting = new MeetingDetail();
$meeting->saveDiscoveryAnswers(1, [
    'peak_time' => 'Weekends 2-6pm',
    'customer_profile' => 'Ages 25-45',
    'timeline' => '2 weeks'
]);
```

---

##### `saveROICalculation()`
```php
public function saveROICalculation(int $id, array $roiData): bool
```
Save ROI calculation as JSON.

---

##### `uploadSpotPhoto()`
```php
public function uploadSpotPhoto(int $id, array $file): bool
```
Upload and save spot photo.

**Parameters:**
- `$id` - Meeting detail ID
- `$file` - $_FILES array element

**Example:**
```php
if (isset($_FILES['spot_photo'])) {
    $meeting->uploadSpotPhoto(1, $_FILES['spot_photo']);
}
```

---

##### `markPilotSent()`
```php
public function markPilotSent(int $id): bool
```
Mark pilot agreement as sent.

---

##### `getPendingPilots()`
```php
public function getPendingPilots(): array
```
Get all meetings where pilot hasn't been sent.

---

### Document Class

**File:** `/includes/Document.php`

Manages document storage.

#### Methods

##### `upload()`
```php
public function upload(array $file, string $documentType, ?int $leadId = null, ?string $documentName = null): int|bool
```
Upload document.

**Parameters:**
- `$file` - $_FILES element
- `$documentType` - flyer, coi, w9, pilot_agreement, other
- `$leadId` - Lead ID (null for templates)
- `$documentName` - Custom name

**Example:**
```php
$doc = new Document();
$id = $doc->upload(
    $_FILES['file'],
    'pilot_agreement',
    1,
    'Pilot - Downtown Mall'
);
```

---

##### `getByLead()`
```php
public function getByLead(int $leadId, ?string $type = null): array
```
Get documents for a lead.

---

##### `getTemplates()`
```php
public function getTemplates(?string $type = null): array
```
Get template documents (not lead-specific).

---

##### `getPilotPack()`
```php
public function getPilotPack(?int $leadId = null): array
```
Get complete pilot pack documents.

**Returns:**
```php
[
    'coi' => [...],
    'w9' => [...],
    'pilot_agreement' => [...],
    'flyer' => [...]
]
```

---

##### `copyTemplate()`
```php
public function copyTemplate(int $templateId, int $leadId): int|bool
```
Copy template document for specific lead.

---

##### `download()`
```php
public function download(int $id): bool
```
Output document download (exits script).

---

### Analytics Class

**File:** `/includes/Analytics.php`

Handles statistics and reporting.

#### Methods

##### `updateDailyStat()`
```php
public function updateDailyStat(string $statType, int $count = 1): bool
```
Increment daily stat counter.

**Stat Types:**
- meetings_booked
- pilots_signed
- installs_completed
- leads_added
- emails_sent
- calls_made

**Example:**
```php
$analytics = new Analytics();
$analytics->updateDailyStat('emails_sent', 1);
```

---

##### `getTodaysStats()`
```php
public function getTodaysStats(): array
```
Get today's statistics.

---

##### `getWeekStats()`
```php
public function getWeekStats(): array
```
Get this week's aggregated stats.

---

##### `getMonthStats()`
```php
public function getMonthStats(): array
```
Get this month's aggregated stats.

---

##### `getConversionFunnel()`
```php
public function getConversionFunnel(): array
```
Get pipeline conversion statistics.

**Returns:**
```php
[
    'total_leads' => 100,
    'contacted' => 75,
    'meeting' => 25,
    'pilot' => 15,
    'installed' => 8,
    'contact_rate' => 75.00,
    'meeting_rate' => 25.00,
    'pilot_rate' => 15.00,
    'install_rate' => 8.00
]
```

---

##### `getVenueTypePerformance()`
```php
public function getVenueTypePerformance(): array
```
Get performance statistics by venue type.

---

##### `getDashboardSummary()`
```php
public function getDashboardSummary(): array
```
Get complete dashboard data.

**Returns:**
```php
[
    'today' => [...],
    'week' => [...],
    'month' => [...],
    'funnel' => [...],
    'venue_performance' => [...],
    'top_leads' => [...]
]
```

---

##### `exportToCSV()`
```php
public function exportToCSV(string $startDate, string $endDate): string
```
Generate CSV export of statistics.

**Returns:** CSV string

---

## Helper Functions

**File:** `/includes/helpers.php`

### Data Formatting

##### `sanitize()`
```php
function sanitize(string $data): string
```
Sanitize input data (strip tags, HTML encode).

---

##### `validateEmail()`
```php
function validateEmail(string $email): bool
```
Validate email address format.

---

##### `formatPhone()`
```php
function formatPhone(string $phone): string
```
Format phone to (XXX) XXX-XXXX.

---

##### `formatCurrency()`
```php
function formatCurrency(float $amount): string
```
Format as currency: $X,XXX.XX

---

##### `formatDate()`
```php
function formatDate(string $date, string $format = 'M j, Y'): string
```
Format date for display.

---

##### `getRelativeTime()`
```php
function getRelativeTime(string $date): string
```
Get relative time (e.g., "2 days ago").

### Display Functions

##### `getStageBadgeClass()`
```php
function getStageBadgeClass(string $stage): string
```
Get Bootstrap badge class for stage.

**Returns:** badge-primary, badge-info, etc.

---

##### `getStageDisplayName()`
```php
function getStageDisplayName(string $stage): string
```
Get display name for stage.

---

##### `getVenueTypeIcon()`
```php
function getVenueTypeIcon(string $type): string
```
Get Font Awesome icon class for venue type.

**Returns:** fa-shopping-bag, fa-dumbbell, etc.

---

##### `getPriorityBadgeClass()`
```php
function getPriorityBadgeClass(string $priority): string
```
Get badge class for priority level.

### Response Functions

##### `jsonResponse()`
```php
function jsonResponse(array $data, int $statusCode = 200): void
```
Send JSON response and exit.

**Example:**
```php
jsonResponse(['success' => true, 'data' => $results]);
```

---

##### `errorResponse()`
```php
function errorResponse(string $message, int $statusCode = 400): void
```
Send error response and exit.

---

##### `successResponse()`
```php
function successResponse($data = null, string $message = 'Success'): void
```
Send success response and exit.

### Utility Functions

##### `breadcrumb()`
```php
function breadcrumb(array $items): string
```
Generate breadcrumb navigation HTML.

**Example:**
```php
echo breadcrumb([
    ['text' => 'Home', 'url' => '/'],
    ['text' => 'Leads', 'url' => '/leads.php'],
    ['text' => 'Lead Detail']
]);
```

---

##### `paginate()`
```php
function paginate(array $items, int $page = 1, int $perPage = 20): array
```
Paginate array of items.

**Returns:**
```php
[
    'items' => [...],
    'page' => 1,
    'per_page' => 20,
    'total' => 100,
    'total_pages' => 5
]
```

---

##### `redirect()`
```php
function redirect(string $url): void
```
Redirect to URL and exit.

---

## JavaScript Functions

**File:** `/assets/js/main.js`

### EssentialCRM Object

Main JavaScript SDK for API interaction.

##### `api()`
```javascript
async api(endpoint, method = 'GET', data = null): Promise
```
Make API request.

**Example:**
```javascript
const result = await EssentialCRM.api('leads.php?id=1', 'GET');

await EssentialCRM.api('leads.php', 'POST', {
    venue_name: 'New Venue',
    venue_type: 'mall',
    city: 'Chicago'
});
```

---

##### `showAlert()`
```javascript
showAlert(message, type = 'success'): void
```
Display alert message.

**Types:** success, danger, warning, info

**Example:**
```javascript
EssentialCRM.showAlert('Lead created!', 'success');
EssentialCRM.showAlert('Error occurred', 'danger');
```

---

##### `showLoading()`
```javascript
showLoading(): void
```
Show loading spinner overlay.

---

##### `hideLoading()`
```javascript
hideLoading(): void
```
Hide loading spinner.

---

##### `formatCurrency()`
```javascript
formatCurrency(amount): string
```
Format number as currency.

**Example:**
```javascript
EssentialCRM.formatCurrency(45000); // "$45,000.00"
```

---

##### `formatDate()`
```javascript
formatDate(dateString): string
```
Format date string.

---

##### `getRelativeTime()`
```javascript
getRelativeTime(dateString): string
```
Get relative time description.

---

##### `getStageBadge()`
```javascript
getStageBadge(stage): string
```
Get HTML badge for stage.

**Returns:** `<span class="badge badge-primary">New</span>`

---

##### `getVenueIcon()`
```javascript
getVenueIcon(type): string
```
Get icon class for venue type.

---

##### `calculateROI()`
```javascript
calculateROI(footTraffic, conversionRate = 0.02, avgSale = 15): object
```
Calculate ROI client-side.

**Returns:**
```javascript
{
    footTraffic: 10000,
    conversionRate: "2%",
    dailyTransactions: 200,
    dailyRevenue: 3000,
    monthlyRevenue: 90000,
    venueMonthlyShare: 45000
}
```

**Example:**
```javascript
const roi = EssentialCRM.calculateROI(10000, 0.02, 15);
console.log(roi.venueMonthlyShare); // 45000
```

---

##### `copyToClipboard()`
```javascript
copyToClipboard(text): void
```
Copy text to clipboard.

**Example:**
```javascript
EssentialCRM.copyToClipboard('Text to copy');
```

---

##### `validateEmail()`
```javascript
validateEmail(email): boolean
```
Validate email format.

---

##### `formatPhone()`
```javascript
formatPhone(phone): string
```
Format phone number.

---

##### `debounce()`
```javascript
debounce(func, wait): function
```
Debounce function execution.

**Example:**
```javascript
const debouncedSearch = EssentialCRM.debounce(function() {
    // Search logic
}, 300);

$('#search').on('keyup', debouncedSearch);
```

---

## Usage Examples

### Creating a Lead with Activity

```php
// PHP
$lead = new Lead();
$activity = new Activity();
$task = new Task();

// Create lead
$leadId = $lead->create([
    'venue_name' => 'Downtown Fitness',
    'venue_type' => 'gym',
    'city' => 'Chicago',
    'decision_maker' => 'Sarah Johnson',
    'email' => 'sarah@gym.com',
    'foot_traffic_estimate' => 3000,
    'score' => 8
]);

// Log initial email
$activity->logEmail($leadId, 'Initial Outreach', 'Hi Sarah...');

// Create follow-up task
$task->create([
    'lead_id' => $leadId,
    'task_type' => 'call',
    'title' => 'Follow up on email',
    'due_date' => date('Y-m-d', strtotime('+2 days')),
    'priority' => 'high'
]);
```

### Using Templates

```php
// PHP
$template = new Template();
$lead = new Lead();

// Get lead data
$leadData = $lead->getById(1);

// Render template
$rendered = $template->render(1, $leadData);

echo $rendered['subject']; // "Opportunity for Downtown Mall"
echo $rendered['content']; // "Hi John Smith..."
```

### Complete Meeting Workflow

```php
// PHP
$meeting = new MeetingDetail();
$lead = new Lead();
$activity = new Activity();

// Create meeting record
$meetingId = $meeting->create(['lead_id' => 1]);

// Save discovery answers
$meeting->saveDiscoveryAnswers($meetingId, [
    'peak_time' => 'Weekdays 5-7pm',
    'customer_profile' => 'Young professionals',
    'timeline' => '1 week'
]);

// Calculate and save ROI
$roi = $lead->calculateROI(1);
$meeting->saveROICalculation($meetingId, $roi);

// Upload spot photo
$meeting->uploadSpotPhoto($meetingId, $_FILES['photo']);

// Mark pilot sent
$meeting->markPilotSent($meetingId);

// Update lead stage
$lead->updateStage(1, 'pilot');

// Log meeting activity
$activity->logMeeting(1, 'Great meeting, pilot sent', 'positive');
```

### JavaScript API Usage

```javascript
// Create lead
const newLead = await EssentialCRM.api('leads.php', 'POST', {
    venue_name: 'Hotel Plaza',
    venue_type: 'hotel',
    city: 'Miami',
    foot_traffic_estimate: 8000,
    score: 9
});

// Get lead details
const lead = await EssentialCRM.api(`leads.php?id=${newLead.data.id}`);

// Calculate ROI
const roi = EssentialCRM.calculateROI(
    lead.data.foot_traffic_estimate,
    0.025,
    18
);

// Display
$('#roi-result').html(
    `Venue Share: ${EssentialCRM.formatCurrency(roi.venueMonthlyShare)}/month`
);

// Log activity
await EssentialCRM.api('activities.php', 'POST', {
    lead_id: lead.data.id,
    activity_type: 'email',
    subject: 'Follow up',
    content: 'Thanks for meeting...',
    create_followup: true
});

EssentialCRM.showAlert('Email logged and follow-up created!', 'success');
```

---

*Last Updated: October 2025*
*Version: 1.0*
