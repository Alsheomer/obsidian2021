# Essential CRM - Component Implementation Guide

This guide provides detailed implementation instructions for all Essential CRM frontend components.

## Lead Management Components

### Lead List Component

#### HTML Structure
```html
<div class="lead-management">
    <div class="lead-header">
        <h2>Venue Leads</h2>
        <div class="lead-actions">
            <button id="add-lead-btn" class="btn-primary">Add Lead</button>
            <button id="export-leads-btn" class="btn-secondary">Export CSV</button>
        </div>
    </div>
    
    <div class="lead-filters">
        <div class="filter-group">
            <label for="stage-filter">Stage:</label>
            <select id="stage-filter">
                <option value="">All Stages</option>
                <option value="New">New</option>
                <option value="Contacted">Contacted</option>
                <option value="Meeting">Meeting</option>
                <option value="Pilot">Pilot</option>
                <option value="Installed">Installed</option>
                <option value="Lost">Lost</option>
            </select>
        </div>
        
        <div class="filter-group">
            <label for="type-filter">Type:</label>
            <select id="type-filter">
                <option value="">All Types</option>
                <option value="mall">Mall</option>
                <option value="gym">Gym</option>
                <option value="hotel">Hotel</option>
                <option value="airport">Airport</option>
                <option value="hospital">Hospital</option>
            </select>
        </div>
        
        <div class="filter-group">
            <label for="search-input">Search:</label>
            <input type="text" id="search-input" placeholder="Search venues...">
        </div>
        
        <div class="filter-group">
            <label for="sort-by">Sort by:</label>
            <select id="sort-by">
                <option value="name">Name</option>
                <option value="fit_score">Fit Score</option>
                <option value="foot_traffic_estimate">Foot Traffic</option>
                <option value="created_at">Date Added</option>
            </select>
        </div>
    </div>
    
    <div class="lead-stats">
        <div class="stat">
            <span class="stat-number" id="total-leads">0</span>
            <span class="stat-label">Total Leads</span>
        </div>
        <div class="stat">
            <span class="stat-number" id="active-leads">0</span>
            <span class="stat-label">Active</span>
        </div>
        <div class="stat">
            <span class="stat-number" id="pilot-leads">0</span>
            <span class="stat-label">Pilots</span>
        </div>
        <div class="stat">
            <span class="stat-number" id="installed-leads">0</span>
            <span class="stat-label">Installed</span>
        </div>
    </div>
    
    <div class="lead-table-container">
        <table class="lead-table">
            <thead>
                <tr>
                    <th><input type="checkbox" id="select-all"></th>
                    <th>Name</th>
                    <th>Type</th>
                    <th>City</th>
                    <th>Stage</th>
                    <th>Fit Score</th>
                    <th>Foot Traffic</th>
                    <th>Decision Maker</th>
                    <th>Last Contact</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="leads-tbody">
                <!-- Populated dynamically -->
            </tbody>
        </table>
    </div>
    
    <div class="pagination">
        <button id="prev-page" disabled>Previous</button>
        <span id="page-info">Page 1 of 1</span>
        <button id="next-page" disabled>Next</button>
    </div>
</div>
```

