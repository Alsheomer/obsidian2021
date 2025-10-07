# Essential CRM - Component Documentation

## Overview

This document covers all UI components, frontend functionality, and client-side interactions in the Essential CRM system. The application uses server-rendered HTML with jQuery for enhanced user interactions.

## Page Components

### Dashboard Component

The main dashboard provides an overview of all CRM activities and key metrics.

#### Features
- Lead summary cards by stage
- Activity feed
- Today's tasks (Today's 25)
- Analytics widgets
- Quick action buttons

#### HTML Structure
```html
<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>Essential CRM Dashboard</h1>
        <div class="quick-actions">
            <button class="btn btn-primary" onclick="openNewLeadModal()">Add Lead</button>
            <button class="btn btn-secondary" onclick="viewTodayTasks()">Today's Tasks</button>
        </div>
    </div>
    
    <div class="dashboard-grid">
        <div class="metrics-row">
            <div class="metric-card">
                <h3>Total Leads</h3>
                <span class="metric-value" id="total-leads">200</span>
            </div>
            <div class="metric-card">
                <h3>Meetings This Week</h3>
                <span class="metric-value" id="meetings-week">12</span>
            </div>
            <div class="metric-card">
                <h3>Pilots Signed</h3>
                <span class="metric-value" id="pilots-signed">8</span>
            </div>
        </div>
        
        <div class="main-content">
            <div class="leads-section">
                <h2>Recent Leads</h2>
                <div id="recent-leads-list"></div>
            </div>
            
            <div class="activities-section">
                <h2>Recent Activities</h2>
                <div id="activities-feed"></div>
            </div>
        </div>
    </div>
</div>
```

#### JavaScript Functions
```javascript
// Load dashboard data
function loadDashboard() {
    $.ajax({
        url: '/api/analytics/dashboard',
        method: 'GET',
        success: function(data) {
            updateDashboardMetrics(data);
            loadRecentLeads(data.recent_leads);
            loadActivitiesFeed(data.recent_activities);
        }
    });
}

// Update metric cards
function updateDashboardMetrics(data) {
    $('#total-leads').text(data.leads.total);
    $('#meetings-week').text(data.activities.meetings_this_week);
    $('#pilots-signed').text(data.activities.pilots_signed);
}

// Load recent leads
function loadRecentLeads(leads) {
    const container = $('#recent-leads-list');
    container.empty();
    
    leads.forEach(lead => {
        const leadCard = createLeadCard(lead);
        container.append(leadCard);
    });
}
```

### Lead Management Component

Comprehensive lead listing and management interface.

#### Features
- Filterable and sortable lead table
- Stage progression workflow
- Bulk actions
- Lead scoring visualization
- Search functionality

#### HTML Structure
```html
<div class="leads-container">
    <div class="leads-header">
        <h1>Lead Management</h1>
        <div class="leads-controls">
            <div class="filters">
                <select id="stage-filter">
                    <option value="">All Stages</option>
                    <option value="new">New</option>
                    <option value="contacted">Contacted</option>
                    <option value="meeting">Meeting</option>
                    <option value="pilot">Pilot</option>
                    <option value="installed">Installed</option>
                    <option value="lost">Lost</option>
                </select>
                
                <select id="venue-type-filter">
                    <option value="">All Venue Types</option>
                    <option value="mall">Mall</option>
                    <option value="gym">Gym</option>
                    <option value="hotel">Hotel</option>
                </select>
                
                <input type="text" id="search-leads" placeholder="Search leads...">
            </div>
            
            <div class="bulk-actions">
                <button class="btn btn-secondary" onclick="exportLeads()">Export CSV</button>
                <button class="btn btn-primary" onclick="openNewLeadModal()">Add Lead</button>
            </div>
        </div>
    </div>
    
    <div class="leads-table-container">
        <table class="leads-table" id="leads-table">
            <thead>
                <tr>
                    <th><input type="checkbox" id="select-all"></th>
                    <th>Venue Name</th>
                    <th>Type</th>
                    <th>City</th>
                    <th>Decision Maker</th>
                    <th>Stage</th>
                    <th>Score</th>
                    <th>Last Contact</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="leads-table-body">
                <!-- Lead rows populated by JavaScript -->
            </tbody>
        </table>
    </div>
    
    <div class="pagination" id="leads-pagination">
        <!-- Pagination controls -->
    </div>
</div>
```

