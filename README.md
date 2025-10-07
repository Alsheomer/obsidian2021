# Essential CRM

> The simple app that turns venue leads into live Essentia placements

Essential CRM is a lightweight, no-nonsense customer relationship management system built specifically for Essentia venue placements. Built with classic, battle-tested technology (PHP + MySQL on a LAMP stack), it's designed to be fast, reliable, and AI-friendly for rapid development and maintenance.

## 🚀 Quick Start

### System Requirements

- **Server**: PHP 8.0+, MySQL 8.0+, Apache/Nginx
- **Client**: Modern web browser with JavaScript enabled
- **Mobile**: Camera access for onsite photo capture

### Installation

```bash
# 1. Clone the repository
git clone https://github.com/essentia/essential-crm.git
cd essential-crm

# 2. Set up the database
mysql -u root -p < database/schema.sql
mysql -u root -p < database/sample_data.sql

# 3. Configure environment
cp config/env.example.php config/env.php
# Edit config/env.php with your settings

# 4. Set permissions
chmod 755 uploads/
chmod 755 exports/

# 5. Access your CRM
# Navigate to your domain/essential-crm
# Default login: admin@essentia.com / password123
```

### 5-Minute Setup

```php
// config/env.php - Minimal configuration
<?php
return [
    'DB_HOST' => 'localhost',
    'DB_NAME' => 'essential_crm',
    'DB_USER' => 'your_db_user',
    'DB_PASS' => 'your_db_password',
    
    'SMTP_HOST' => 'smtp.gmail.com',
    'SMTP_USER' => 'your-email@gmail.com',
    'SMTP_PASS' => 'your_app_password',
    
    'APP_URL' => 'https://your-domain.com'
];
```

## 📋 What Essential CRM Does

### Lead Tracker
- Manage 200+ venues in one place
- Track stages: New → Contacted → Meeting → Pilot → Installed → Lost
- Sort by foot traffic, fit, and decision-maker info
- Automatic scoring based on venue potential

### Meeting Mode
- Onsite presentation with guided talk track
- Interactive checklist with measurements
- Live ROI calculator
- Photo capture for proposed spots
- One-click pilot agreement generation

### Template System
- Pre-written emails, call scripts, LinkedIn messages
- Automatic variable substitution (names, venue details, ROI)
- Consistent messaging across all touchpoints
- Follow-up automation

### Document Management
- One-pager flyers, COI, W-9, pilot agreements
- Custom flyers with venue-specific callouts
- Automatic pilot pack assembly and sending
- Photo organization and attachment

### Follow-up Automation
- Every interaction creates next task automatically
- Daily "Do List" with prioritized actions
- "Today's 25" - smart contact prioritization
- No leads slip through the cracks

### Analytics Dashboard
- Meeting booking rates and pilot conversion
- Revenue projections and venue performance
- Venue type analysis and optimization insights
- Export capabilities for external reporting

## 🎯 Daily Workflow

### Morning Routine (10 minutes)

```php
// 1. Check Today's 25 - automatically prioritized contacts
$taskManager = new TaskManager();
$todaysLeads = $taskManager->getTodaysTwentyFive();

// 2. Send 10 introduction emails
foreach ($newLeads as $lead) {
    $templateEngine->sendTemplatedEmail('intro_template', $lead['id']);
}

// 3. Make 5 follow-up calls
foreach ($callLeads as $lead) {
    // Use call script, log outcome, auto-create next task
}

// 4. Send 3 LinkedIn messages
foreach ($linkedinLeads as $lead) {
    // Copy generated message, log activity
}
```

### Onsite Meeting

```javascript
// Initialize meeting mode
const meetingMode = new MeetingModeComponent('meeting-mode', {
    meetingId: 123
});

// Guided 9-step presentation
// Interactive checklist
// Live ROI calculation
// Photo capture
// One-click pilot pack sending
```

### Post-Meeting