#### JavaScript Implementation
```javascript
class LeadManager {
    constructor() {
        this.leads = [];
        this.filteredLeads = [];
        this.currentPage = 1;
        this.itemsPerPage = 25;
        this.filters = {
            stage: '',
            type: '',
            search: '',
            sortBy: 'name'
        };
        
        this.initializeEventListeners();
        this.loadLeads();
    }
    
    initializeEventListeners() {
        // Filter event listeners
        document.getElementById('stage-filter').addEventListener('change', (e) => {
            this.filters.stage = e.target.value;
            this.applyFilters();
        });
        
        document.getElementById('type-filter').addEventListener('change', (e) => {
            this.filters.type = e.target.value;
            this.applyFilters();
        });
        
        document.getElementById('search-input').addEventListener('input', (e) => {
            this.filters.search = e.target.value;
            this.applyFilters();
        });
        
        document.getElementById('sort-by').addEventListener('change', (e) => {
            this.filters.sortBy = e.target.value;
            this.applyFilters();
        });
        
        // Pagination
        document.getElementById('prev-page').addEventListener('click', () => {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.renderLeads();
            }
        });
        
        document.getElementById('next-page').addEventListener('click', () => {
            const totalPages = Math.ceil(this.filteredLeads.length / this.itemsPerPage);
            if (this.currentPage < totalPages) {
                this.currentPage++;
                this.renderLeads();
            }
        });
        
        // Add lead button
        document.getElementById('add-lead-btn').addEventListener('click', () => {
            this.showAddLeadModal();
        });
        
        // Export button
        document.getElementById('export-leads-btn').addEventListener('click', () => {
            this.exportToCSV();
        });
    }
    
    async loadLeads() {
        try {
            const response = await fetch('/api/leads.php');
            const data = await response.json();
            
            if (data.success) {
                this.leads = data.data;
                this.applyFilters();
            }
        } catch (error) {
            console.error('Failed to load leads:', error);
            this.showError('Failed to load leads. Please refresh the page.');
        }
    }
    
    applyFilters() {
        let filtered = [...this.leads];
        
        // Apply stage filter
        if (this.filters.stage) {
            filtered = filtered.filter(lead => lead.stage === this.filters.stage);
        }
        
        // Apply type filter
        if (this.filters.type) {
            filtered = filtered.filter(lead => lead.type === this.filters.type);
        }
        
        // Apply search filter
        if (this.filters.search) {
            const searchTerm = this.filters.search.toLowerCase();
            filtered = filtered.filter(lead => 
                lead.name.toLowerCase().includes(searchTerm) ||
                lead.city.toLowerCase().includes(searchTerm) ||
                lead.decision_maker_name?.toLowerCase().includes(searchTerm)
            );
        }
        
        // Apply sorting
        filtered.sort((a, b) => {
            switch (this.filters.sortBy) {
                case 'fit_score':
                    return (b.fit_score || 0) - (a.fit_score || 0);
                case 'foot_traffic_estimate':
                    return (b.foot_traffic_estimate || 0) - (a.foot_traffic_estimate || 0);
                case 'created_at':
                    return new Date(b.created_at) - new Date(a.created_at);
                default:
                    return a.name.localeCompare(b.name);
            }
        });
        
        this.filteredLeads = filtered;
        this.currentPage = 1;
        this.renderLeads();
        this.updateStats();
    }
    
    renderLeads() {
        const tbody = document.getElementById('leads-tbody');
        const startIndex = (this.currentPage - 1) * this.itemsPerPage;
        const endIndex = startIndex + this.itemsPerPage;
        const pageLeads = this.filteredLeads.slice(startIndex, endIndex);
        
        tbody.innerHTML = '';
        
        pageLeads.forEach(lead => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td><input type="checkbox" class="lead-checkbox" value="${lead.id}"></td>
                <td>
                    <div class="lead-name">
                        <strong>${lead.name}</strong>
                        <small>${lead.state}</small>
                    </div>
                </td>
                <td>
                    <span class="venue-type-badge ${lead.type}">${lead.type}</span>
                </td>
                <td>${lead.city}</td>
                <td>
                    <span class="stage-badge ${lead.stage.toLowerCase()}">${lead.stage}</span>
                </td>
                <td>
                    <div class="fit-score">
                        <span class="score ${this.getScoreClass(lead.fit_score)}">${lead.fit_score || 'N/A'}</span>
                    </div>
                </td>
                <td>${lead.foot_traffic_estimate ? this.formatNumber(lead.foot_traffic_estimate) : 'N/A'}</td>
                <td>
                    <div class="decision-maker">
                        <div>${lead.decision_maker_name || 'N/A'}</div>
                        <small>${lead.email || 'No email'}</small>
                    </div>
                </td>
                <td>
                    <small>${lead.last_contact ? this.formatDate(lead.last_contact) : 'Never'}</small>
                </td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-small btn-primary" onclick="leadManager.viewLead(${lead.id})">View</button>
                        <button class="btn-small btn-secondary" onclick="leadManager.editLead(${lead.id})">Edit</button>
                        <button class="btn-small btn-success" onclick="leadManager.startMeeting(${lead.id})">Meeting</button>
                    </div>
                </td>
            `;
            tbody.appendChild(row);
        });
        
        this.updatePagination();
    }
    
    updateStats() {
        document.getElementById('total-leads').textContent = this.filteredLeads.length;
        document.getElementById('active-leads').textContent = 
            this.filteredLeads.filter(l => !['Lost', 'Installed'].includes(l.stage)).length;
        document.getElementById('pilot-leads').textContent = 
            this.filteredLeads.filter(l => l.stage === 'Pilot').length;
        document.getElementById('installed-leads').textContent = 
            this.filteredLeads.filter(l => l.stage === 'Installed').length;
    }
    
    updatePagination() {
        const totalPages = Math.ceil(this.filteredLeads.length / this.itemsPerPage);
        const prevBtn = document.getElementById('prev-page');
        const nextBtn = document.getElementById('next-page');
        const pageInfo = document.getElementById('page-info');
        
        prevBtn.disabled = this.currentPage === 1;
        nextBtn.disabled = this.currentPage === totalPages;
        pageInfo.textContent = `Page ${this.currentPage} of ${totalPages}`;
    }
    
    getScoreClass(score) {
        if (!score) return 'no-score';
        if (score >= 8) return 'excellent';
        if (score >= 6) return 'good';
        if (score >= 4) return 'fair';
        return 'poor';
    }
    
    formatNumber(num) {
        return new Intl.NumberFormat().format(num);
    }
    
    formatDate(dateString) {
        return new Date(dateString).toLocaleDateString();
    }
    
    async exportToCSV() {
        const csvData = this.filteredLeads.map(lead => ({
            'Venue Name': lead.name,
            'Type': lead.type,
            'City': lead.city,
            'State': lead.state,
            'Stage': lead.stage,
            'Fit Score': lead.fit_score || '',
            'Foot Traffic': lead.foot_traffic_estimate || '',
            'Decision Maker': lead.decision_maker_name || '',
            'Email': lead.email || '',
            'Phone': lead.phone || '',
            'Created Date': new Date(lead.created_at).toLocaleDateString()
        }));
        
        const csv = this.convertToCSV(csvData);
        this.downloadCSV(csv, 'essential-crm-leads.csv');
    }
    
    convertToCSV(data) {
        const headers = Object.keys(data[0]);
        const csvRows = [headers.join(',')];
        
        data.forEach(row => {
            const values = headers.map(header => {
                const value = row[header] || '';
                return `"${value.toString().replace(/"/g, '""')}"`;
            });
            csvRows.push(values.join(','));
        });
        
        return csvRows.join('\n');
    }
    
    downloadCSV(csv, filename) {
        const blob = new Blob([csv], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        a.click();
        window.URL.revokeObjectURL(url);
    }
    
    showError(message) {
        // Implement error display
        alert(message); // Replace with proper error display component
    }
    
    viewLead(id) {
        // Navigate to lead detail view
        window.location.href = `/lead-detail.php?id=${id}`;
    }
    
    editLead(id) {
        // Open edit modal
        this.showEditLeadModal(id);
    }
    
    startMeeting(id) {
        // Navigate to meeting mode
        window.location.href = `/meeting-mode.php?venue_id=${id}`;
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.leadManager = new LeadManager();
});
```

### Lead Detail Modal

#### HTML Structure
```html
<div class="modal" id="lead-detail-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modal-lead-name">Lead Details</h3>
            <button class="modal-close">&times;</button>
        </div>
        
        <div class="modal-body">
            <form id="lead-detail-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="lead-name">Venue Name *</label>
                        <input type="text" id="lead-name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="lead-type">Venue Type *</label>
                        <select id="lead-type" name="type" required>
                            <option value="mall">Mall</option>
                            <option value="gym">Gym</option>
                            <option value="hotel">Hotel</option>
                            <option value="airport">Airport</option>
                            <option value="hospital">Hospital</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="lead-city">City *</label>
                        <input type="text" id="lead-city" name="city" required>
                    </div>
                    <div class="form-group">
                        <label for="lead-state">State *</label>
                        <input type="text" id="lead-state" name="state" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="foot-traffic">Daily Foot Traffic Estimate</label>
                        <input type="number" id="foot-traffic" name="foot_traffic_estimate" min="0">
                    </div>
                    <div class="form-group">
                        <label for="fit-score">Fit Score (1-10)</label>
                        <input type="number" id="fit-score" name="fit_score" min="1" max="10">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="decision-maker">Decision Maker Name</label>
                        <input type="text" id="decision-maker" name="decision_maker_name">
                    </div>
                    <div class="form-group">
                        <label for="decision-maker-title">Title</label>
                        <input type="text" id="decision-maker-title" name="decision_maker_title">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="lead-email">Email</label>
                        <input type="email" id="lead-email" name="email">
                    </div>
                    <div class="form-group">
                        <label for="lead-phone">Phone</label>
                        <input type="tel" id="lead-phone" name="phone">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="lead-stage">Stage</label>
                    <select id="lead-stage" name="stage">
                        <option value="New">New</option>
                        <option value="Contacted">Contacted</option>
                        <option value="Meeting">Meeting</option>
                        <option value="Pilot">Pilot</option>
                        <option value="Installed">Installed</option>
                        <option value="Lost">Lost</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="lead-notes">Notes</label>
                    <textarea id="lead-notes" name="notes" rows="4"></textarea>
                </div>
            </form>
        </div>
        
        <div class="modal-footer">
            <button type="button" class="btn-secondary" id="cancel-lead">Cancel</button>
            <button type="button" class="btn-primary" id="save-lead">Save Lead</button>
        </div>
    </div>