#### JavaScript Functions
```javascript
// Load leads with filters
function loadLeads(filters = {}) {
    const params = new URLSearchParams(filters);
    
    $.ajax({
        url: '/api/leads?' + params.toString(),
        method: 'GET',
        success: function(response) {
            renderLeadsTable(response.data);
            renderPagination(response.pagination);
        }
    });
}

// Render leads table
function renderLeadsTable(leads) {
    const tbody = $('#leads-table-body');
    tbody.empty();
    
    leads.forEach(lead => {
        const row = createLeadRow(lead);
        tbody.append(row);
    });
}

// Create lead row
function createLeadRow(lead) {
    return $(`
        <tr data-lead-id="${lead.id}">
            <td><input type="checkbox" class="lead-checkbox" value="${lead.id}"></td>
            <td>${lead.venue_name}</td>
            <td><span class="venue-type-badge ${lead.venue_type}">${lead.venue_type}</span></td>
            <td>${lead.city}</td>
            <td>${lead.decision_maker}</td>
            <td><span class="stage-badge stage-${lead.stage}">${lead.stage}</span></td>
            <td><span class="score-indicator" style="width: ${lead.score}%"></span>${lead.score}</td>
            <td>${formatDate(lead.last_contact)}</td>
            <td>
                <div class="action-buttons">
                    <button class="btn btn-sm btn-primary" onclick="viewLead(${lead.id})">View</button>
                    <button class="btn btn-sm btn-secondary" onclick="editLead(${lead.id})">Edit</button>
                    <button class="btn btn-sm btn-success" onclick="openMeetingMode(${lead.id})">Meeting</button>
                </div>
            </td>
        </tr>
    `);
}

// Filter leads
$('#stage-filter, #venue-type-filter, #search-leads').on('change input', function() {
    const filters = {
        stage: $('#stage-filter').val(),
        venue_type: $('#venue-type-filter').val(),
        search: $('#search-leads').val()
    };
    loadLeads(filters);
});
```

### Lead Detail Component

Detailed view of individual lead with full activity history.

#### Features
- Lead information display
- Activity timeline
- Document attachments
- Quick action buttons
- Stage progression controls

#### HTML Structure
```html
<div class="lead-detail-container">
    <div class="lead-header">
        <div class="lead-info">
            <h1 id="lead-venue-name">Venue Name</h1>
            <div class="lead-meta">
                <span class="lead-stage" id="lead-stage">meeting</span>
                <span class="lead-score" id="lead-score">85</span>
                <span class="lead-type" id="lead-type">mall</span>
            </div>
        </div>
        <div class="lead-actions">
            <button class="btn btn-primary" onclick="openMeetingMode()">Meeting Mode</button>
            <button class="btn btn-secondary" onclick="sendEmail()">Send Email</button>
            <button class="btn btn-success" onclick="scheduleCall()">Schedule Call</button>
        </div>
    </div>
    
    <div class="lead-content">
        <div class="lead-details">
            <div class="detail-section">
                <h3>Contact Information</h3>
                <div class="detail-grid">
                    <div class="detail-item">
                        <label>Decision Maker:</label>
                        <span id="decision-maker">John Smith</span>
                    </div>
                    <div class="detail-item">
                        <label>Email:</label>
                        <span id="contact-email">john@venue.com</span>
                    </div>
                    <div class="detail-item">
                        <label>Phone:</label>
                        <span id="contact-phone">555-0123</span>
                    </div>
                </div>
            </div>
            
            <div class="detail-section">
                <h3>Venue Information</h3>
                <div class="detail-grid">
                    <div class="detail-item">
                        <label>Foot Traffic:</label>
                        <span id="foot-traffic">10,000/day</span>
                    </div>
                    <div class="detail-item">
                        <label>City:</label>
                        <span id="venue-city">Austin</span>
                    </div>
                </div>
            </div>
            
            <div class="detail-section">
                <h3>Notes</h3>
                <div id="lead-notes">Lead notes content...</div>
            </div>
        </div>
        
        <div class="lead-activities">
            <h3>Activity Timeline</h3>
            <div id="activities-timeline"></div>
            
            <div class="add-activity">
                <button class="btn btn-primary" onclick="openAddActivityModal()">Add Activity</button>
            </div>
        </div>
    </div>
</div>
```

