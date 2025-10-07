# Essential CRM - Complete Usage Guide

## Table of Contents

1. [Getting Started](#getting-started)
2. [Daily Workflow Guide](#daily-workflow-guide)
3. [Lead Management](#lead-management)
4. [Meeting Mode](#meeting-mode)
5. [Template System](#template-system)
6. [Document Management](#document-management)
7. [Analytics & Reporting](#analytics--reporting)
8. [Mobile Usage](#mobile-usage)
9. [Integration Examples](#integration-examples)
10. [Troubleshooting](#troubleshooting)

---

## Getting Started

### System Requirements

**Server Requirements:**
- PHP 8.0 or higher
- MySQL 8.0 or higher
- Apache/Nginx web server
- 512MB RAM minimum (2GB recommended)
- 10GB disk space minimum

**Client Requirements:**
- Modern web browser (Chrome, Firefox, Safari, Edge)
- JavaScript enabled
- Internet connection for email functionality
- Camera access for photo capture (mobile)

### Initial Setup

1. **Installation:**
```bash
# Clone or download Essential CRM
git clone https://github.com/essentia/essential-crm.git
cd essential-crm

# Set up database
mysql -u root -p < database/schema.sql
mysql -u root -p < database/sample_data.sql

# Configure environment
cp config/env.example.php config/env.php
# Edit config/env.php with your database and email settings
```

2. **Configuration:**
```php
// config/env.php
<?php
return [
    'DB_HOST' => 'localhost',
    'DB_NAME' => 'essential_crm',
    'DB_USER' => 'crm_user',
    'DB_PASS' => 'secure_password',
    
    'SMTP_HOST' => 'smtp.gmail.com',
    'SMTP_PORT' => 587,
    'SMTP_USER' => 'your-email@gmail.com',
    'SMTP_PASS' => 'app_password',
    
    'APP_URL' => 'https://your-domain.com',
    'UPLOAD_PATH' => '/var/www/uploads',
];
```

3. **First Login:**
- Navigate to your CRM URL
- Default login: admin@essentia.com / password123
- Change password immediately after first login

### Dashboard Overview

The dashboard provides a quick overview of your sales pipeline:

- **Lead Summary**: Total leads by stage
- **Today's Tasks**: Prioritized action items
- **Recent Activity**: Latest interactions
- **Performance Metrics**: Conversion rates and revenue projections

---

## Daily Workflow Guide

### Morning Routine (10 minutes)

#### 1. Check "Today's 25"

```javascript
// The system automatically prioritizes your daily contacts
// Access via Dashboard → Today's 25

// Priority algorithm considers:
// - Days since last contact
// - Lead stage and score
// - Scheduled follow-ups
// - Venue potential (foot traffic)
```

**Example Morning Dashboard:**
```
Today's 25 - Priority Contacts
┌─────────────────────────────────────────────────────────┐
│ 1. Downtown Fitness (SF) - 3 days since contact        │
│    Action: Follow-up call                               │
│    Score: 9/10 | Stage: Contacted                      │
│                                                         │
│ 2. Westfield Mall (SJ) - New lead                      │
│    Action: Send introduction email                      │
│    Score: 8/10 | Stage: New                           │
│                                                         │
│ 3. Hotel Nikko (SF) - Pilot pending                    │
│    Action: Check pilot status                           │
│    Score: 9/10 | Stage: Pilot                         │
└─────────────────────────────────────────────────────────┘
```

#### 2. Execute Daily Actions

**Send Introduction Emails (10 leads):**
```php
// Use template system for consistent messaging
$templateEngine = new TemplateEngine();

foreach ($newLeads as $lead) {
    $templateEngine->sendTemplatedEmail(1, $lead['id'], [
        'attachments' => [
            'documents/essentia_one_pager.pdf',
            'documents/sample_bottles_info.pdf'
        ]
    ]);
    
    // System automatically logs activity and creates follow-up task
}
```

**Make Follow-up Calls (5 leads):**
```php
// Access call script via templates
$callScript = $templateEngine->getTemplate('call_script', $leadId);

// After call, log outcome
$activityTracker = new ActivityTracker();
$activityTracker->logActivity($leadId, 'call', [
    'subject' => 'Follow-up call',
    'description' => 'Discussed pilot timeline, answered questions about revenue share',
    'outcome' => 'positive' // Creates 3-day follow-up task automatically
]);
```

**Send LinkedIn Messages (3 leads):**
```php
// Use LinkedIn template
$linkedinMessage = $templateEngine->generateContent('linkedin_intro', $leadId);
// Copy message to LinkedIn, then log activity
$activityTracker->logActivity($leadId, 'linkedin', [
    'subject' => 'LinkedIn connection request',
    'description' => 'Sent connection request with Essentia introduction',
    'outcome' => 'neutral' // Creates 7-day follow-up
]);
```

### Meeting Preparation

#### Pre-Meeting Checklist

```php
// Load meeting mode data
$meetingManager = new MeetingManager();
$meetingData = $meetingManager->getMeetingModeData($meetingId);

// Verify you have:
// ✓ Tablet/phone with CRM access
// ✓ Sample bottles (black masculine, pink feminine)  
// ✓ Business cards
// ✓ Measuring tape
// ✓ Flyers printed
// ✓ Backup internet connection
```

#### Meeting Materials Checklist

**Physical Items:**
- [ ] 2 sample bottles (10ml black "masculine", pink "feminine")
- [ ] Business cards
- [ ] Printed flyers
- [ ] Measuring tape
- [ ] Phone/tablet with camera
- [ ] Backup battery pack

**Digital Preparation:**
- [ ] Meeting mode loaded on device
- [ ] Offline access enabled (for poor signal areas)
- [ ] ROI calculator pre-loaded with foot traffic estimate
- [ ] Talk track reviewed

---

## Lead Management

### Adding New Leads

#### Quick Add (Essential Information)

```html
<!-- Minimum required fields for quick lead entry -->
<form id="quick-lead-form">
    <input type="text" name="venue_name" placeholder="Venue Name" required>
    <select name="venue_type" required>
        <option value="mall">Mall</option>
        <option value="gym">Gym</option>
        <option value="hotel">Hotel</option>
        <option value="restaurant">Restaurant</option>
        <option value="retail">Retail</option>
    </select>
    <input type="text" name="city" placeholder="City" required>
    <input type="number" name="foot_traffic_estimate" placeholder="Daily Foot Traffic">
    <button type="submit">Add Lead</button>
</form>
```

#### Complete Lead Profile

```php
// Full lead creation with all details
$leadData = [
    'venue_name' => 'Downtown Fitness Center',
    'venue_type' => 'gym',
    'city' => 'San Francisco',
    'state' => 'CA',
    'foot_traffic_estimate' => 12000,
    'decision_maker_name' => 'Sarah Johnson',
    'decision_maker_email' => 'sarah@downtownfitness.com',
    'decision_maker_phone' => '(415) 555-0123',
    'notes' => 'High-end gym, health-conscious clientele, interested in premium amenities'
];

$leadManager = new LeadManager();
$result = $leadManager->createLead($leadData);

if ($result['success']) {
    echo "Lead created with ID: " . $result['lead_id'];
    // System automatically creates initial follow-up task
}
```

### Lead Scoring System

The CRM uses a 1-10 scoring system based on multiple factors:

```php
class LeadScoring {
    public function calculateScore($leadData) {
        $score = 5; // Base score
        
        // Foot traffic bonus (up to +3 points)
        if ($leadData['foot_traffic_estimate'] >= 20000) $score += 3;
        elseif ($leadData['foot_traffic_estimate'] >= 10000) $score += 2;
        elseif ($leadData['foot_traffic_estimate'] >= 5000) $score += 1;
        
        // Venue type bonus
        $venueScores = [
            'mall' => 2,      // High foot traffic, diverse demographics
            'gym' => 2,       // Health-conscious, premium clientele
            'hotel' => 1,     // Travelers, convenience-focused
            'restaurant' => 1, // Social setting, experience-focused
            'retail' => 0     // Varies widely
        ];
        $score += $venueScores[$leadData['venue_type']] ?? 0;
        
        // Location bonus (major cities)
        $majorCities = ['San Francisco', 'Los Angeles', 'New York', 'Chicago', 'Miami'];
        if (in_array($leadData['city'], $majorCities)) $score += 1;
        
        // Decision maker contact bonus
        if (!empty($leadData['decision_maker_email'])) $score += 1;
        
        return min(10, max(1, $score)); // Clamp between 1-10
    }
}
```

### Lead Stage Management

```php
// Stage progression and automation
class StageManager {
    private $stageFlow = [
        'new' => 'contacted',
        'contacted' => 'meeting', 
        'meeting' => 'pilot',
        'pilot' => 'installed',
        // 'lost' can be from any stage
    ];
    
    public function advanceStage($leadId, $currentStage) {
        $nextStage = $this->stageFlow[$currentStage] ?? null;
        
        if ($nextStage) {
            $leadManager = new LeadManager();
            $leadManager->updateLead($leadId, ['stage' => $nextStage]);
            
            // Trigger stage-specific automation
            $this->triggerStageAutomation($leadId, $nextStage);
        }
    }
    
    private function triggerStageAutomation($leadId, $stage) {
        $taskManager = new TaskManager();
        
        switch ($stage) {
            case 'contacted':
                // Create follow-up task for 2 days
                $taskManager->createTask([
                    'lead_id' => $leadId,
                    'task_type' => 'follow_up',
                    'title' => 'Follow up on initial contact',
                    'due_date' => date('Y-m-d', strtotime('+2 days'))
                ]);
                break;
                
            case 'meeting':
                // Create meeting preparation task
                $taskManager->createTask([
                    'lead_id' => $leadId,
                    'task_type' => 'meeting',
                    'title' => 'Prepare for onsite meeting',
                    'due_date' => date('Y-m-d', strtotime('+1 day'))
                ]);
                break;
                
            case 'pilot':
                // Create pilot check task for 1 week
                $taskManager->createTask([
                    'lead_id' => $leadId,
                    'task_type' => 'pilot_check',
                    'title' => 'Check pilot agreement status',
                    'due_date' => date('Y-m-d', strtotime('+7 days'))
                ]);
                break;
        }
    }
}
```

---

## Meeting Mode

### Onsite Meeting Workflow

#### 1. Arrival and Setup

```javascript
// Initialize meeting mode on arrival
const meetingMode = new MeetingModeComponent('meeting-mode', {
    meetingId: 123
});

// Meeting mode provides:
// - Step-by-step talk track
// - Interactive checklist
// - Live ROI calculator
// - Photo capture
// - Note taking
```

#### 2. Talk Track Execution

The system guides you through a 9-step presentation:

**Step 1: Introduction & Rapport (2 minutes)**
```
"Hi [Name], thanks for taking the time to meet with me today. 
I'm excited to show you how Essentia can create a new revenue 
stream for [Venue] without any work on your part."

Tips: 
- Use their name frequently
- Reference previous conversations
- Show genuine interest in their venue
```

**Step 2: What is Essentia? (3 minutes)**
```
"Essentia is a premium fragrance vending experience. Think of it 
as a high-end perfume counter, but automated and contactless. 
Guests can sample and purchase 10ml travel-size fragrances from 
top brands."

Demo: Show tablet interface
- Browse by gender or scent family
- Sample before purchase
- Contactless checkout
```

**Step 7: ROI Calculation (3 minutes)**
```javascript
// Live calculation during presentation
const footTraffic = 15000; // From lead data or confirmed onsite
const roi = meetingMode.calculateROI(footTraffic);

// Display results:
// "Based on 15,000 daily visitors, with a conservative 2% conversion rate:
// - Daily revenue: $750
// - Monthly revenue: $22,500  
// - Your 30% share: $6,750 per month"
```

#### 3. Site Assessment

```javascript
// Guided checklist ensures nothing is missed
const checklist = [
    'Measure outlet distance (max 6 feet)',
    'Check walkway width (min 6 feet)', 
    'Take spot photo',
    'Confirm foot traffic numbers',
    'Get decision maker contact info',
    'Leave sample bottles',
    'Leave business card and flyer',
    'Schedule follow-up'
];

// Each item can be checked off as completed
// Measurements are recorded for installation planning
```

#### 4. Photo Documentation

```javascript
// Capture spot photo for records and pilot agreement
meetingMode.on('photoCapture', async (file) => {
    const uploadResult = await meetingMode.uploadSpotPhoto(file);
    
    // Photo is automatically:
    // - Saved to meeting record
    // - Added to documents
    // - Included in pilot pack
    // - Used for installation planning
});
```

#### 5. Closing and Follow-up

```javascript
// One-click pilot pack generation and sending
meetingMode.sendPilotPack().then(() => {
    // Pilot pack includes:
    // - 30-day pilot agreement (pre-filled)
    // - Certificate of Insurance
    // - W-9 tax form
    // - Essentia one-pager
    // - Spot photo
    
    // Email sent immediately
    // Follow-up task created for 48 hours
    // Lead stage updated to 'pilot'
});
```

### Meeting Mode Features

#### Offline Capability

```javascript
// Meeting mode works offline for poor signal areas
class OfflineMeetingMode {
    constructor() {
        this.offlineData = this.loadOfflineData();
        this.pendingSync = [];
    }
    
    saveOffline(data) {
        // Store locally until connection restored
        localStorage.setItem('meeting_data', JSON.stringify(data));
        this.pendingSync.push(data);
    }
    
    syncWhenOnline() {
        if (navigator.onLine && this.pendingSync.length > 0) {
            this.pendingSync.forEach(data => {
                this.syncToServer(data);
            });
            this.pendingSync = [];
        }
    }
}
```

#### Voice Notes (Future Enhancement)

```javascript
// Voice recording for hands-free note taking
class VoiceNotes {
    startRecording() {
        navigator.mediaDevices.getUserMedia({ audio: true })
            .then(stream => {
                this.mediaRecorder = new MediaRecorder(stream);
                this.mediaRecorder.start();
            });
    }
    
    stopRecording() {
        this.mediaRecorder.stop();
        // Convert to text using speech-to-text API
        // Append to meeting notes
    }
}
```

---

## Template System

### Email Templates

#### Template Structure

```php
// Template with variable substitution
class EmailTemplate {
    public $id = 1;
    public $name = 'Initial Introduction';
    public $subject = 'New Revenue Opportunity for {{venue_name}}';
    public $content = '
        Hi {{decision_maker_name}},

        I hope this email finds you well. My name is [Your Name] and I represent 
        Essentia, a premium fragrance experience that creates new revenue streams 
        for venues like {{venue_name}}.

        Based on your location in {{city}} and estimated foot traffic of 
        {{foot_traffic_estimate}} daily visitors, I believe Essentia could 
        generate approximately ${{monthly_revenue_estimate}} in monthly revenue 
        for {{venue_name}}.

        The best part? There are no upfront costs, no inventory to manage, and 
        no customer service headaches. We handle everything while you collect 
        30% of every sale.

        I\'d love to show you how this works with a quick 15-minute meeting. 
        Are you available this week for a brief conversation?

        Best regards,
        [Your Name]
        
        P.S. I\'ve attached our one-page overview and some information about 
        our sample bottles that I\'d love to leave with you.
    ';
    
    public $variables = [
        'venue_name' => 'Venue name from lead data',
        'decision_maker_name' => 'Decision maker name or "there"',
        'city' => 'Venue city',
        'foot_traffic_estimate' => 'Daily foot traffic number',
        'monthly_revenue_estimate' => 'Calculated monthly revenue projection'
    ];
}
```

#### Using Templates

```php
// Generate personalized email
$templateEngine = new TemplateEngine();
$leadId = 123;

$emailContent = $templateEngine->generateContent(1, $leadId, [
    'monthly_revenue_estimate' => '6750' // Custom override
]);

// Send email with attachments
$sent = $templateEngine->sendTemplatedEmail(1, $leadId, [
    'documents/essentia_one_pager.pdf',
    'documents/sample_bottles_info.pdf'
]);

if ($sent) {
    // Automatically logged as activity
    // Follow-up task created based on template settings
}
```

#### Call Scripts

```php
// Call script template with branching logic
class CallScript {
    public function getScript($leadData) {
        return [
            'opening' => "Hi {$leadData['decision_maker_name']}, this is [Your Name] 
                         from Essentia. I sent you an email about a revenue opportunity 
                         for {$leadData['venue_name']}. Do you have a quick minute?",
            
            'if_yes' => [
                'pitch' => "Great! Essentia is a premium fragrance vending experience 
                           that could generate about $6,000-8,000 monthly for your venue 
                           with zero upfront costs...",
                'close' => "I'd love to show you exactly how this works. Could we meet 
                           onsite for 15 minutes this week?"
            ],
            
            'if_busy' => [
                'response' => "I understand you're busy. This will just take 30 seconds. 
                              Essentia creates new revenue for venues like yours - about 
                              $6,000 monthly with no work on your part.",
                'close' => "When would be a better time to call you back?"
            ],
            
            'objections' => [
                'not_interested' => "I totally understand. Most venue owners say that 
                                    initially. But when they see we handle everything 
                                    and they just collect 30% of sales, they change 
                                    their mind. What if I could show you in just 10 minutes?",
                
                'no_space' => "That's actually perfect - we only need 2.25 feet of space 
                              and a standard outlet. I bet we could find the perfect spot 
                              in 5 minutes. When could I swing by?"
            ]
        ];
    }
}
```

### LinkedIn Templates

```php
// LinkedIn connection request template
$linkedinTemplate = [
    'connection_request' => "Hi {{decision_maker_name}}, I help venues like {{venue_name}} 
                            create new revenue streams with premium fragrance experiences. 
                            Would love to connect and share how we're generating $5K-10K 
                            monthly for similar {{venue_type}}s in {{city}}.",
    
    'follow_up_message' => "Thanks for connecting! I mentioned Essentia creates revenue 
                           for venues. Based on {{venue_name}}'s location and foot traffic, 
                           I estimate we could generate ${{monthly_estimate}} monthly with 
                           zero upfront costs. Worth a 10-minute conversation?"
];
```

---

## Document Management

### Document Types and Usage

#### Core Documents

```php
class DocumentTypes {
    const ONE_PAGER = 'one_pager';           // Essentia overview flyer
    const COI = 'coi';                       // Certificate of Insurance  
    const W9 = 'w9';                         // Tax form
    const PILOT_AGREEMENT = 'pilot_agreement'; // 30-day pilot contract
    const SPOT_PHOTO = 'photo';              // Installation location photo
    const FLYER = 'flyer';                   // Custom venue flyer
}
```

#### Flyer Generation

```php
// Generate custom flyer with venue-specific callouts
$documentManager = new DocumentManager();
$flyerPath = $documentManager->generateFlyer($leadId, [
    'venue_name' => 'Downtown Fitness Center',
    'callouts' => [
        'top_screen' => 'Your gym ads show here',
        'menu' => 'Sort by gender or scent family (fresh/woody/floral)',
        'payment' => 'Quick, contactless checkout',
        'dispense' => 'Sealed 10 mL atomizers',
        'support' => 'Refunds go to Essentia (not your staff)'
    ],
    'venue_branding' => true // Include venue colors/logo if available
]);
```

#### Pilot Pack Assembly

```php
// Automatically assemble all required documents
class PilotPackGenerator {
    public function generatePilotPack($meetingId) {
        $meeting = $this->getMeetingData($meetingId);
        
        $documents = [
            $this->generatePilotAgreement($meeting),
            $this->getCOI(),
            $this->getW9(),
            $this->getOnePager(),
            $meeting['spot_photo_path'] ?? null
        ];
        
        return array_filter($documents); // Remove nulls
    }
    
    private function generatePilotAgreement($meeting) {
        $template = $this->loadTemplate('pilot_agreement');
        
        $variables = [
            'venue_name' => $meeting['venue_name'],
            'decision_maker_name' => $meeting['decision_maker_name'],
            'venue_address' => $meeting['location'],
            'installation_date' => date('Y-m-d', strtotime('+7 days')),
            'pilot_end_date' => date('Y-m-d', strtotime('+37 days')),
            'monthly_revenue_estimate' => number_format($meeting['roi_calculation'], 2),
            'venue_share_estimate' => number_format($meeting['roi_calculation'] * 0.30, 2),
            'spot_photo' => $meeting['spot_photo_path'],
            'outlet_distance' => $meeting['outlet_distance_feet'],
            'walkway_width' => $meeting['walkway_width_feet']
        ];
        
        return $this->fillTemplate($template, $variables);
    }
}
```

### File Organization

```
uploads/
├── documents/
│   ├── templates/
│   │   ├── pilot_agreement_template.pdf
│   │   ├── flyer_template.psd
│   │   └── email_signature.html
│   ├── static/
│   │   ├── essentia_one_pager.pdf
│   │   ├── certificate_of_insurance.pdf
│   │   ├── w9_form.pdf
│   │   └── sample_bottles_info.pdf
│   └── generated/
│       ├── pilot_agreements/
│       ├── custom_flyers/
│       └── pilot_packs/
├── photos/
│   ├── spot_photos/
│   ├── installation_photos/
│   └── venue_exteriors/
└── exports/
    ├── leads_export_2024-01-15.csv
    ├── activities_export_2024-01-15.csv
    └── monthly_report_2024-01.pdf
```

---

## Analytics & Reporting

### Dashboard Metrics

#### Key Performance Indicators

```php
class AnalyticsDashboard {
    public function getDashboardMetrics() {
        return [
            'pipeline_summary' => $this->getPipelineSummary(),
            'conversion_rates' => $this->getConversionRates(),
            'revenue_projections' => $this->getRevenueProjections(),
            'activity_summary' => $this->getActivitySummary(),
            'venue_type_performance' => $this->getVenueTypePerformance()
        ];
    }
    
    private function getPipelineSummary() {
        $sql = "SELECT stage, COUNT(*) as count, AVG(score) as avg_score
                FROM leads 
                WHERE stage != 'lost'
                GROUP BY stage";
        
        return $this->db->execute($sql)->fetchAll();
    }
    
    private function getConversionRates() {
        // Calculate conversion rates between stages
        $stages = ['new', 'contacted', 'meeting', 'pilot', 'installed'];
        $conversions = [];
        
        for ($i = 0; $i < count($stages) - 1; $i++) {
            $currentStage = $stages[$i];
            $nextStage = $stages[$i + 1];
            
            $currentCount = $this->getStageCount($currentStage);
            $nextCount = $this->getStageCount($nextStage);
            
            $conversions["{$currentStage}_to_{$nextStage}"] = 
                $currentCount > 0 ? ($nextCount / $currentCount) : 0;
        }
        
        return $conversions;
    }
    
    private function getRevenueProjections() {
        $sql = "SELECT 
                    SUM(CASE WHEN stage = 'pilot' THEN roi_calculation * 0.30 ELSE 0 END) as pilot_revenue,
                    SUM(CASE WHEN stage = 'installed' THEN roi_calculation * 0.30 ELSE 0 END) as active_revenue,
                    COUNT(CASE WHEN stage = 'pilot' THEN 1 END) as pilot_count,
                    COUNT(CASE WHEN stage = 'installed' THEN 1 END) as installed_count
                FROM leads l
                LEFT JOIN meetings m ON l.id = m.lead_id";
        
        return $this->db->execute($sql)->fetch();
    }
}
```

#### Performance Tracking

```php
// Track individual and team performance
class PerformanceMetrics {
    public function getMonthlyPerformance($month, $year) {
        return [
            'leads_added' => $this->getLeadsAdded($month, $year),
            'meetings_scheduled' => $this->getMeetingsScheduled($month, $year),
            'pilots_signed' => $this->getPilotsSigned($month, $year),
            'installations_completed' => $this->getInstallationsCompleted($month, $year),
            'revenue_generated' => $this->getRevenueGenerated($month, $year),
            'activity_breakdown' => $this->getActivityBreakdown($month, $year)
        ];
    }
    
    public function getActivityBreakdown($month, $year) {
        $sql = "SELECT 
                    activity_type,
                    COUNT(*) as count,
                    COUNT(CASE WHEN outcome = 'positive' THEN 1 END) as positive_outcomes
                FROM activities 
                WHERE MONTH(activity_date) = ? AND YEAR(activity_date) = ?
                GROUP BY activity_type";
        
        return $this->db->execute($sql, [$month, $year])->fetchAll();
    }
}
```

### Reporting Features

#### Automated Reports

```php
// Generate weekly/monthly reports automatically
class ReportGenerator {
    public function generateWeeklyReport() {
        $data = [
            'period' => 'Week of ' . date('M j, Y', strtotime('monday this week')),
            'leads_added' => $this->getWeeklyLeadsAdded(),
            'meetings_held' => $this->getWeeklyMeetings(),
            'pilots_sent' => $this->getWeeklyPilotsSent(),
            'top_performers' => $this->getTopPerformingLeads(),
            'upcoming_tasks' => $this->getUpcomingTasks()
        ];
        
        $report = $this->generateReportHTML($data);
        $this->emailReport($report, 'weekly');
        
        return $report;
    }
    
    private function getTopPerformingLeads() {
        $sql = "SELECT venue_name, city, stage, score, 
                       foot_traffic_estimate * 30 * 0.02 * 25 * 0.30 as revenue_potential
                FROM leads 
                WHERE stage IN ('meeting', 'pilot', 'installed')
                ORDER BY revenue_potential DESC 
                LIMIT 10";
        
        return $this->db->execute($sql)->fetchAll();
    }
}
```

#### Export Functionality

```php
// Export data in various formats
class DataExporter {
    public function exportLeads($filters = [], $format = 'csv') {
        $leadManager = new LeadManager();
        $leads = $leadManager->getLeads($filters, 10000, 0); // Get all matching leads
        
        switch ($format) {
            case 'csv':
                return $this->exportToCSV($leads['data']);
            case 'excel':
                return $this->exportToExcel($leads['data']);
            case 'pdf':
                return $this->exportToPDF($leads['data']);
        }
    }
    
    private function exportToCSV($leads) {
        $filename = 'leads_export_' . date('Y-m-d') . '.csv';
        $filepath = 'exports/' . $filename;
        
        $file = fopen($filepath, 'w');
        
        // Headers
        fputcsv($file, [
            'Venue Name', 'Type', 'City', 'State', 'Foot Traffic',
            'Decision Maker', 'Email', 'Phone', 'Stage', 'Score',
            'Revenue Potential', 'Created', 'Last Updated'
        ]);
        
        // Data rows
        foreach ($leads as $lead) {
            fputcsv($file, [
                $lead['venue_name'],
                $lead['venue_type'],
                $lead['city'],
                $lead['state'],
                $lead['foot_traffic_estimate'],
                $lead['decision_maker_name'],
                $lead['decision_maker_email'],
                $lead['decision_maker_phone'],
                $lead['stage'],
                $lead['score'],
                $this->calculateRevenuePotential($lead),
                $lead['created_at'],
                $lead['updated_at']
            ]);
        }
        
        fclose($file);
        return $filepath;
    }
}
```

---

## Mobile Usage

### Mobile-Optimized Interface

The CRM is designed mobile-first for onsite usage:

#### Responsive Design Features

```css
/* Mobile-first responsive design */
@media (max-width: 768px) {
    .lead-card {
        padding: 1rem;
        margin-bottom: 1rem;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .meeting-mode {
        font-size: 18px; /* Larger text for readability */
        line-height: 1.6;
    }
    
    .roi-calculator input {
        font-size: 24px; /* Large inputs for easy typing */
        padding: 1rem;
    }
    
    .checklist-item {
        min-height: 60px; /* Easy touch targets */
        padding: 1rem;
    }
}
```

#### Touch-Friendly Controls

```javascript
// Optimize for touch interactions
class MobileOptimizations {
    constructor() {
        this.addTouchGestures();
        this.optimizeInputs();
        this.enableOfflineMode();
    }
    
    addTouchGestures() {
        // Swipe between talk track steps
        let startX, startY;
        
        document.addEventListener('touchstart', (e) => {
            startX = e.touches[0].clientX;
            startY = e.touches[0].clientY;
        });
        
        document.addEventListener('touchend', (e) => {
            if (!startX || !startY) return;
            
            let endX = e.changedTouches[0].clientX;
            let endY = e.changedTouches[0].clientY;
            
            let diffX = startX - endX;
            let diffY = startY - endY;
            
            // Horizontal swipe
            if (Math.abs(diffX) > Math.abs(diffY) && Math.abs(diffX) > 50) {
                if (diffX > 0) {
                    this.nextStep(); // Swipe left = next
                } else {
                    this.previousStep(); // Swipe right = previous
                }
            }
        });
    }
    
    optimizeInputs() {
        // Auto-focus and keyboard optimization
        document.querySelectorAll('input[type="number"]').forEach(input => {
            input.setAttribute('inputmode', 'numeric');
            input.setAttribute('pattern', '[0-9]*');
        });
        
        document.querySelectorAll('input[type="tel"]').forEach(input => {
            input.setAttribute('inputmode', 'tel');
        });
        
        document.querySelectorAll('input[type="email"]').forEach(input => {
            input.setAttribute('inputmode', 'email');
        });
    }
}
```

#### Offline Functionality

```javascript
// Service worker for offline capability
class OfflineManager {
    constructor() {
        this.registerServiceWorker();
        this.setupOfflineStorage();
    }
    
    registerServiceWorker() {
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js')
                .then(registration => {
                    console.log('SW registered:', registration);
                })
                .catch(error => {
                    console.log('SW registration failed:', error);
                });
        }
    }
    
    setupOfflineStorage() {
        // Cache essential data for offline use
        const essentialData = {
            talkTrack: this.getTalkTrack(),
            templates: this.getTemplates(),
            checklist: this.getChecklist(),
            leadData: this.getCurrentLeadData()
        };
        
        localStorage.setItem('offlineData', JSON.stringify(essentialData));
    }
    
    syncWhenOnline() {
        window.addEventListener('online', () => {
            const pendingData = JSON.parse(localStorage.getItem('pendingSync') || '[]');
            
            pendingData.forEach(async (item) => {
                try {
                    await this.syncToServer(item);
                    this.removePendingItem(item.id);
                } catch (error) {
                    console.error('Sync failed:', error);
                }
            });
        });
    }
}
```

### Camera Integration

```javascript
// Camera functionality for spot photos
class CameraManager {
    constructor() {
        this.setupCamera();
    }
    
    async capturePhoto() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { 
                    facingMode: 'environment', // Use back camera
                    width: { ideal: 1920 },
                    height: { ideal: 1080 }
                }
            });
            
            const video = document.createElement('video');
            video.srcObject = stream;
            video.play();
            
            // Show camera preview
            this.showCameraPreview(video, stream);
            
        } catch (error) {
            console.error('Camera access denied:', error);
            this.fallbackToFileInput();
        }
    }
    
    showCameraPreview(video, stream) {
        const preview = document.getElementById('camera-preview');
        preview.appendChild(video);
        
        const captureBtn = document.createElement('button');
        captureBtn.textContent = 'Capture Photo';
        captureBtn.onclick = () => this.takeSnapshot(video, stream);
        
        preview.appendChild(captureBtn);
    }
    
    takeSnapshot(video, stream) {
        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0);
        
        // Convert to blob and upload
        canvas.toBlob(blob => {
            this.uploadPhoto(blob);
            stream.getTracks().forEach(track => track.stop());
        }, 'image/jpeg', 0.8);
    }
    
    async uploadPhoto(blob) {
        const formData = new FormData();
        formData.append('photo', blob, 'spot_photo.jpg');
        
        try {
            const response = await fetch(`/api/meetings/${this.meetingId}/upload-photo`, {
                method: 'POST',
                body: formData
            });
            
            if (response.ok) {
                const result = await response.json();
                this.onPhotoUploaded(result);
            }
        } catch (error) {
            console.error('Photo upload failed:', error);
        }
    }
}
```

---

## Integration Examples

### Email Integration

#### Gmail API Integration

```php
// Send emails through Gmail API
class GmailIntegration {
    private $client;
    
    public function __construct($credentials) {
        $this->client = new Google_Client();
        $this->client->setAuthConfig($credentials);
        $this->client->addScope(Google_Service_Gmail::GMAIL_SEND);
    }
    
    public function sendEmail($to, $subject, $body, $attachments = []) {
        $service = new Google_Service_Gmail($this->client);
        
        $message = $this->createMessage($to, $subject, $body, $attachments);
        
        try {
            $result = $service->users_messages->send('me', $message);
            return $result->getId();
        } catch (Exception $e) {
            error_log('Gmail send failed: ' . $e->getMessage());
            return false;
        }
    }
    
    private function createMessage($to, $subject, $body, $attachments) {
        $boundary = uniqid(rand(), true);
        
        $rawMessage = "To: {$to}\r\n";
        $rawMessage .= "Subject: {$subject}\r\n";
        $rawMessage .= "MIME-Version: 1.0\r\n";
        $rawMessage .= "Content-Type: multipart/mixed; boundary=\"{$boundary}\"\r\n\r\n";
        
        // Email body
        $rawMessage .= "--{$boundary}\r\n";
        $rawMessage .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
        $rawMessage .= $body . "\r\n";
        
        // Attachments
        foreach ($attachments as $attachment) {
            $rawMessage .= $this->addAttachment($attachment, $boundary);
        }
        
        $rawMessage .= "--{$boundary}--";
        
        $message = new Google_Service_Gmail_Message();
        $message->setRaw(base64url_encode($rawMessage));
        
        return $message;
    }
}
```

#### Outlook Integration

```php
// Microsoft Graph API integration
class OutlookIntegration {
    private $accessToken;
    
    public function sendEmail($to, $subject, $body, $attachments = []) {
        $endpoint = 'https://graph.microsoft.com/v1.0/me/sendMail';
        
        $emailData = [
            'message' => [
                'subject' => $subject,
                'body' => [
                    'contentType' => 'HTML',
                    'content' => $body
                ],
                'toRecipients' => [
                    ['emailAddress' => ['address' => $to]]
                ],
                'attachments' => $this->prepareAttachments($attachments)
            ]
        ];
        
        $response = $this->makeGraphRequest($endpoint, 'POST', $emailData);
        return $response !== false;
    }
}
```

### Calendar Integration

```php
// Schedule meetings in calendar systems
class CalendarIntegration {
    public function scheduleGoogleMeeting($meetingData) {
        $service = new Google_Service_Calendar($this->client);
        
        $event = new Google_Service_Calendar_Event([
            'summary' => "Essentia Meeting - {$meetingData['venue_name']}",
            'description' => "Onsite meeting to discuss Essentia placement at {$meetingData['venue_name']}",
            'start' => [
                'dateTime' => $meetingData['start_time'],
                'timeZone' => 'America/Los_Angeles'
            ],
            'end' => [
                'dateTime' => $meetingData['end_time'], 
                'timeZone' => 'America/Los_Angeles'
            ],
            'location' => $meetingData['venue_address'],
            'attendees' => [
                ['email' => $meetingData['decision_maker_email']]
            ],
            'reminders' => [
                'useDefault' => false,
                'overrides' => [
                    ['method' => 'email', 'minutes' => 24 * 60], // 1 day
                    ['method' => 'popup', 'minutes' => 30]       // 30 minutes
                ]
            ]
        ]);
        
        $calendarId = 'primary';
        $event = $service->events->insert($calendarId, $event);
        
        return $event->getId();
    }
}
```

### CRM Integrations

```php
// Sync with other CRM systems
class CRMSync {
    public function syncToSalesforce($leadData) {
        $sf = new SforceEnterpriseClient();
        $sf->createConnection($this->salesforceWsdl);
        $sf->login($this->sfUsername, $this->sfPassword . $this->sfToken);
        
        $lead = new stdClass();
        $lead->FirstName = $leadData['decision_maker_name'];
        $lead->LastName = ''; // Parse from full name if needed
        $lead->Company = $leadData['venue_name'];
        $lead->Email = $leadData['decision_maker_email'];
        $lead->Phone = $leadData['decision_maker_phone'];
        $lead->City = $leadData['city'];
        $lead->State = $leadData['state'];
        $lead->Industry = ucfirst($leadData['venue_type']);
        $lead->LeadSource = 'Essential CRM';
        
        $response = $sf->create([$lead], 'Lead');
        return $response[0]->success;
    }
    
    public function syncToHubSpot($leadData) {
        $endpoint = 'https://api.hubapi.com/contacts/v1/contact';
        
        $contactData = [
            'properties' => [
                ['property' => 'firstname', 'value' => $leadData['decision_maker_name']],
                ['property' => 'company', 'value' => $leadData['venue_name']],
                ['property' => 'email', 'value' => $leadData['decision_maker_email']],
                ['property' => 'phone', 'value' => $leadData['decision_maker_phone']],
                ['property' => 'city', 'value' => $leadData['city']],
                ['property' => 'state', 'value' => $leadData['state']],
                ['property' => 'industry', 'value' => $leadData['venue_type']],
                ['property' => 'lifecyclestage', 'value' => 'lead']
            ]
        ];
        
        return $this->makeHubSpotRequest($endpoint, 'POST', $contactData);
    }
}
```

---

## Troubleshooting

### Common Issues and Solutions

#### Database Connection Issues

```php
// Database troubleshooting
class DatabaseTroubleshooter {
    public function diagnoseConnection() {
        $issues = [];
        
        // Test basic connectivity
        try {
            $pdo = new PDO(
                "mysql:host={$this->host};dbname={$this->database}",
                $this->username,
                $this->password
            );
            $issues[] = "✓ Database connection successful";
        } catch (PDOException $e) {
            $issues[] = "✗ Database connection failed: " . $e->getMessage();
            
            // Common fixes
            $issues[] = "Possible solutions:";
            $issues[] = "- Check database credentials in config/env.php";
            $issues[] = "- Verify MySQL service is running";
            $issues[] = "- Check firewall settings";
            $issues[] = "- Verify database exists and user has permissions";
        }
        
        return $issues;
    }
    
    public function checkTableStructure() {
        $requiredTables = ['leads', 'activities', 'meetings', 'documents', 'tasks', 'templates'];
        $issues = [];
        
        foreach ($requiredTables as $table) {
            $sql = "SHOW TABLES LIKE '{$table}'";
            $result = $this->db->execute($sql)->fetch();
            
            if ($result) {
                $issues[] = "✓ Table '{$table}' exists";
            } else {
                $issues[] = "✗ Table '{$table}' missing - run database/schema.sql";
            }
        }
        
        return $issues;
    }
}
```

#### Email Delivery Issues

```php
// Email troubleshooting
class EmailTroubleshooter {
    public function testEmailConfiguration() {
        $issues = [];
        
        // Test SMTP connection
        try {
            $smtp = new PHPMailer\PHPMailer\SMTP();
            $smtp->connect($this->smtpHost, $this->smtpPort);
            $smtp->hello('localhost');
            
            if ($this->smtpUsername) {
                $smtp->authenticate($this->smtpUsername, $this->smtpPassword);
            }
            
            $issues[] = "✓ SMTP connection successful";
            $smtp->quit();
            
        } catch (Exception $e) {
            $issues[] = "✗ SMTP connection failed: " . $e->getMessage();
            $issues[] = "Possible solutions:";
            $issues[] = "- Check SMTP credentials in config/env.php";
            $issues[] = "- Verify SMTP server and port";
            $issues[] = "- Check if 2FA is enabled (use app password)";
            $issues[] = "- Verify firewall allows SMTP traffic";
        }
        
        return $issues;
    }
    
    public function sendTestEmail($to) {
        try {
            $templateEngine = new TemplateEngine();
            $sent = $templateEngine->sendEmail([
                'to' => $to,
                'subject' => 'Essential CRM Test Email',
                'body' => 'This is a test email from Essential CRM. If you receive this, email configuration is working correctly.'
            ]);
            
            return $sent ? "✓ Test email sent successfully" : "✗ Test email failed to send";
            
        } catch (Exception $e) {
            return "✗ Test email error: " . $e->getMessage();
        }
    }
}
```

#### File Upload Issues

```php
// File upload troubleshooting
class FileUploadTroubleshooter {
    public function checkUploadConfiguration() {
        $issues = [];
        
        // Check PHP settings
        $maxFileSize = ini_get('upload_max_filesize');
        $maxPostSize = ini_get('post_max_size');
        $memoryLimit = ini_get('memory_limit');
        
        $issues[] = "PHP Upload Settings:";
        $issues[] = "- Max file size: {$maxFileSize}";
        $issues[] = "- Max post size: {$maxPostSize}";
        $issues[] = "- Memory limit: {$memoryLimit}";
        
        // Check directory permissions
        $uploadDir = __DIR__ . '/../uploads/';
        if (is_dir($uploadDir)) {
            if (is_writable($uploadDir)) {
                $issues[] = "✓ Upload directory is writable";
            } else {
                $issues[] = "✗ Upload directory not writable - check permissions";
                $issues[] = "Run: chmod 755 {$uploadDir}";
            }
        } else {
            $issues[] = "✗ Upload directory doesn't exist";
            $issues[] = "Run: mkdir -p {$uploadDir} && chmod 755 {$uploadDir}";
        }
        
        return $issues;
    }
}
```

#### Performance Issues

```php
// Performance monitoring and optimization
class PerformanceMonitor {
    public function analyzeSlowQueries() {
        // Enable MySQL slow query log
        $sql = "SET GLOBAL slow_query_log = 'ON'";
        $this->db->execute($sql);
        
        $sql = "SET GLOBAL long_query_time = 2"; // Log queries > 2 seconds
        $this->db->execute($sql);
        
        // Analyze common slow queries
        $slowQueries = [
            'leads_without_index' => "SELECT * FROM leads WHERE notes LIKE '%keyword%'",
            'activities_without_date_index' => "SELECT * FROM activities WHERE activity_date BETWEEN ? AND ?",
            'unoptimized_joins' => "SELECT l.*, COUNT(a.id) FROM leads l LEFT JOIN activities a ON l.id = a.lead_id GROUP BY l.id"
        ];
        
        $recommendations = [];
        foreach ($slowQueries as $type => $query) {
            $recommendations[] = "Consider adding indexes for: {$type}";
        }
        
        return $recommendations;
    }
    
    public function optimizeDatabase() {
        $optimizations = [
            // Add missing indexes
            "CREATE INDEX idx_leads_city_stage ON leads(city, stage)",
            "CREATE INDEX idx_activities_date_type ON activities(activity_date, activity_type)",
            "CREATE INDEX idx_meetings_date ON meetings(meeting_date)",
            
            // Optimize tables
            "OPTIMIZE TABLE leads",
            "OPTIMIZE TABLE activities", 
            "OPTIMIZE TABLE meetings"
        ];
        
        foreach ($optimizations as $sql) {
            try {
                $this->db->execute($sql);
            } catch (Exception $e) {
                error_log("Optimization failed: {$sql} - " . $e->getMessage());
            }
        }
    }
}
```

### Support and Maintenance

#### System Health Check

```php
// Automated system health monitoring
class HealthChecker {
    public function runHealthCheck() {
        $checks = [
            'database' => $this->checkDatabase(),
            'email' => $this->checkEmail(),
            'file_system' => $this->checkFileSystem(),
            'api_endpoints' => $this->checkAPIEndpoints(),
            'disk_space' => $this->checkDiskSpace(),
            'memory_usage' => $this->checkMemoryUsage()
        ];
        
        $overallHealth = array_reduce($checks, function($carry, $check) {
            return $carry && $check['status'] === 'healthy';
        }, true);
        
        return [
            'overall_status' => $overallHealth ? 'healthy' : 'issues_detected',
            'checks' => $checks,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
    private function checkDatabase() {
        try {
            $db = Database::getInstance();
            $result = $db->execute("SELECT 1")->fetch();
            
            return [
                'status' => 'healthy',
                'message' => 'Database connection successful',
                'response_time' => $this->measureResponseTime(function() use ($db) {
                    $db->execute("SELECT COUNT(*) FROM leads")->fetch();
                })
            ];
        } catch (Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Database connection failed: ' . $e->getMessage()
            ];
        }
    }
    
    private function checkAPIEndpoints() {
        $endpoints = [
            '/api/leads',
            '/api/activities', 
            '/api/meetings',
            '/api/analytics/dashboard'
        ];
        
        $results = [];
        foreach ($endpoints as $endpoint) {
            $startTime = microtime(true);
            $response = $this->makeInternalRequest($endpoint);
            $responseTime = (microtime(true) - $startTime) * 1000;
            
            $results[$endpoint] = [
                'status' => $response['status_code'] === 200 ? 'healthy' : 'error',
                'response_time' => round($responseTime, 2) . 'ms',
                'status_code' => $response['status_code']
            ];
        }
        
        return $results;
    }
}
```

This comprehensive usage guide provides detailed instructions for every aspect of the Essential CRM system, from initial setup through daily operations, troubleshooting, and maintenance. It includes practical examples, code snippets, and real-world workflows that make the system immediately usable for Essentia venue placement operations.