</div>
```

## Meeting Mode Components

### Meeting Mode Interface

#### HTML Structure
```html
<div class="meeting-mode" id="meeting-mode">
    <div class="meeting-header">
        <div class="venue-info">
            <h2 id="meeting-venue-name">Meeting Mode</h2>
            <div class="venue-details">
                <span id="meeting-venue-type"></span>
                <span id="meeting-venue-location"></span>
                <span id="meeting-venue-traffic"></span>
            </div>
        </div>
        <div class="meeting-timer">
            <div class="timer-display" id="meeting-timer">00:00</div>
            <button id="timer-toggle" class="btn-small">Start</button>
        </div>
    </div>
    
    <div class="meeting-content">
        <div class="meeting-sidebar">
            <div class="talk-track">
                <h3>Talk Track</h3>
                <div class="talk-track-steps">
                    <div class="step" data-step="1">
                        <div class="step-number">1</div>
                        <div class="step-content">
                            <h4>Introduction & What Essentia Is</h4>
                            <p>Introduce yourself and explain Essentia's premium fragrance sampling concept.</p>
                        </div>
                    </div>
                    <div class="step" data-step="2">
                        <div class="step-number">2</div>
                        <div class="step-content">
                            <h4>What Guests Get</h4>
                            <p>Premium fragrances, personalized experience, contactless sampling.</p>
                        </div>
                    </div>
                    <div class="step" data-step="3">
                        <div class="step-number">3</div>
                        <div class="step-content">
                            <h4>What Venue Gets</h4>
                            <p>New revenue stream, enhanced guest experience, no upfront costs.</p>
                        </div>
                    </div>
                    <div class="step" data-step="4">
                        <div class="step-number">4</div>
                        <div class="step-content">
                            <h4>Quick Demo</h4>
                            <p>Show the machine, demonstrate the experience.</p>
                        </div>
                    </div>
                    <div class="step" data-step="5">
                        <div class="step-number">5</div>
                        <div class="step-content">
                            <h4>Discovery Questions</h4>
                            <p>Learn about their venue, foot traffic, demographics.</p>
                        </div>
                    </div>
                    <div class="step" data-step="6">
                        <div class="step-number">6</div>
                        <div class="step-content">
                            <h4>ROI Calculation</h4>
                            <p>Show potential revenue based on their traffic.</p>
                        </div>
                    </div>
                    <div class="step" data-step="7">
                        <div class="step-number">7</div>
                        <div class="step-content">
                            <h4>Walk the Floor</h4>
                            <p>Identify optimal placement location.</p>
                        </div>
                    </div>
                    <div class="step" data-step="8">
                        <div class="step-number">8</div>
                        <div class="step-content">
                            <h4>Close on Pilot</h4>
                            <p>Present 30-day pilot agreement.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="meeting-main">
            <div class="meeting-tabs">
                <button class="tab-btn active" data-tab="discovery">Discovery</button>
                <button class="tab-btn" data-tab="roi">ROI Calculator</button>
                <button class="tab-btn" data-tab="location">Location</button>
                <button class="tab-btn" data-tab="notes">Notes</button>
            </div>
            
            <div class="tab-content active" id="discovery-tab">
                <h3>Discovery Questions</h3>
                <form id="discovery-form">
                    <div class="question-group">
                        <label>What's your average daily foot traffic?</label>
                        <input type="text" name="foot_traffic" placeholder="e.g., 25,000 daily">
                        <button type="button" class="btn-small" onclick="roiCalculator.updateFootTraffic(this.value)">Update ROI</button>
                    </div>
                    
                    <div class="question-group">
                        <label>What are your peak hours?</label>
                        <input type="text" name="peak_hours" placeholder="e.g., 12-2pm, 6-8pm">
                    </div>
                    
                    <div class="question-group">
                        <label>What's your primary demographic?</label>
                        <input type="text" name="demographic" placeholder="e.g., 25-45 professionals">
                    </div>
                    
                    <div class="question-group">
                        <label>Do you have any competitors offering fragrance sampling?</label>
                        <input type="text" name="competitors" placeholder="e.g., None, or list competitors">
                    </div>
                    
                    <div class="question-group">
                        <label>What are your main concerns about this opportunity?</label>
                        <textarea name="concerns" rows="3" placeholder="Space, installation, maintenance, etc."></textarea>
                    </div>
                    
                    <div class="question-group">
                        <label>Who else needs to be involved in this decision?</label>
                        <input type="text" name="decision_makers" placeholder="e.g., Operations manager, Marketing director">
                    </div>
                </form>
            </div>
            
            <div class="tab-content" id="roi-tab">
                <h3>ROI Calculator</h3>
                <div class="roi-calculator">
                    <div class="roi-inputs">
                        <div class="input-group">
                            <label>Daily Foot Traffic: <span id="roi-foot-traffic">10,000</span></label>
                            <input type="range" id="foot-traffic-slider" min="1000" max="100000" value="10000" step="1000">
                        </div>
                        
                        <div class="input-group">
                            <label>Conversion Rate: <span id="roi-conversion">1.5%</span></label>
                            <input type="range" id="conversion-slider" min="0.5" max="5" step="0.1" value="1.5">
                        </div>
                        
                        <div class="input-group">
                            <label>Average Purchase Price: $<span id="roi-price">30</span></label>
                            <input type="range" id="price-slider" min="20" max="50" value="30">
                        </div>
                        
                        <div class="input-group">
                            <label>Venue Share: <span id="roi-share">50%</span></label>
                            <input type="range" id="share-slider" min="30" max="70" step="5" value="50">
                        </div>
                    </div>
                    
                    <div class="roi-results">
                        <div class="result-card">
                            <h4>Daily Potential</h4>
                            <div class="result-value" id="daily-potential">$450</div>
                        </div>
                        <div class="result-card">
                            <h4>Monthly Revenue</h4>
                            <div class="result-value" id="monthly-revenue">$13,500</div>
                        </div>
                        <div class="result-card">
                            <h4>Venue Share</h4>
                            <div class="result-value" id="venue-share">$6,750</div>
                        </div>
                        <div class="result-card">
                            <h4>Annual Potential</h4>
                            <div class="result-value" id="annual-revenue">$81,000</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="tab-content" id="location-tab">
                <h3>Location Details</h3>
                <form id="location-form">
                    <div class="form-group">
                        <label>Proposed Location Description</label>
                        <textarea name="proposed_location" rows="3" required placeholder="Describe the exact location for the machine..."></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Outlet Distance (feet)</label>
                            <input type="number" name="outlet_distance" min="1" max="100" required>
                        </div>
                        <div class="form-group">
                            <label>Walkway Width (feet)</label>
                            <input type="number" name="walkway_width" min="3" max="20" step="0.1" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Location Photo</label>
                        <input type="file" name="location_photo" accept="image/*" capture="environment">
                        <div class="photo-preview" id="photo-preview"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Additional Notes</label>
                        <textarea name="location_notes" rows="2" placeholder="Any additional location considerations..."></textarea>
                    </div>
                </form>
            </div>
            
            <div class="tab-content" id="notes-tab">
                <h3>Meeting Notes</h3>
                <form id="notes-form">
                    <div class="form-group">
                        <label>Meeting Attendees</label>
                        <input type="text" name="attendees" placeholder="List all attendees and their titles">
                    </div>
                    
                    <div class="form-group">
                        <label>Key Discussion Points</label>
                        <textarea name="discussion_points" rows="4" placeholder="Main topics discussed during the meeting..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Objections Raised</label>
                        <textarea name="objections" rows="3" placeholder="Any concerns or objections mentioned..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Next Steps</label>
                        <textarea name="next_steps" rows="3" placeholder="Agreed upon next steps and timeline..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Meeting Outcome</label>
                        <select name="outcome">
                            <option value="positive">Very Positive - Ready for pilot</option>
                            <option value="neutral">Neutral - Need follow-up</option>
                            <option value="negative">Negative - Not interested</option>
                            <option value="pending">Pending - Waiting for decision</option>
                        </select>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="meeting-footer">
        <div class="meeting-actions">
            <button id="save-meeting" class="btn-secondary">Save Progress</button>
            <button id="send-pilot-pack" class="btn-primary">Send Pilot Pack</button>
            <button id="schedule-follow-up" class="btn-secondary">Schedule Follow-up</button>
        </div>
        <div class="meeting-progress">
            <div class="progress-bar">
                <div class="progress-fill" id="meeting-progress" style="width: 0%"></div>
            </div>
            <span class="progress-text">Meeting Progress: <span id="progress-percent">0%</span></span>
        </div>
    </div>