#### JavaScript Functions
```javascript
// Load lead detail
function loadLeadDetail(leadId) {
    $.ajax({
        url: `/api/leads/${leadId}`,
        method: 'GET',
        success: function(response) {
            populateLeadDetail(response.data);
            loadActivitiesTimeline(leadId);
        }
    });
}

// Populate lead detail
function populateLeadDetail(lead) {
    $('#lead-venue-name').text(lead.venue_name);
    $('#lead-stage').text(lead.stage).removeClass().addClass(`lead-stage stage-${lead.stage}`);
    $('#lead-score').text(lead.score);
    $('#lead-type').text(lead.venue_type);
    
    $('#decision-maker').text(lead.decision_maker);
    $('#contact-email').text(lead.email);
    $('#contact-phone').text(lead.phone);
    $('#foot-traffic').text(lead.foot_traffic.toLocaleString() + '/day');
    $('#venue-city').text(lead.city);
    $('#lead-notes').text(lead.notes);
}

// Load activities timeline
function loadActivitiesTimeline(leadId) {
    $.ajax({
        url: `/api/leads/${leadId}/activities`,
        method: 'GET',
        success: function(response) {
            renderActivitiesTimeline(response.data);
        }
    });
}

// Render activities timeline
function renderActivitiesTimeline(activities) {
    const container = $('#activities-timeline');
    container.empty();
    
    activities.forEach(activity => {
        const timelineItem = createTimelineItem(activity);
        container.append(timelineItem);
    });
}
```

### Meeting Mode Component

Specialized interface for conducting onsite meetings.

#### Features
- Talk track display
- Interactive checklist
- Live ROI calculator
- Photo capture
- Measurement recording
- Document generation

#### HTML Structure
```html
<div class="meeting-mode-container">
    <div class="meeting-header">
        <h1>Meeting Mode - <span id="meeting-venue-name">Venue Name</span></h1>
        <div class="meeting-progress">
            <div class="progress-bar">
                <div class="progress-fill" id="meeting-progress"></div>
            </div>
            <span id="meeting-step">Step 1 of 6</span>
        </div>
    </div>
    
    <div class="meeting-content">
        <div class="talk-track-section">
            <h2>Talk Track</h2>
            <div class="talk-track-list" id="talk-track-list">
                <!-- Talk track items populated by JavaScript -->
            </div>
            <div class="talk-track-controls">
                <button class="btn btn-secondary" onclick="previousStep()">Previous</button>
                <button class="btn btn-primary" onclick="nextStep()">Next Step</button>
            </div>
        </div>
        
        <div class="checklist-section">
            <h2>Meeting Checklist</h2>
            <div class="checklist" id="meeting-checklist">
                <!-- Checklist items populated by JavaScript -->
            </div>
        </div>
        
        <div class="roi-calculator-section">
            <h2>ROI Calculator</h2>
            <div class="roi-inputs">
                <div class="input-group">
                    <label>Daily Guests:</label>
                    <input type="number" id="daily-guests" value="10000">
                </div>
                <div class="input-group">
                    <label>Conversion Rate:</label>
                    <input type="number" id="conversion-rate" value="2" step="0.1" min="0" max="10">
                    <span class="input-suffix">%</span>
                </div>
                <div class="input-group">
                    <label>Average Transaction:</label>
                    <input type="number" id="avg-transaction" value="15.00" step="0.01">
                </div>
                <div class="input-group">
                    <label>Venue Share:</label>
                    <input type="number" id="venue-share" value="30" step="1" min="0" max="100">
                    <span class="input-suffix">%</span>
                </div>
            </div>
            
            <div class="roi-results" id="roi-results">
                <!-- ROI results populated by JavaScript -->
            </div>
        </div>
        
        <div class="location-section">
            <h2>Location Assessment</h2>
            <div class="photo-upload">
                <h3>Take Photo</h3>
                <input type="file" id="location-photo" accept="image/*" capture="camera">
                <div id="photo-preview"></div>
            </div>
            
            <div class="measurements">
                <h3>Measurements</h3>
                <div class="measurement-inputs">
                    <div class="input-group">
                        <label>Outlet Distance (ft):</label>
                        <input type="number" id="outlet-distance" step="0.1">
                    </div>
                    <div class="input-group">
                        <label>Walkway Width (ft):</label>
                        <input type="number" id="walkway-width" step="0.1">
                    </div>
                    <div class="input-group">
                        <label>Ceiling Height (ft):</label>
                        <input type="number" id="ceiling-height" step="0.1">
                    </div>
                </div>
                <div class="input-group">
                    <label>Location Notes:</label>
                    <textarea id="location-notes" rows="3"></textarea>
                </div>
            </div>
        </div>
        
        <div class="meeting-actions">
            <button class="btn btn-success" onclick="sendPilotPack()">Send Pilot Pack</button>
            <button class="btn btn-primary" onclick="scheduleFollowUp()">Schedule Follow-up</button>
            <button class="btn btn-secondary" onclick="endMeeting()">End Meeting</button>
        </div>
    </div>
</div>
```