```php
// Automatic follow-up creation
$meetingManager->completeMeeting($meetingId);
// - Pilot pack sent via email
// - Follow-up task created for 48 hours
// - Lead stage updated to 'pilot'
// - Activity logged with outcome
```

## 📚 Documentation

### Core Documentation
- **[API Documentation](Essential_CRM_API_Documentation.md)** - Complete REST API reference
- **[Function Reference](Essential_CRM_Function_Reference.md)** - All PHP classes and methods
- **[Component Guide](Essential_CRM_Component_Guide.md)** - Frontend JavaScript components
- **[Usage Guide](Essential_CRM_Usage_Guide.md)** - Complete user manual with examples

### Quick References
- [Database Schema](#database-schema)
- [API Endpoints](#api-endpoints)
- [Component Examples](#component-examples)
- [Troubleshooting](#troubleshooting)

## 🗄️ Database Schema

### Core Tables

```sql
-- Leads: All venue information
CREATE TABLE leads (
    id INT PRIMARY KEY AUTO_INCREMENT,
    venue_name VARCHAR(255) NOT NULL,
    venue_type ENUM('mall', 'gym', 'hotel', 'restaurant', 'retail', 'other'),
    city VARCHAR(100) NOT NULL,
    foot_traffic_estimate INT,
    decision_maker_name VARCHAR(255),
    decision_maker_email VARCHAR(255),
    stage ENUM('new', 'contacted', 'meeting', 'pilot', 'installed', 'lost') DEFAULT 'new',
    score TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Activities: All interactions
CREATE TABLE activities (
    id INT PRIMARY KEY AUTO_INCREMENT,
    lead_id INT NOT NULL,
    activity_type ENUM('email', 'call', 'meeting', 'linkedin', 'note'),
    subject VARCHAR(255),
    outcome ENUM('positive', 'neutral', 'negative', 'no_response'),
    activity_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lead_id) REFERENCES leads(id)
);

-- Meetings: Onsite meeting data
CREATE TABLE meetings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    lead_id INT NOT NULL,
    meeting_date TIMESTAMP,
    spot_photo_path VARCHAR(500),
    roi_calculation DECIMAL(10,2),
    pilot_sent BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (lead_id) REFERENCES leads(id)
);
```

## 🔌 API Endpoints

### Lead Management
```http
GET    /api/leads                 # List leads with filtering
POST   /api/leads                 # Create new lead
GET    /api/leads/{id}             # Get lead details
PUT    /api/leads/{id}             # Update lead
DELETE /api/leads/{id}             # Delete lead
```

### Activities
```http
POST   /api/activities            # Log new activity
GET    /api/activities?lead_id=123 # Get lead activities
```

### Meetings
```http
POST   /api/meetings              # Schedule meeting
GET    /api/meetings/{id}/mode-data # Get meeting mode data
POST   /api/meetings/{id}/upload-photo # Upload spot photo
POST   /api/meetings/{id}/send-pilot-pack # Send pilot pack
```

### Analytics
```http
GET    /api/analytics/dashboard   # Dashboard metrics
GET    /api/analytics/export      # Export data (CSV/Excel)
```

## 🧩 Component Examples

### Lead List Component

```javascript
// Initialize filterable, sortable lead list
const leadList = new LeadListComponent('lead-list', {
    pageSize: 25,
    sortBy: 'updated_at'
});

// Listen for events
leadList.on('leadSelected', (data) => {
    window.location.href = `/leads/${data.leadId}`;
});
```

### Meeting Mode Component

```javascript
// Onsite meeting interface
const meetingMode = new MeetingModeComponent('meeting-mode', {
    meetingId: 456
});

// Automatic pilot pack sending
meetingMode.on('pilotPackSent', (data) => {
    console.log('Pilot pack sent successfully');
});
```

### ROI Calculator

```javascript
// Live ROI calculation
const calculator = new ROICalculator('roi-calc');
calculator.calculate(15000); // 15k daily foot traffic

// Results:
// Daily Revenue: $750
// Monthly Revenue: $22,500
// Venue Share (30%): $6,750
```

## 🎨 Why "Old School" Tech?

### AI-Friendly Architecture
- **PHP + MySQL**: AI tools are extremely fluent in these languages
- **Server-rendered HTML**: Simple, reliable, easy to debug
- **jQuery**: Lightweight, well-understood, stable
- **No build pipeline**: Direct file editing, immediate deployment

### Operational Benefits
- **Cheap hosting**: Runs on any basic LAMP stack
- **Easy backups**: Database dump + file zip
- **Simple deployment**: FTP upload or git pull
- **Reliable**: Fewer moving parts, less complexity
- **Fast development**: AI can scaffold features quickly

### Real-World Advantages
```bash
# Deployment is simple
git pull origin main
# That's it - no build steps, no compilation

# Backups are straightforward  
mysqldump essential_crm > backup.sql
tar -czf files_backup.tar.gz uploads/ documents/

# Hosting costs are minimal
# $5-10/month shared hosting works fine
```

## 📱 Mobile-First Design

### Onsite Optimization
- **Touch-friendly interface**: Large buttons, easy navigation
- **Offline capability**: Works without internet connection
- **Camera integration**: Direct photo capture and upload
- **Responsive design**: Adapts to phone/tablet screens

### Meeting Mode Mobile Features
```javascript
// Swipe between talk track steps
// Large text for easy reading
// One-handed operation
// Auto-save progress
// Offline sync when connection restored
```

## 🔧 Configuration

### Environment Setup

```php
// config/env.php
return [
    // Database
    'DB_HOST' => 'localhost',
    'DB_NAME' => 'essential_crm',
    'DB_USER' => 'crm_user',
    'DB_PASS' => 'secure_password',
    
    // Email (Gmail example)
    'SMTP_HOST' => 'smtp.gmail.com',
    'SMTP_PORT' => 587,
    'SMTP_USER' => 'your-email@gmail.com',
    'SMTP_PASS' => 'app_password', // Use app password, not regular password
    
    // Application
    'APP_URL' => 'https://crm.essentia.com',
    'TIMEZONE' => 'America/Los_Angeles',
    'UPLOAD_MAX_SIZE' => '10M',
    
    // API
    'API_RATE_LIMIT' => 100, // requests per minute
];
```

### Email Templates

```php
// templates/email_intro.php
$template = [
    'subject' => 'New Revenue Opportunity for {{venue_name}}',
    'body' => '
        Hi {{decision_maker_name}},
        
        Based on {{venue_name}}\'s location and {{foot_traffic_estimate}} 
        daily visitors, Essentia could generate approximately 
        ${{monthly_revenue_estimate}} monthly with zero upfront costs.
        
        Worth a 15-minute conversation?
        
        Best regards,
        [Your Name]
    '
];
```

## 📊 Analytics & Reporting

### Key Metrics Dashboard
- **Pipeline Summary**: Leads by stage with conversion rates
- **Revenue Projections**: Based on foot traffic and conversion assumptions
- **Activity Tracking**: Emails sent, calls made, meetings scheduled
- **Venue Performance**: Success rates by venue type and location

### Export Capabilities
```php
// Export leads to CSV
$exporter = new DataExporter();
$csvFile = $exporter->exportLeads([
    'stage' => 'pilot',
    'city' => 'San Francisco'
], 'csv');

// Automated weekly reports
$reportGenerator = new ReportGenerator();
$weeklyReport = $reportGenerator->generateWeeklyReport();
```

## 🔒 Security Features

### Data Protection
- **SQL Injection Prevention**: Prepared statements throughout
- **XSS Protection**: Output escaping and input validation
- **File Upload Security**: Type validation and secure storage
- **Session Management**: Secure session handling
- **API Rate Limiting**: Prevents abuse and ensures stability

### Access Control
```php
// Role-based permissions
class AccessControl {
    const ADMIN = 'admin';     // Full access
    const USER = 'user';       // Standard CRM access
    const READONLY = 'readonly'; // View-only access
}
```

## 🚨 Troubleshooting

### Common Issues

#### Database Connection
```bash
# Check MySQL service
sudo systemctl status mysql

# Test connection
mysql -u crm_user -p essential_crm
```

#### Email Not Sending
```php
// Test SMTP settings
$troubleshooter = new EmailTroubleshooter();
$result = $troubleshooter->testEmailConfiguration();
print_r($result);
```

#### File Upload Issues
```bash
# Check permissions
ls -la uploads/
chmod 755 uploads/

# Check PHP settings
php -i | grep upload
```

### Performance Optimization

```sql
-- Add database indexes for better performance
CREATE INDEX idx_leads_stage_score ON leads(stage, score);
CREATE INDEX idx_activities_date ON activities(activity_date);
CREATE INDEX idx_meetings_lead_date ON meetings(lead_id, meeting_date);
```

## 🤝 Contributing

### Development Setup

```bash
# Clone repository
git clone https://github.com/essentia/essential-crm.git

# Set up development database
mysql -u root -p < database/schema.sql
mysql -u root -p < database/test_data.sql

# Configure for development
cp config/env.example.php config/env.dev.php
```

### Code Standards
- **PHP**: PSR-12 coding standards
- **JavaScript**: ES6+ with clear variable names
- **SQL**: Prepared statements, proper indexing
- **Documentation**: PHPDoc for all public methods

### Testing
```bash
# Run PHP unit tests
./vendor/bin/phpunit tests/

# Run JavaScript tests
npm test

# Database integrity check
php scripts/check_database.php
```

## 📞 Support

### Getting Help
- **Documentation**: Start with the [Usage Guide](Essential_CRM_Usage_Guide.md)
- **API Reference**: See [API Documentation](Essential_CRM_API_Documentation.md)
- **Issues**: Check existing issues or create new ones
- **Email**: support@essentia.com

### System Health Check
```php
// Run automated health check
$healthChecker = new HealthChecker();
$status = $healthChecker->runHealthCheck();

if ($status['overall_status'] === 'healthy') {
    echo "✓ All systems operational";
} else {
    print_r($status['checks']);
}
```

## 📈 Roadmap

### Planned Features
- [ ] **Voice Notes**: Speech-to-text for hands-free note taking
- [ ] **Calendar Integration**: Automatic meeting scheduling
- [ ] **Advanced Analytics**: Predictive lead scoring
- [ ] **Mobile App**: Native iOS/Android apps
- [ ] **API Webhooks**: Real-time integrations
- [ ] **Multi-user Support**: Team collaboration features

### Version History
- **v1.0**: Core CRM functionality, lead management, meeting mode
- **v1.1**: Template system, document management
- **v1.2**: Analytics dashboard, export capabilities
- **v1.3**: Mobile optimization, offline support

## 📄 License

MIT License - see [LICENSE](LICENSE) file for details.

---

## 🎯 The Bottom Line

Essential CRM is purpose-built for one thing: **turning venue leads into live Essentia placements**. 

It's not trying to be everything to everyone. It's the simple, reliable tool that helps you:

- **Move fast**: "Today's 25" prioritizes your daily actions
- **Run clean meetings**: Guided talk track and interactive checklist  
- **Never drop leads**: Automatic follow-up creation and tracking
- **Close more deals**: ROI calculator and one-click pilot packs

Built with battle-tested technology that AI understands perfectly, making it fast to build, easy to fix, and very stable.

**Ready to get started?** Follow the [Quick Start](#quick-start) guide above.

**Need help?** Check the [Usage Guide](Essential_CRM_Usage_Guide.md) for detailed instructions.

**Want to customize?** See the [API Documentation](Essential_CRM_API_Documentation.md) and [Function Reference](Essential_CRM_Function_Reference.md).

---

*Essential CRM - Simple. Reliable. Effective.*