</div>
```

#### JavaScript Implementation
```javascript
class MeetingMode {
    constructor(venueId) {
        this.venueId = venueId;
        this.startTime = null;
        this.elapsedTime = 0;
        this.timerInterval = null;
        this.currentStep = 1;
        this.meetingData = {
            discovery: {},
            roi: {},
            location: {},
            notes: {}
        };
        
        this.initializeMeeting();
        this.setupEventListeners();
    }
    
    async initializeMeeting() {
        // Load venue data
        await this.loadVenueData();
        
        // Initialize ROI calculator
        this.initializeROICalculator();
        
        // Initialize timer
        this.initializeTimer();
        
        // Initialize tabs
        this.initializeTabs();
    }
    
    async loadVenueData() {
        try {
            const response = await fetch(`/api/leads.php?id=${this.venueId}`);
            const data = await response.json();
            
            if (data.success) {
                this.venue = data.data;
                this.populateVenueInfo();
            }
        } catch (error) {
            console.error('Failed to load venue data:', error);
        }
    }
    
    populateVenueInfo() {
        document.getElementById('meeting-venue-name').textContent = this.venue.name;
        document.getElementById('meeting-venue-type').textContent = this.venue.type;
        document.getElementById('meeting-venue-location').textContent = `${this.venue.city}, ${this.venue.state}`;
        document.getElementById('meeting-venue-traffic').textContent = 
            this.venue.foot_traffic_estimate ? `${this.formatNumber(this.venue.foot_traffic_estimate)} daily` : 'Unknown';
    }
    