#### JavaScript Functions
```javascript
// Initialize meeting mode
function initializeMeetingMode(leadId) {
    $.ajax({
        url: `/api/meeting/${leadId}`,
        method: 'GET',
        success: function(response) {
            populateMeetingMode(response.data);
            setupROICalculator();
            setupPhotoCapture();
        }
    });
}

// Populate meeting mode
function populateMeetingMode(meetingData) {
    $('#meeting-venue-name').text(meetingData.lead.venue_name);
    
    // Populate talk track
    const talkTrackList = $('#talk-track-list');
    talkTrackList.empty();
    meetingData.talk_track.forEach((step, index) => {
        const stepElement = $(`
            <div class="talk-track-step ${index === 0 ? 'active' : ''}" data-step="${index}">
                <div class="step-number">${index + 1}</div>
                <div class="step-content">${step}</div>
            </div>
        `);
        talkTrackList.append(stepElement);
    });
    
    // Populate checklist
    const checklist = $('#meeting-checklist');
    checklist.empty();
    meetingData.checklist.forEach(item => {
        const checklistItem = $(`
            <div class="checklist-item">
                <input type="checkbox" id="check-${item.toLowerCase().replace(/\s+/g, '-')}">
                <label for="check-${item.toLowerCase().replace(/\s+/g, '-')}">${item}</label>
            </div>
        `);
        checklist.append(checklistItem);
    });
    
    // Pre-populate ROI calculator
    $('#daily-guests').val(meetingData.lead.foot_traffic);
}

// Setup ROI calculator
function setupROICalculator() {
    $('#daily-guests, #conversion-rate, #avg-transaction, #venue-share').on('input', calculateROI);
    calculateROI(); // Initial calculation
}

// Calculate ROI
function calculateROI() {
    const dailyGuests = parseFloat($('#daily-guests').val()) || 0;
    const conversionRate = parseFloat($('#conversion-rate').val()) / 100 || 0;
    const avgTransaction = parseFloat($('#avg-transaction').val()) || 0;
    const venueShare = parseFloat($('#venue-share').val()) / 100 || 0;
    
    const dailyRevenue = dailyGuests * conversionRate * avgTransaction;
    const venueDailyShare = dailyRevenue * venueShare;
    const monthlyRevenue = dailyRevenue * 30;
    const venueMonthlyShare = monthlyRevenue * venueShare;
    
    const roiResults = $(`
        <div class="roi-summary">
            <div class="roi-item">
                <label>Daily Revenue:</label>
                <span class="roi-value">$${dailyRevenue.toFixed(2)}</span>
            </div>
            <div class="roi-item">
                <label>Venue Daily Share:</label>
                <span class="roi-value">$${venueDailyShare.toFixed(2)}</span>
            </div>
            <div class="roi-item">
                <label>Monthly Revenue:</label>
                <span class="roi-value">$${monthlyRevenue.toFixed(2)}</span>
            </div>
            <div class="roi-item">
                <label>Venue Monthly Share:</label>
                <span class="roi-value">$${venueMonthlyShare.toFixed(2)}</span>
            </div>
        </div>
    `);
    
    $('#roi-results').html(roiResults);
}

// Setup photo capture
function setupPhotoCapture() {
    $('#location-photo').on('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = $(`
                    <img src="${e.target.result}" alt="Location Photo" class="photo-preview">
                    <button class="btn btn-sm btn-secondary" onclick="retakePhoto()">Retake</button>
                `);
                $('#photo-preview').html(preview);
            };
            reader.readAsDataURL(file);
        }
    });
}

// Send pilot pack
function sendPilotPack() {
    const measurements = {
        outlet_distance: $('#outlet-distance').val(),
        walkway_width: $('#walkway-width').val(),
        ceiling_height: $('#ceiling-height').val(),
        location_notes: $('#location-notes').val()
    };
    
    $.ajax({
        url: `/api/meeting/${currentLeadId}/measurements`,
        method: 'POST',
        data: measurements,
        success: function() {
            // Send pilot pack
            $.ajax({
                url: `/api/leads/${currentLeadId}/send-pilot-pack`,
                method: 'POST',
                data: {
                    documents: ['pilot_agreement', 'coi', 'w9'],
                    custom_message: 'Thanks for your time today. Here\'s the pilot agreement we discussed.'
                },
                success: function() {
                    showSuccess('Pilot pack sent successfully!');
                }
            });
        }
    });
}
```

### Task Management Component

Today's tasks interface for managing daily activities.

#### Features
- Prioritized task list
- Task completion tracking
- Activity logging
- Next action scheduling

#### HTML Structure
```html
<div class="tasks-container">
    <div class="tasks-header">
        <h1>Today's Tasks</h1>
        <div class="tasks-summary">
            <span id="tasks-completed">0</span> of <span id="tasks-total">25</span> completed
        </div>
    </div>
    
    <div class="tasks-filters">
        <button class="filter-btn active" data-filter="all">All</button>
        <button class="filter-btn" data-filter="email">Emails</button>
        <button class="filter-btn" data-filter="call">Calls</button>
        <button class="filter-btn" data-filter="meeting">Meetings</button>
        <button class="filter-btn" data-filter="followup">Follow-ups</button>
    </div>
    
    <div class="tasks-list" id="tasks-list">
        <!-- Tasks populated by JavaScript -->
    </div>
    
    <div class="tasks-actions">
        <button class="btn btn-primary" onclick="markAllComplete()">Mark All Complete</button>
        <button class="btn btn-secondary" onclick="refreshTasks()">Refresh</button>
    </div>
</div>
```

### Template System Component

Communication template management and sending interface.

#### Features
- Template library
- Variable substitution
- Preview functionality
- Send tracking

#### HTML Structure
```html
<div class="templates-container">
    <div class="templates-header">
        <h1>Communication Templates</h1>
        <button class="btn btn-primary" onclick="createNewTemplate()">New Template</button>
    </div>
    
    <div class="templates-grid" id="templates-grid">
        <!-- Templates populated by JavaScript -->
    </div>
    
    <div class="template-modal" id="template-modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="template-modal-title">Send Template</h2>
                <button class="close-btn" onclick="closeTemplateModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <div class="template-preview" id="template-preview"></div>
                
                <div class="template-variables">
                    <h3>Variables</h3>
                    <div id="template-variables-list"></div>
                </div>
                
                <div class="template-customization">
                    <h3>Customization</h3>
                    <textarea id="custom-message" placeholder="Add a custom message..."></textarea>
                </div>
            </div>
            
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeTemplateModal()">Cancel</button>
                <button class="btn btn-primary" onclick="sendTemplate()">Send</button>
            </div>
        </div>
    </div>
</div>
```

### Analytics Dashboard Component

Comprehensive analytics and reporting interface.

#### Features
- Key metrics display
- Conversion funnel visualization
- Venue type analytics
- Revenue tracking
- Export functionality