    setupEventListeners() {
        // Tab switching
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.switchTab(e.target.dataset.tab);
            });
        });
        
        // ROI calculator sliders
        document.getElementById('foot-traffic-slider').addEventListener('input', (e) => {
            this.updateROIDisplay();
        });
        
        document.getElementById('conversion-slider').addEventListener('input', (e) => {
            this.updateROIDisplay();
        });
        
        document.getElementById('price-slider').addEventListener('input', (e) => {
            this.updateROIDisplay();
        });
        
        document.getElementById('share-slider').addEventListener('input', (e) => {
            this.updateROIDisplay();
        });
        
        // Timer toggle
        document.getElementById('timer-toggle').addEventListener('click', () => {
            this.toggleTimer();
        });
        
        // Save meeting
        document.getElementById('save-meeting').addEventListener('click', () => {
            this.saveMeetingProgress();
        });
        
        // Send pilot pack
        document.getElementById('send-pilot-pack').addEventListener('click', () => {
            this.sendPilotPack();
        });
        
        // Schedule follow-up
        document.getElementById('schedule-follow-up').addEventListener('click', () => {
            this.scheduleFollowUp();
        });
        
        // Photo upload
        document.querySelector('input[name="location_photo"]').addEventListener('change', (e) => {
            this.handlePhotoUpload(e.target.files[0]);
        });
    }
    
    initializeROICalculator() {
        // Set initial values from venue data if available
        if (this.venue.foot_traffic_estimate) {
            document.getElementById('foot-traffic-slider').value = this.venue.foot_traffic_estimate;
        }
        this.updateROIDisplay();
    }
    
    updateROIDisplay() {
        const footTraffic = parseInt(document.getElementById('foot-traffic-slider').value);
        const conversionRate = parseFloat(document.getElementById('conversion-slider').value);
        const avgPrice = parseFloat(document.getElementById('price-slider').value);
        const venueShare = parseFloat(document.getElementById('share-slider').value);
        
        // Update display values
        document.getElementById('roi-foot-traffic').textContent = this.formatNumber(footTraffic);
        document.getElementById('roi-conversion').textContent = `${conversionRate}%`;
        document.getElementById('roi-price').textContent = avgPrice;
        document.getElementById('roi-share').textContent = `${venueShare}%`;
        
        // Calculate results
        const dailyPurchases = footTraffic * (conversionRate / 100);
        const dailyRevenue = dailyPurchases * avgPrice;
        const venueDailyShare = dailyRevenue * (venueShare / 100);
        const monthlyRevenue = dailyRevenue * 30;
        const venueMonthlyShare = venueDailyShare * 30;
        const annualRevenue = venueDailyShare * 365;
        
        // Update result displays
        document.getElementById('daily-potential').textContent = `$${this.formatNumber(Math.round(dailyRevenue))}`;
        document.getElementById('monthly-revenue').textContent = `$${this.formatNumber(Math.round(monthlyRevenue))}`;
        document.getElementById('venue-share').textContent = `$${this.formatNumber(Math.round(venueMonthlyShare))}`;
        document.getElementById('annual-revenue').textContent = `$${this.formatNumber(Math.round(annualRevenue))}`;
        
        // Store ROI data
        this.meetingData.roi = {
            foot_traffic: footTraffic,
            conversion_rate: conversionRate,
            avg_price: avgPrice,
            venue_share: venueShare,
            daily_revenue: dailyRevenue,
            monthly_revenue: monthlyRevenue,
            venue_monthly_share: venueMonthlyShare,
            annual_revenue: annualRevenue
        };
    }
    
    initializeTimer() {
        this.startTime = new Date();
    }
    
    toggleTimer() {
        const toggleBtn = document.getElementById('timer-toggle');
        
        if (this.timerInterval) {
            // Stop timer
            clearInterval(this.timerInterval);
            this.timerInterval = null;
            toggleBtn.textContent = 'Start';
            toggleBtn.classList.remove('active');
        } else {
            // Start timer
            this.startTime = new Date();
            this.timerInterval = setInterval(() => {
                this.updateTimer();
            }, 1000);
            toggleBtn.textContent = 'Stop';
            toggleBtn.classList.add('active');
        }
    }
    
    updateTimer() {
        const now = new Date();
        const elapsed = Math.floor((now - this.startTime) / 1000);
        const minutes = Math.floor(elapsed / 60);
        const seconds = elapsed % 60;
        
        document.getElementById('meeting-timer').textContent = 
            `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
    }
    
    initializeTabs() {
        this.switchTab('discovery');
    }
    
    switchTab(tabName) {
        // Update tab buttons
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        document.querySelector(`[data-tab="${tabName}"]`).classList.add('active');
        
        // Update tab content
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.remove('active');
        });
        document.getElementById(`${tabName}-tab`).classList.add('active');
        
        // Update progress
        this.updateProgress();
    }
    
    updateProgress() {
        const completedSections = this.getCompletedSections();
        const totalSections = 4; // discovery, roi, location, notes
        const progress = (completedSections / totalSections) * 100;
        
        document.getElementById('meeting-progress').style.width = `${progress}%`;
        document.getElementById('progress-percent').textContent = `${Math.round(progress)}%`;
    }
    
    getCompletedSections() {
        let completed = 0;
        
        // Check discovery form
        const discoveryForm = document.getElementById('discovery-form');
        if (discoveryForm && this.isFormComplete(discoveryForm)) completed++;
        
        // Check ROI calculator
        if (this.meetingData.roi && Object.keys(this.meetingData.roi).length > 0) completed++;
        
        // Check location form
        const locationForm = document.getElementById('location-form');
        if (locationForm && this.isFormComplete(locationForm)) completed++;
        
        // Check notes form
        const notesForm = document.getElementById('notes-form');
        if (notesForm && notesForm.querySelector('textarea').value.trim()) completed++;
        
        return completed;
    }
    
    isFormComplete(form) {
        const requiredFields = form.querySelectorAll('[required]');
        let completed = 0;
        
        requiredFields.forEach(field => {
            if (field.value.trim()) completed++;
        });
        
        return completed === requiredFields.length;
    }
    
    handlePhotoUpload(file) {
        if (file) {
            const reader = new FileReader();
            reader.onload = (e) => {
                const preview = document.getElementById('photo-preview');
                preview.innerHTML = `
                    <img src="${e.target.result}" alt="Location photo" style="max-width: 300px; max-height: 200px;">
                    <p>${file.name}</p>
                `;
            };
            reader.readAsDataURL(file);
        }
    }
    
    async saveMeetingProgress() {
        // Collect all form data
        this.collectMeetingData();
        
        try {
            const response = await fetch('/api/meetings.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    venue_id: this.venueId,
                    meeting_data: this.meetingData,
                    duration_minutes: this.getMeetingDuration(),
                    status: 'in_progress'
                })
            });
            
            const data = await response.json();
            if (data.success) {
                this.showSuccess('Meeting progress saved');
            }
        } catch (error) {
            console.error('Failed to save meeting:', error);
            this.showError('Failed to save meeting progress');
        }
    }
    
    collectMeetingData() {
        // Discovery data
        const discoveryForm = document.getElementById('discovery-form');
        if (discoveryForm) {
            const formData = new FormData(discoveryForm);
            this.meetingData.discovery = Object.fromEntries(formData.entries());
        }
        
        // Location data
        const locationForm = document.getElementById('location-form');
        if (locationForm) {
            const formData = new FormData(locationForm);
            this.meetingData.location = Object.fromEntries(formData.entries());
        }
        
        // Notes data
        const notesForm = document.getElementById('notes-form');
        if (notesForm) {
            const formData = new FormData(notesForm);
            this.meetingData.notes = Object.fromEntries(formData.entries());
        }
    }
    
    getMeetingDuration() {
        if (this.startTime) {
            return Math.floor((new Date() - this.startTime) / 1000 / 60);
        }
        return 0;
    }
    
    async sendPilotPack() {
        // Collect final meeting data
        this.collectMeetingData();
        
        try {
            const response = await fetch('/api/documents.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    venue_id: this.venueId,
                    action: 'send_pilot_pack',
                    meeting_data: this.meetingData
                })
            });
            
            const data = await response.json();
            if (data.success) {
                this.showSuccess('Pilot pack sent successfully');
                
                // Update venue stage to "Pilot"
                await this.updateVenueStage('Pilot');
            }
        } catch (error) {
            console.error('Failed to send pilot pack:', error);
            this.showError('Failed to send pilot pack');
        }
    }
    
    async scheduleFollowUp() {
        const followUpDate = prompt('Enter follow-up date (YYYY-MM-DD):');
        if (!followUpDate) return;
        
        try {
            const response = await fetch('/api/tasks.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    venue_id: this.venueId,
                    title: 'Follow up on meeting',
                    description: 'Follow up on meeting discussion and pilot agreement',
                    due_date: followUpDate
                })
            });
            
            const data = await response.json();
            if (data.success) {
                this.showSuccess('Follow-up scheduled successfully');
            }
        } catch (error) {
            console.error('Failed to schedule follow-up:', error);
            this.showError('Failed to schedule follow-up');
        }
    }
    
    async updateVenueStage(stage) {
        try {
            const response = await fetch(`/api/leads.php?id=${this.venueId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ stage })
            });
            
            const data = await response.json();
            if (data.success) {
                console.log('Venue stage updated to:', stage);
            }
        } catch (error) {
            console.error('Failed to update venue stage:', error);
        }
    }
    
    formatNumber(num) {
        return new Intl.NumberFormat().format(num);
    }
    
    showSuccess(message) {
        // Implement success notification
        console.log('Success:', message);
    }
    
    showError(message) {
        // Implement error notification
        console.error('Error:', message);
    }
}

// Initialize meeting mode when page loads
document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const venueId = urlParams.get('venue_id');
    
    if (venueId) {
        window.meetingMode = new MeetingMode(venueId);
    }
});
```

This comprehensive component guide provides detailed implementation instructions for all Essential CRM frontend components, including proper HTML structure, CSS styling considerations, and complete JavaScript functionality.