#### HTML Structure
```html
<div class="analytics-container">
    <div class="analytics-header">
        <h1>Analytics Dashboard</h1>
        <div class="analytics-controls">
            <select id="date-range">
                <option value="7">Last 7 Days</option>
                <option value="30">Last 30 Days</option>
                <option value="90">Last 90 Days</option>
                <option value="365">Last Year</option>
            </select>
            <button class="btn btn-secondary" onclick="exportAnalytics()">Export</button>
        </div>
    </div>
    
    <div class="analytics-grid">
        <div class="metrics-section">
            <h2>Key Metrics</h2>
            <div class="metrics-grid">
                <div class="metric-card">
                    <h3>Total Leads</h3>
                    <span class="metric-value" id="total-leads">200</span>
                    <span class="metric-change positive">+12%</span>
                </div>
                <div class="metric-card">
                    <h3>Conversion Rate</h3>
                    <span class="metric-value" id="conversion-rate">17.5%</span>
                    <span class="metric-change positive">+2.1%</span>
                </div>
                <div class="metric-card">
                    <h3>Revenue</h3>
                    <span class="metric-value" id="total-revenue">$22,500</span>
                    <span class="metric-change positive">+15%</span>
                </div>
            </div>
        </div>
        
        <div class="funnel-section">
            <h2>Conversion Funnel</h2>
            <div class="funnel-chart" id="funnel-chart">
                <!-- Funnel visualization -->
            </div>
        </div>
        
        <div class="venue-types-section">
            <h2>Performance by Venue Type</h2>
            <div class="venue-types-chart" id="venue-types-chart">
                <!-- Venue type analytics -->
            </div>
        </div>
    </div>
</div>
```

## Modal Components

### Lead Modal

Modal for creating and editing leads.

#### HTML Structure
```html
<div class="modal" id="lead-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="lead-modal-title">Add New Lead</h2>
            <button class="close-btn" onclick="closeLeadModal()">&times;</button>
        </div>
        
        <form id="lead-form">
            <div class="modal-body">
                <div class="form-group">
                    <label for="venue-name">Venue Name *</label>
                    <input type="text" id="venue-name" name="venue_name" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="venue-type">Venue Type *</label>
                        <select id="venue-type" name="venue_type" required>
                            <option value="">Select Type</option>
                            <option value="mall">Mall</option>
                            <option value="gym">Gym</option>
                            <option value="hotel">Hotel</option>
                            <option value="airport">Airport</option>
                            <option value="restaurant">Restaurant</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="city">City *</label>
                        <input type="text" id="city" name="city" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="foot-traffic">Daily Foot Traffic</label>
                    <input type="number" id="foot-traffic" name="foot_traffic" min="0">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="decision-maker">Decision Maker *</label>
                        <input type="text" id="decision-maker" name="decision_maker" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="tel" id="phone" name="phone">
                </div>
                
                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="3"></textarea>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeLeadModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Lead</button>
            </div>
        </form>
    </div>
</div>
```

### Activity Modal

Modal for adding new activities to leads.

#### HTML Structure
```html
<div class="modal" id="activity-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Add Activity</h2>
            <button class="close-btn" onclick="closeActivityModal()">&times;</button>
        </div>
        
        <form id="activity-form">
            <div class="modal-body">
                <div class="form-group">
                    <label for="activity-type">Activity Type *</label>
                    <select id="activity-type" name="type" required>
                        <option value="">Select Type</option>
                        <option value="email">Email</option>
                        <option value="call">Call</option>
                        <option value="meeting">Meeting</option>
                        <option value="linkedin">LinkedIn</option>
                        <option value="note">Note</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="activity-subject">Subject *</label>
                    <input type="text" id="activity-subject" name="subject" required>
                </div>
                
                <div class="form-group">
                    <label for="activity-content">Content</label>
                    <textarea id="activity-content" name="content" rows="4"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="activity-outcome">Outcome</label>
                        <select id="activity-outcome" name="outcome">
                            <option value="">Select Outcome</option>
                            <option value="positive">Positive</option>
                            <option value="negative">Negative</option>
                            <option value="neutral">Neutral</option>
                            <option value="no_response">No Response</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="activity-date">Date</label>
                        <input type="datetime-local" id="activity-date" name="date">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="next-action">Next Action</label>
                    <input type="text" id="next-action" name="next_action">
                </div>
                
                <div class="form-group">
                    <label for="next-action-date">Next Action Date</label>
                    <input type="date" id="next-action-date" name="next_action_date">
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeActivityModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Activity</button>
            </div>
        </form>
    </div>
</div>
```

## Utility Components

### Toast Notifications

System-wide notification component for user feedback.

#### JavaScript Implementation
```javascript
// Toast notification system
function showToast(message, type = 'info') {
    const toast = $(`
        <div class="toast toast-${type}">
            <div class="toast-content">
                <span class="toast-message">${message}</span>
                <button class="toast-close" onclick="closeToast(this)">&times;</button>
            </div>
        </div>
    `);
    
    $('body').append(toast);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        toast.fadeOut(() => toast.remove());
    }, 5000);
}

function closeToast(button) {
    $(button).closest('.toast').fadeOut(() => $(button).closest('.toast').remove());
}

// Convenience functions
function showSuccess(message) {
    showToast(message, 'success');
}

function showError(message) {
    showToast(message, 'error');
}

function showWarning(message) {
    showToast(message, 'warning');
}

function showInfo(message) {
    showToast(message, 'info');
}
```

### Loading Spinner

Reusable loading indicator component.

#### HTML Structure
```html
<div class="loading-spinner" id="loading-spinner" style="display: none;">
    <div class="spinner"></div>
    <span class="loading-text">Loading...</span>
</div>
```

#### JavaScript Functions
```javascript
function showLoading(text = 'Loading...') {
    $('#loading-spinner .loading-text').text(text);
    $('#loading-spinner').show();
}

function hideLoading() {
    $('#loading-spinner').hide();
}

// AJAX setup with loading indicators
$.ajaxSetup({
    beforeSend: function() {
        showLoading();
    },
    complete: function() {
        hideLoading();
    }
});
```

### Confirmation Dialog

Reusable confirmation dialog component.

#### JavaScript Implementation
```javascript
function showConfirmDialog(message, callback) {
    const dialog = $(`
        <div class="modal confirm-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2>Confirm Action</h2>
                </div>
                <div class="modal-body">
                    <p>${message}</p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" onclick="closeConfirmDialog()">Cancel</button>
                    <button class="btn btn-danger" onclick="confirmAction()">Confirm</button>
                </div>
            </div>
        </div>
    `);
    
    $('body').append(dialog);
    
    // Store callback for confirmation
    dialog.data('callback', callback);
}

function confirmAction() {
    const dialog = $('.confirm-dialog');
    const callback = dialog.data('callback');
    dialog.remove();
    if (callback) callback();
}

function closeConfirmDialog() {
    $('.confirm-dialog').remove();
}
```

## CSS Classes and Styling

### Component Classes

```css
/* Dashboard Components */
.dashboard-container { /* Dashboard layout */ }
.metric-card { /* Metric display cards */ }
.leads-table { /* Lead management table */ }
.stage-badge { /* Stage indicators */ }
.venue-type-badge { /* Venue type indicators */ }

/* Meeting Mode */
.meeting-mode-container { /* Meeting interface */ }
.talk-track-step { /* Talk track items */ }
.roi-calculator { /* ROI calculation interface */ }
.photo-preview { /* Photo capture preview */ }

/* Modals */
.modal { /* Modal overlay */ }
.modal-content { /* Modal content container */ }
.modal-header { /* Modal header */ }
.modal-body { /* Modal body */ }
.modal-footer { /* Modal footer */ }

/* Forms */
.form-group { /* Form field container */ }
.form-row { /* Horizontal form layout */ }
.input-group { /* Input with label */ }

/* Notifications */
.toast { /* Toast notification */ }
.toast-success { /* Success toast */ }
.toast-error { /* Error toast */ }
.toast-warning { /* Warning toast */ }
.toast-info { /* Info toast */ }

/* Utilities */
.loading-spinner { /* Loading indicator */ }
.confirm-dialog { /* Confirmation dialog */ }
.btn { /* Button base class */ }
.btn-primary { /* Primary button */ }
.btn-secondary { /* Secondary button */ }
.btn-success { /* Success button */ }
.btn-danger { /* Danger button */ }
```

This comprehensive component documentation covers all the major UI components, their functionality, HTML structure, and JavaScript implementations that would be part of the Essential CRM system.