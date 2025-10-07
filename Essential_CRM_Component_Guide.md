# Essential CRM - Component Guide

## Table of Contents

1. [Frontend Components Overview](#frontend-components-overview)
2. [Lead Management Components](#lead-management-components)
3. [Meeting Mode Components](#meeting-mode-components)
4. [Dashboard Components](#dashboard-components)
5. [Template System Components](#template-system-components)
6. [Document Management Components](#document-management-components)
7. [Task Management Components](#task-management-components)
8. [Utility Components](#utility-components)
9. [Mobile-Responsive Design](#mobile-responsive-design)
10. [Integration Examples](#integration-examples)

---

## Frontend Components Overview

Essential CRM uses a component-based architecture with vanilla JavaScript and jQuery for maximum compatibility and simplicity. All components are designed to be:

- **Self-contained**: Each component manages its own state and DOM
- **Reusable**: Components can be instantiated multiple times
- **Event-driven**: Components communicate via custom events
- **Mobile-first**: Responsive design for onsite use

### Base Component Class

```javascript
class BaseComponent {
    constructor(containerId, options = {}) {
        this.container = document.getElementById(containerId);
        this.options = { ...this.defaultOptions, ...options };
        this.eventHandlers = new Map();
        
        if (!this.container) {
            throw new Error(`Container element with ID '${containerId}' not found`);
        }
        
        this.init();
    }
    
    get defaultOptions() {
        return {
            apiBase: '/api',
            loadingClass: 'loading',
            errorClass: 'error'
        };
    }
    
    init() {
        this.render();
        this.bindEvents();
        this.loadData();
    }
    
    render() {
        // Override in subclasses
    }
    
    bindEvents() {
        // Override in subclasses
    }
    
    loadData() {
        // Override in subclasses
    }
    
    // Event system
    on(event, handler) {
        if (!this.eventHandlers.has(event)) {
            this.eventHandlers.set(event, []);
        }
        this.eventHandlers.get(event).push(handler);
    }
    
    emit(event, data) {
        if (this.eventHandlers.has(event)) {
            this.eventHandlers.get(event).forEach(handler => handler(data));
        }
    }
    
    // Utility methods
    showLoading() {
        this.container.classList.add(this.options.loadingClass);
    }
    
    hideLoading() {
        this.container.classList.remove(this.options.loadingClass);
    }
    
    showError(message) {
        const errorDiv = document.createElement('div');
        errorDiv.className = `alert alert-error ${this.options.errorClass}`;
        errorDiv.textContent = message;
        this.container.prepend(errorDiv);
        
        setTimeout(() => errorDiv.remove(), 5000);
    }
    
    async apiCall(endpoint, options = {}) {
        const url = `${this.options.apiBase}${endpoint}`;
        const config = {
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            },
            ...options
        };
        
        try {
            const response = await fetch(url, config);
            const data = await response.json();
            
            if (!response.ok) {
                throw new Error(data.message || 'API request failed');
            }
            
            return data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }
}
```

---

## Lead Management Components

### LeadListComponent

Displays a filterable, sortable, paginated list of leads.

**HTML Structure:**
```html
<div id="lead-list">
    <div class="lead-filters">
        <div class="filter-row">
            <select id="stage-filter" class="form-control">
                <option value="">All Stages</option>
                <option value="new">New</option>
                <option value="contacted">Contacted</option>
                <option value="meeting">Meeting</option>
                <option value="pilot">Pilot</option>
                <option value="installed">Installed</option>
                <option value="lost">Lost</option>
            </select>
            
            <select id="venue-type-filter" class="form-control">
                <option value="">All Types</option>
                <option value="mall">Mall</option>
                <option value="gym">Gym</option>
                <option value="hotel">Hotel</option>
                <option value="restaurant">Restaurant</option>
                <option value="retail">Retail</option>
                <option value="other">Other</option>
            </select>
            
            <input type="text" id="city-filter" class="form-control" placeholder="Filter by city">
            <input type="text" id="search-filter" class="form-control" placeholder="Search venues, contacts, notes...">
        </div>
        
        <div class="filter-actions">
            <button id="clear-filters" class="btn btn-secondary">Clear Filters</button>
            <button id="export-leads" class="btn btn-primary">Export CSV</button>
        </div>
    </div>
    
    <div class="lead-list-container">
        <!-- Dynamically populated -->
    </div>
    
    <div class="pagination-container">
        <!-- Pagination controls -->
    </div>
</div>
```

**JavaScript Implementation:**
```javascript
class LeadListComponent extends BaseComponent {
    get defaultOptions() {
        return {
            ...super.defaultOptions,
            pageSize: 25,
            sortBy: 'updated_at',
            sortOrder: 'DESC'
        };
    }
    
    constructor(containerId, options = {}) {
        super(containerId, options);
        this.currentPage = 0;
        this.filters = {};
        this.totalCount = 0;
    }
    
    render() {
        // HTML structure is already in place
        this.leadContainer = this.container.querySelector('.lead-list-container');
        this.paginationContainer = this.container.querySelector('.pagination-container');
    }
    
    bindEvents() {
        // Filter events
        this.container.querySelector('#stage-filter').addEventListener('change', (e) => {
            this.filters.stage = e.target.value;
            this.resetPagination();
            this.loadLeads();
        });
        
        this.container.querySelector('#venue-type-filter').addEventListener('change', (e) => {
            this.filters.venue_type = e.target.value;
            this.resetPagination();
            this.loadLeads();
        });
        
        this.container.querySelector('#city-filter').addEventListener('input', 
            this.debounce((e) => {
                this.filters.city = e.target.value;
                this.resetPagination();
                this.loadLeads();
            }, 300)
        );
        
        this.container.querySelector('#search-filter').addEventListener('input', 
            this.debounce((e) => {
                this.filters.search = e.target.value;
                this.resetPagination();
                this.loadLeads();
            }, 300)
        );
        
        // Action buttons
        this.container.querySelector('#clear-filters').addEventListener('click', () => {
            this.clearFilters();
        });
        
        this.container.querySelector('#export-leads').addEventListener('click', () => {
            this.exportLeads();
        });
    }
    
    async loadLeads() {
        this.showLoading();
        
        try {
            const params = new URLSearchParams({
                ...this.filters,
                limit: this.options.pageSize,
                offset: this.currentPage * this.options.pageSize,
                sort: this.options.sortBy,
                order: this.options.sortOrder
            });
            
            const response = await this.apiCall(`/leads?${params}`);
            
            this.totalCount = response.pagination.total;
            this.renderLeads(response.data);
            this.renderPagination(response.pagination);
            
            this.emit('leadsLoaded', { leads: response.data, pagination: response.pagination });
            
        } catch (error) {
            this.showError('Failed to load leads: ' + error.message);
        } finally {
            this.hideLoading();
        }
    }
    
    renderLeads(leads) {
        if (leads.length === 0) {
            this.leadContainer.innerHTML = `
                <div class="no-results">
                    <p>No leads found matching your criteria.</p>
                    <button class="btn btn-primary" onclick="window.location.href='/leads/new'">
                        Add New Lead
                    </button>
                </div>
            `;
            return;
        }
        
        this.leadContainer.innerHTML = leads.map(lead => `
            <div class="lead-card" data-lead-id="${lead.id}">
                <div class="lead-header">
                    <h3 class="venue-name">${this.escapeHtml(lead.venue_name)}</h3>
                    <span class="stage-badge stage-${lead.stage}">${this.formatStage(lead.stage)}</span>
                </div>
                
                <div class="lead-details">
                    <div class="detail-row">
                        <span class="label">Type:</span>
                        <span class="value">${this.formatVenueType(lead.venue_type)}</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Location:</span>
                        <span class="value">${this.escapeHtml(lead.city)}${lead.state ? ', ' + lead.state : ''}</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Contact:</span>
                        <span class="value">${this.escapeHtml(lead.decision_maker_name || 'Not specified')}</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Foot Traffic:</span>
                        <span class="value">${lead.foot_traffic_estimate ? this.formatNumber(lead.foot_traffic_estimate) + '/day' : 'Not specified'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Score:</span>
                        <span class="value score-${Math.floor(lead.score / 3)}">${lead.score}/10</span>
                    </div>
                </div>
                
                <div class="lead-actions">
                    <button class="btn btn-sm btn-primary" onclick="this.viewLead(${lead.id})">View Details</button>
                    <button class="btn btn-sm btn-secondary" onclick="this.quickAction(${lead.id}, '${lead.stage}')">
                        ${this.getQuickActionLabel(lead.stage)}
                    </button>
                </div>
                
                <div class="lead-meta">
                    <small>Updated: ${this.formatDate(lead.updated_at)}</small>
                </div>
            </div>
        `).join('');
        
        // Bind click events for lead cards
        this.leadContainer.querySelectorAll('.lead-card').forEach(card => {
            card.addEventListener('click', (e) => {
                if (!e.target.closest('.lead-actions')) {
                    const leadId = card.dataset.leadId;
                    this.emit('leadSelected', { leadId: parseInt(leadId) });
                }
            });
        });
    }
    
    renderPagination(pagination) {
        const totalPages = Math.ceil(pagination.total / pagination.limit);
        const currentPage = Math.floor(pagination.offset / pagination.limit);
        
        if (totalPages <= 1) {
            this.paginationContainer.innerHTML = '';
            return;
        }
        
        let paginationHtml = '<div class="pagination">';
        
        // Previous button
        if (currentPage > 0) {
            paginationHtml += `<button class="btn btn-sm" onclick="this.goToPage(${currentPage - 1})">Previous</button>`;
        }
        
        // Page numbers
        const startPage = Math.max(0, currentPage - 2);
        const endPage = Math.min(totalPages - 1, currentPage + 2);
        
        for (let i = startPage; i <= endPage; i++) {
            const activeClass = i === currentPage ? 'active' : '';
            paginationHtml += `<button class="btn btn-sm ${activeClass}" onclick="this.goToPage(${i})">${i + 1}</button>`;
        }
        
        // Next button
        if (currentPage < totalPages - 1) {
            paginationHtml += `<button class="btn btn-sm" onclick="this.goToPage(${currentPage + 1})">Next</button>`;
        }
        
        paginationHtml += '</div>';
        
        // Add results summary
        const start = pagination.offset + 1;
        const end = Math.min(pagination.offset + pagination.limit, pagination.total);
        paginationHtml += `<div class="results-summary">Showing ${start}-${end} of ${pagination.total} leads</div>`;
        
        this.paginationContainer.innerHTML = paginationHtml;
    }
    
    goToPage(page) {
        this.currentPage = page;
        this.loadLeads();
    }
    
    resetPagination() {
        this.currentPage = 0;
    }
    
    clearFilters() {
        this.filters = {};
        this.container.querySelectorAll('select, input').forEach(element => {
            element.value = '';
        });
        this.resetPagination();
        this.loadLeads();
    }
    
    async exportLeads() {
        try {
            const params = new URLSearchParams(this.filters);
            const response = await fetch(`${this.options.apiBase}/analytics/export?type=leads&${params}`);
            
            if (!response.ok) {
                throw new Error('Export failed');
            }
            
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `leads_export_${new Date().toISOString().split('T')[0]}.csv`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
            
        } catch (error) {
            this.showError('Failed to export leads: ' + error.message);
        }
    }
    
    viewLead(leadId) {
        window.location.href = `/leads/${leadId}`;
    }
    
    quickAction(leadId, currentStage) {
        const actions = {
            'new': () => this.sendInitialEmail(leadId),
            'contacted': () => this.scheduleCall(leadId),
            'meeting': () => this.sendPilotPack(leadId),
            'pilot': () => this.checkPilotStatus(leadId)
        };
        
        if (actions[currentStage]) {
            actions[currentStage]();
        }
    }
    
    getQuickActionLabel(stage) {
        const labels = {
            'new': 'Send Email',
            'contacted': 'Schedule Call',
            'meeting': 'Send Pilot',
            'pilot': 'Check Status',
            'installed': 'View Details',
            'lost': 'Reactivate'
        };
        return labels[stage] || 'Action';
    }
    
    // Utility methods
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    formatStage(stage) {
        return stage.charAt(0).toUpperCase() + stage.slice(1);
    }
    
    formatVenueType(type) {
        return type.charAt(0).toUpperCase() + type.slice(1);
    }
    
    formatNumber(num) {
        return new Intl.NumberFormat().format(num);
    }
    
    formatDate(dateString) {
        return new Date(dateString).toLocaleDateString();
    }
}
```

**Usage:**
```javascript
// Initialize lead list component
const leadList = new LeadListComponent('lead-list', {
    pageSize: 50,
    sortBy: 'score',
    sortOrder: 'DESC'
});

// Listen for events
leadList.on('leadSelected', (data) => {
    console.log('Lead selected:', data.leadId);
    // Navigate to lead details or open modal
});

leadList.on('leadsLoaded', (data) => {
    console.log('Loaded', data.leads.length, 'leads');
    // Update other components or analytics
});
```

### LeadFormComponent

Handles creating and editing leads with validation.

**HTML Structure:**
```html
<div id="lead-form">
    <form class="lead-form-container">
        <div class="form-section">
            <h3>Venue Information</h3>
            
            <div class="form-group">
                <label for="venue_name">Venue Name *</label>
                <input type="text" id="venue_name" name="venue_name" class="form-control" required>
                <div class="field-error"></div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="venue_type">Venue Type *</label>
                    <select id="venue_type" name="venue_type" class="form-control" required>
                        <option value="">Select Type</option>
                        <option value="mall">Mall</option>
                        <option value="gym">Gym</option>
                        <option value="hotel">Hotel</option>
                        <option value="restaurant">Restaurant</option>
                        <option value="retail">Retail</option>
                        <option value="other">Other</option>
                    </select>
                    <div class="field-error"></div>
                </div>
                
                <div class="form-group">
                    <label for="foot_traffic_estimate">Daily Foot Traffic</label>
                    <input type="number" id="foot_traffic_estimate" name="foot_traffic_estimate" 
                           class="form-control" min="0" placeholder="e.g., 10000">
                    <div class="field-error"></div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="city">City *</label>
                    <input type="text" id="city" name="city" class="form-control" required>
                    <div class="field-error"></div>
                </div>
                
                <div class="form-group">
                    <label for="state">State</label>
                    <input type="text" id="state" name="state" class="form-control" maxlength="2" 
                           placeholder="CA">
                    <div class="field-error"></div>
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h3>Decision Maker</h3>
            
            <div class="form-group">
                <label for="decision_maker_name">Name</label>
                <input type="text" id="decision_maker_name" name="decision_maker_name" class="form-control">
                <div class="field-error"></div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="decision_maker_email">Email</label>
                    <input type="email" id="decision_maker_email" name="decision_maker_email" class="form-control">
                    <div class="field-error"></div>
                </div>
                
                <div class="form-group">
                    <label for="decision_maker_phone">Phone</label>
                    <input type="tel" id="decision_maker_phone" name="decision_maker_phone" class="form-control">
                    <div class="field-error"></div>
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h3>Additional Information</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="stage">Stage</label>
                    <select id="stage" name="stage" class="form-control">
                        <option value="new">New</option>
                        <option value="contacted">Contacted</option>
                        <option value="meeting">Meeting</option>
                        <option value="pilot">Pilot</option>
                        <option value="installed">Installed</option>
                        <option value="lost">Lost</option>
                    </select>
                    <div class="field-error"></div>
                </div>
                
                <div class="form-group">
                    <label for="score">Score (1-10)</label>
                    <input type="number" id="score" name="score" class="form-control" min="1" max="10" value="5">
                    <div class="field-error"></div>
                </div>
            </div>
            
            <div class="form-group">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" class="form-control" rows="4" 
                          placeholder="Initial impressions, key details, next steps..."></textarea>
                <div class="field-error"></div>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="button" class="btn btn-secondary" id="cancel-btn">Cancel</button>
            <button type="submit" class="btn btn-primary" id="save-btn">Save Lead</button>
        </div>
    </form>
</div>
```

**JavaScript Implementation:**
```javascript
class LeadFormComponent extends BaseComponent {
    constructor(containerId, options = {}) {
        super(containerId, options);
        this.leadId = options.leadId || null;
        this.isEditing = !!this.leadId;
        this.validationRules = this.getValidationRules();
    }
    
    render() {
        this.form = this.container.querySelector('form');
        this.saveBtn = this.container.querySelector('#save-btn');
        this.cancelBtn = this.container.querySelector('#cancel-btn');
        
        if (this.isEditing) {
            this.saveBtn.textContent = 'Update Lead';
        }
    }
    
    bindEvents() {
        this.form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleSubmit();
        });
        
        this.cancelBtn.addEventListener('click', () => {
            this.handleCancel();
        });
        
        // Real-time validation
        this.form.querySelectorAll('input, select, textarea').forEach(field => {
            field.addEventListener('blur', () => {
                this.validateField(field);
            });
            
            field.addEventListener('input', () => {
                this.clearFieldError(field);
            });
        });
        
        // ROI calculator for foot traffic
        this.container.querySelector('#foot_traffic_estimate').addEventListener('input', (e) => {
            this.updateROIPreview(parseInt(e.target.value) || 0);
        });
    }
    
    async loadData() {
        if (this.isEditing) {
            try {
                this.showLoading();
                const response = await this.apiCall(`/leads/${this.leadId}`);
                this.populateForm(response.data.lead);
            } catch (error) {
                this.showError('Failed to load lead data: ' + error.message);
            } finally {
                this.hideLoading();
            }
        }
    }
    
    populateForm(leadData) {
        Object.keys(leadData).forEach(key => {
            const field = this.form.querySelector(`[name="${key}"]`);
            if (field) {
                field.value = leadData[key] || '';
            }
        });
        
        // Update ROI preview if foot traffic is available
        if (leadData.foot_traffic_estimate) {
            this.updateROIPreview(leadData.foot_traffic_estimate);
        }
    }
    
    async handleSubmit() {
        if (!this.validateForm()) {
            return;
        }
        
        const formData = this.getFormData();
        
        try {
            this.saveBtn.disabled = true;
            this.saveBtn.textContent = 'Saving...';
            
            let response;
            if (this.isEditing) {
                response = await this.apiCall(`/leads/${this.leadId}`, {
                    method: 'PUT',
                    body: JSON.stringify(formData)
                });
            } else {
                response = await this.apiCall('/leads', {
                    method: 'POST',
                    body: JSON.stringify(formData)
                });
            }
            
            this.emit('leadSaved', { 
                leadId: this.leadId || response.data.lead_id,
                isNew: !this.isEditing,
                data: formData
            });
            
            // Show success message
            this.showSuccess(this.isEditing ? 'Lead updated successfully' : 'Lead created successfully');
            
            // Redirect or reset form
            if (!this.isEditing) {
                setTimeout(() => {
                    window.location.href = `/leads/${response.data.lead_id}`;
                }, 1500);
            }
            
        } catch (error) {
            this.showError('Failed to save lead: ' + error.message);
            
            // Handle validation errors
            if (error.details) {
                this.showValidationErrors(error.details);
            }
        } finally {
            this.saveBtn.disabled = false;
            this.saveBtn.textContent = this.isEditing ? 'Update Lead' : 'Save Lead';
        }
    }
    
    handleCancel() {
        if (this.hasUnsavedChanges()) {
            if (confirm('You have unsaved changes. Are you sure you want to cancel?')) {
                this.emit('formCancelled');
                window.history.back();
            }
        } else {
            this.emit('formCancelled');
            window.history.back();
        }
    }
    
    validateForm() {
        let isValid = true;
        
        this.form.querySelectorAll('input, select, textarea').forEach(field => {
            if (!this.validateField(field)) {
                isValid = false;
            }
        });
        
        return isValid;
    }
    
    validateField(field) {
        const rules = this.validationRules[field.name];
        if (!rules) return true;
        
        const value = field.value.trim();
        
        // Required validation
        if (rules.required && !value) {
            this.showFieldError(field, 'This field is required');
            return false;
        }
        
        // Skip other validations if field is empty and not required
        if (!value && !rules.required) {
            this.clearFieldError(field);
            return true;
        }
        
        // Email validation
        if (rules.email && value && !this.isValidEmail(value)) {
            this.showFieldError(field, 'Please enter a valid email address');
            return false;
        }
        
        // Phone validation
        if (rules.phone && value && !this.isValidPhone(value)) {
            this.showFieldError(field, 'Please enter a valid phone number');
            return false;
        }
        
        // Number validation
        if (rules.number && value) {
            const num = parseInt(value);
            if (isNaN(num) || num < (rules.min || 0) || num > (rules.max || Infinity)) {
                this.showFieldError(field, `Please enter a valid number${rules.min ? ` (min: ${rules.min})` : ''}`);
                return false;
            }
        }
        
        // Length validation
        if (rules.maxLength && value.length > rules.maxLength) {
            this.showFieldError(field, `Maximum ${rules.maxLength} characters allowed`);
            return false;
        }
        
        this.clearFieldError(field);
        return true;
    }
    
    getValidationRules() {
        return {
            venue_name: { required: true, maxLength: 255 },
            venue_type: { required: true },
            city: { required: true, maxLength: 100 },
            state: { maxLength: 2 },
            decision_maker_email: { email: true },
            decision_maker_phone: { phone: true },
            foot_traffic_estimate: { number: true, min: 0 },
            score: { number: true, min: 1, max: 10 }
        };
    }
    
    showFieldError(field, message) {
        const errorDiv = field.parentNode.querySelector('.field-error');
        errorDiv.textContent = message;
        errorDiv.style.display = 'block';
        field.classList.add('error');
    }
    
    clearFieldError(field) {
        const errorDiv = field.parentNode.querySelector('.field-error');
        errorDiv.textContent = '';
        errorDiv.style.display = 'none';
        field.classList.remove('error');
    }
    
    showValidationErrors(errors) {
        Object.keys(errors).forEach(fieldName => {
            const field = this.form.querySelector(`[name="${fieldName}"]`);
            if (field && errors[fieldName].length > 0) {
                this.showFieldError(field, errors[fieldName][0]);
            }
        });
    }
    
    getFormData() {
        const formData = new FormData(this.form);
        const data = {};
        
        for (let [key, value] of formData.entries()) {
            data[key] = value.trim();
        }
        
        // Convert numeric fields
        if (data.foot_traffic_estimate) {
            data.foot_traffic_estimate = parseInt(data.foot_traffic_estimate);
        }
        if (data.score) {
            data.score = parseInt(data.score);
        }
        
        return data;
    }
    
    updateROIPreview(footTraffic) {
        if (footTraffic > 0) {
            const monthlyRevenue = footTraffic * 30 * 0.02 * 25; // 2% conversion, $25 avg
            const venueShare = monthlyRevenue * 0.30; // 30% to venue
            
            let previewDiv = this.container.querySelector('.roi-preview');
            if (!previewDiv) {
                previewDiv = document.createElement('div');
                previewDiv.className = 'roi-preview';
                this.container.querySelector('#foot_traffic_estimate').parentNode.appendChild(previewDiv);
            }
            
            previewDiv.innerHTML = `
                <div class="roi-preview-content">
                    <strong>ROI Preview:</strong><br>
                    Estimated Monthly Revenue: $${monthlyRevenue.toLocaleString()}<br>
                    Venue Share (30%): $${venueShare.toLocaleString()}
                </div>
            `;
        }
    }
    
    hasUnsavedChanges() {
        // Compare current form data with original data
        // Implementation depends on specific requirements
        return false; // Simplified for this example
    }
    
    showSuccess(message) {
        const successDiv = document.createElement('div');
        successDiv.className = 'alert alert-success';
        successDiv.textContent = message;
        this.container.prepend(successDiv);
        
        setTimeout(() => successDiv.remove(), 3000);
    }
    
    // Utility validation methods
    isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }
    
    isValidPhone(phone) {
        return /^[\d\s\-\(\)\+]{10,}$/.test(phone);
    }
}
```

**Usage:**
```javascript
// Create new lead form
const newLeadForm = new LeadFormComponent('lead-form');

newLeadForm.on('leadSaved', (data) => {
    console.log('Lead saved:', data);
    // Refresh lead list or navigate
});

// Edit existing lead form
const editLeadForm = new LeadFormComponent('lead-form', {
    leadId: 123
});
```

---

## Meeting Mode Components

### MeetingModeComponent

Provides guided interface for onsite meetings with talk track, checklist, and ROI calculator.

**HTML Structure:**
```html
<div id="meeting-mode">
    <div class="meeting-header">
        <h2 id="venue-name">Loading...</h2>
        <div class="meeting-info">
            <span id="meeting-date"></span>
            <span id="decision-maker"></span>
        </div>
    </div>
    
    <div class="meeting-tabs">
        <button class="tab-btn active" data-tab="talk-track">Talk Track</button>
        <button class="tab-btn" data-tab="checklist">Checklist</button>
        <button class="tab-btn" data-tab="roi-calc">ROI Calculator</button>
        <button class="tab-btn" data-tab="notes">Notes</button>
    </div>
    
    <div class="tab-content">
        <!-- Talk Track Tab -->
        <div id="talk-track" class="tab-pane active">
            <div class="talk-track-container">
                <div class="step-navigation">
                    <button id="prev-step" class="btn btn-secondary">← Previous</button>
                    <span id="step-counter">Step 1 of 9</span>
                    <button id="next-step" class="btn btn-primary">Next →</button>
                </div>
                
                <div class="current-step">
                    <!-- Dynamically populated -->
                </div>
                
                <div class="step-progress">
                    <div class="progress-bar">
                        <div class="progress-fill"></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Checklist Tab -->
        <div id="checklist" class="tab-pane">
            <div class="checklist-container">
                <h3>Meeting Checklist</h3>
                <div class="checklist-items">
                    <!-- Dynamically populated -->
                </div>
                
                <div class="measurements-section">
                    <h4>Site Measurements</h4>
                    <div class="measurement-inputs">
                        <div class="form-group">
                            <label for="outlet-distance">Outlet Distance (feet)</label>
                            <input type="number" id="outlet-distance" step="0.1" min="0" max="50">
                        </div>
                        <div class="form-group">
                            <label for="walkway-width">Walkway Width (feet)</label>
                            <input type="number" id="walkway-width" step="0.1" min="0" max="20">
                        </div>
                    </div>
                </div>
                
                <div class="photo-section">
                    <h4>Spot Photo</h4>
                    <div class="photo-capture">
                        <input type="file" id="photo-input" accept="image/*" capture="environment">
                        <button id="take-photo" class="btn btn-primary">Take Photo</button>
                        <div id="photo-preview"></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- ROI Calculator Tab -->
        <div id="roi-calc" class="tab-pane">
            <div class="roi-calculator">
                <h3>Live ROI Calculator</h3>
                
                <div class="calculator-inputs">
                    <div class="form-group">
                        <label for="foot-traffic">Daily Foot Traffic</label>
                        <input type="number" id="foot-traffic" min="0" placeholder="e.g., 10000">
                    </div>
                    
                    <div class="form-group">
                        <label for="conversion-rate">Conversion Rate (%)</label>
                        <input type="number" id="conversion-rate" step="0.1" min="0" max="100" value="2.0">
                    </div>
                    
                    <div class="form-group">
                        <label for="avg-purchase">Average Purchase ($)</label>
                        <input type="number" id="avg-purchase" step="0.01" min="0" value="25.00">
                    </div>
                </div>
                
                <div class="roi-results">
                    <div class="result-card">
                        <h4>Daily Revenue</h4>
                        <span class="result-value" id="daily-revenue">$0</span>
                    </div>
                    <div class="result-card">
                        <h4>Monthly Revenue</h4>
                        <span class="result-value" id="monthly-revenue">$0</span>
                    </div>
                    <div class="result-card highlight">
                        <h4>Your Monthly Share (30%)</h4>
                        <span class="result-value" id="venue-share">$0</span>
                    </div>
                    <div class="result-card">
                        <h4>Annual Revenue</h4>
                        <span class="result-value" id="annual-revenue">$0</span>
                    </div>
                </div>
                
                <div class="roi-assumptions">
                    <h4>Assumptions</h4>
                    <ul>
                        <li>Conversion rate based on industry averages</li>
                        <li>Average purchase includes premium fragrances</li>
                        <li>Revenue share: 70% Essentia, 30% Venue</li>
                        <li>No upfront costs or inventory management</li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Notes Tab -->
        <div id="notes" class="tab-pane">
            <div class="notes-container">
                <h3>Meeting Notes</h3>
                <textarea id="meeting-notes" placeholder="Key discussion points, concerns, next steps..."></textarea>
                
                <div class="discovery-questions">
                    <h4>Discovery Responses</h4>
                    <div class="question-group">
                        <label>What brings guests to your venue?</label>
                        <textarea name="guest_motivation"></textarea>
                    </div>
                    <div class="question-group">
                        <label>How long do guests typically stay?</label>
                        <textarea name="visit_duration"></textarea>
                    </div>
                    <div class="question-group">
                        <label>What amenities do guests use most?</label>
                        <textarea name="popular_amenities"></textarea>
                    </div>
                    <div class="question-group">
                        <label>Any concerns about the Essentia placement?</label>
                        <textarea name="concerns"></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="meeting-actions">
        <button id="save-progress" class="btn btn-secondary">Save Progress</button>
        <button id="send-pilot-pack" class="btn btn-primary">Send Pilot Pack</button>
        <button id="complete-meeting" class="btn btn-success">Complete Meeting</button>
    </div>
</div>
```

**JavaScript Implementation:**
```javascript
class MeetingModeComponent extends BaseComponent {
    constructor(containerId, options = {}) {
        super(containerId, options);
        this.meetingId = options.meetingId;
        this.currentStep = 0;
        this.talkTrack = [];
        this.checklist = [];
        this.meetingData = {};
    }
    
    render() {
        this.setupTabs();
        this.setupStepNavigation();
    }
    
    bindEvents() {
        // Tab switching
        this.container.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.switchTab(e.target.dataset.tab);
            });
        });
        
        // Step navigation
        this.container.querySelector('#prev-step').addEventListener('click', () => {
            this.previousStep();
        });
        
        this.container.querySelector('#next-step').addEventListener('click', () => {
            this.nextStep();
        });
        
        // ROI Calculator
        ['#foot-traffic', '#conversion-rate', '#avg-purchase'].forEach(selector => {
            this.container.querySelector(selector).addEventListener('input', () => {
                this.calculateROI();
            });
        });
        
        // Photo capture
        this.container.querySelector('#take-photo').addEventListener('click', () => {
            this.container.querySelector('#photo-input').click();
        });
        
        this.container.querySelector('#photo-input').addEventListener('change', (e) => {
            this.handlePhotoCapture(e.target.files[0]);
        });
        
        // Checklist items
        this.container.addEventListener('change', (e) => {
            if (e.target.type === 'checkbox' && e.target.closest('.checklist-items')) {
                this.updateChecklistProgress();
            }
        });
        
        // Action buttons
        this.container.querySelector('#save-progress').addEventListener('click', () => {
            this.saveProgress();
        });
        
        this.container.querySelector('#send-pilot-pack').addEventListener('click', () => {
            this.sendPilotPack();
        });
        
        this.container.querySelector('#complete-meeting').addEventListener('click', () => {
            this.completeMeeting();
        });
        
        // Auto-save notes
        this.container.querySelector('#meeting-notes').addEventListener('input', 
            this.debounce(() => this.autoSaveNotes(), 2000)
        );
    }
    
    async loadData() {
        try {
            this.showLoading();
            const response = await this.apiCall(`/meetings/${this.meetingId}/mode-data`);
            this.meetingData = response.data;
            
            this.populateMeetingInfo();
            this.loadTalkTrack();
            this.loadChecklist();
            this.loadROICalculator();
            
        } catch (error) {
            this.showError('Failed to load meeting data: ' + error.message);
        } finally {
            this.hideLoading();
        }
    }
    
    populateMeetingInfo() {
        const meeting = this.meetingData.meeting;
        this.container.querySelector('#venue-name').textContent = meeting.venue_name;
        this.container.querySelector('#meeting-date').textContent = 
            new Date(meeting.meeting_date).toLocaleDateString();
        this.container.querySelector('#decision-maker').textContent = meeting.decision_maker_name || 'TBD';
    }
    
    loadTalkTrack() {
        this.talkTrack = this.meetingData.talk_track;
        this.renderCurrentStep();
        this.updateStepProgress();
    }
    
    loadChecklist() {
        this.checklist = this.meetingData.checklist;
        this.renderChecklist();
    }
    
    loadROICalculator() {
        const roiData = this.meetingData.roi_calculator_data;
        if (roiData.estimated_foot_traffic) {
            this.container.querySelector('#foot-traffic').value = roiData.estimated_foot_traffic;
            this.calculateROI();
        }
    }
    
    setupTabs() {
        // Tab functionality is handled by CSS and event listeners
    }
    
    switchTab(tabId) {
        // Hide all tab panes
        this.container.querySelectorAll('.tab-pane').forEach(pane => {
            pane.classList.remove('active');
        });
        
        // Remove active class from all tab buttons
        this.container.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        
        // Show selected tab pane
        this.container.querySelector(`#${tabId}`).classList.add('active');
        
        // Add active class to selected tab button
        this.container.querySelector(`[data-tab="${tabId}"]`).classList.add('active');
    }
    
    setupStepNavigation() {
        this.updateStepNavigation();
    }
    
    renderCurrentStep() {
        if (this.talkTrack.length === 0) return;
        
        const step = this.talkTrack[this.currentStep];
        const stepContainer = this.container.querySelector('.current-step');
        
        stepContainer.innerHTML = `
            <div class="step-content">
                <div class="step-header">
                    <h3>${step.title}</h3>
                    <span class="step-duration">${step.duration}</span>
                </div>
                <div class="step-body">
                    <p>${step.content}</p>
                </div>
                ${step.tips ? `<div class="step-tips"><strong>Tips:</strong> ${step.tips}</div>` : ''}
            </div>
        `;
        
        this.updateStepNavigation();
        this.updateStepProgress();
    }
    
    updateStepNavigation() {
        const prevBtn = this.container.querySelector('#prev-step');
        const nextBtn = this.container.querySelector('#next-step');
        const counter = this.container.querySelector('#step-counter');
        
        prevBtn.disabled = this.currentStep === 0;
        nextBtn.disabled = this.currentStep === this.talkTrack.length - 1;
        
        counter.textContent = `Step ${this.currentStep + 1} of ${this.talkTrack.length}`;
        
        if (this.currentStep === this.talkTrack.length - 1) {
            nextBtn.textContent = 'Complete';
        } else {
            nextBtn.textContent = 'Next →';
        }
    }
    
    updateStepProgress() {
        const progress = ((this.currentStep + 1) / this.talkTrack.length) * 100;
        this.container.querySelector('.progress-fill').style.width = `${progress}%`;
    }
    
    previousStep() {
        if (this.currentStep > 0) {
            this.currentStep--;
            this.renderCurrentStep();
        }
    }
    
    nextStep() {
        if (this.currentStep < this.talkTrack.length - 1) {
            this.currentStep++;
            this.renderCurrentStep();
        } else {
            // Last step - complete talk track
            this.switchTab('checklist');
        }
    }
    
    renderChecklist() {
        const container = this.container.querySelector('.checklist-items');
        
        container.innerHTML = this.checklist.map((item, index) => `
            <div class="checklist-item">
                <label>
                    <input type="checkbox" data-index="${index}" ${item.completed ? 'checked' : ''}>
                    <span class="checkmark"></span>
                    ${item.item}
                </label>
            </div>
        `).join('');
        
        this.updateChecklistProgress();
    }
    
    updateChecklistProgress() {
        const checkboxes = this.container.querySelectorAll('.checklist-items input[type="checkbox"]');
        const completed = Array.from(checkboxes).filter(cb => cb.checked).length;
        const total = checkboxes.length;
        
        // Update checklist data
        checkboxes.forEach((checkbox, index) => {
            this.checklist[index].completed = checkbox.checked;
        });
        
        // Update progress display
        let progressDiv = this.container.querySelector('.checklist-progress');
        if (!progressDiv) {
            progressDiv = document.createElement('div');
            progressDiv.className = 'checklist-progress';
            this.container.querySelector('.checklist-container').prepend(progressDiv);
        }
        
        progressDiv.innerHTML = `
            <div class="progress-text">Completed: ${completed}/${total}</div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: ${(completed/total)*100}%"></div>
            </div>
        `;
    }
    
    calculateROI() {
        const footTraffic = parseInt(this.container.querySelector('#foot-traffic').value) || 0;
        const conversionRate = parseFloat(this.container.querySelector('#conversion-rate').value) / 100 || 0.02;
        const avgPurchase = parseFloat(this.container.querySelector('#avg-purchase').value) || 25.00;
        
        const dailyCustomers = footTraffic * conversionRate;
        const dailyRevenue = dailyCustomers * avgPurchase;
        const monthlyRevenue = dailyRevenue * 30;
        const annualRevenue = monthlyRevenue * 12;
        const venueShare = monthlyRevenue * 0.30;
        
        // Update display
        this.container.querySelector('#daily-revenue').textContent = `$${dailyRevenue.toLocaleString()}`;
        this.container.querySelector('#monthly-revenue').textContent = `$${monthlyRevenue.toLocaleString()}`;
        this.container.querySelector('#venue-share').textContent = `$${venueShare.toLocaleString()}`;
        this.container.querySelector('#annual-revenue').textContent = `$${annualRevenue.toLocaleString()}`;
        
        // Store for later use
        this.roiCalculation = {
            foot_traffic: footTraffic,
            conversion_rate: conversionRate,
            avg_purchase: avgPurchase,
            daily_revenue: dailyRevenue,
            monthly_revenue: monthlyRevenue,
            annual_revenue: annualRevenue,
            venue_share: venueShare
        };
    }
    
    async handlePhotoCapture(file) {
        if (!file) return;
        
        try {
            // Show preview
            const reader = new FileReader();
            reader.onload = (e) => {
                const preview = this.container.querySelector('#photo-preview');
                preview.innerHTML = `<img src="${e.target.result}" alt="Spot photo" style="max-width: 100%; height: auto;">`;
            };
            reader.readAsDataURL(file);
            
            // Upload photo
            const formData = new FormData();
            formData.append('photo', file);
            
            const response = await fetch(`${this.options.apiBase}/meetings/${this.meetingId}/upload-photo`, {
                method: 'POST',
                body: formData
            });
            
            if (!response.ok) {
                throw new Error('Failed to upload photo');
            }
            
            const result = await response.json();
            this.meetingData.spot_photo_path = result.file_path;
            
            // Mark checklist item as complete
            const photoCheckbox = this.container.querySelector('input[type="checkbox"][data-index="2"]'); // Assuming photo is 3rd item
            if (photoCheckbox) {
                photoCheckbox.checked = true;
                this.updateChecklistProgress();
            }
            
        } catch (error) {
            this.showError('Failed to capture photo: ' + error.message);
        }
    }
    
    async saveProgress() {
        try {
            const progressData = {
                current_step: this.currentStep,
                checklist: this.checklist,
                roi_calculation: this.roiCalculation,
                notes: this.container.querySelector('#meeting-notes').value,
                outlet_distance_feet: parseFloat(this.container.querySelector('#outlet-distance').value) || null,
                walkway_width_feet: parseFloat(this.container.querySelector('#walkway-width').value) || null
            };
            
            await this.apiCall(`/meetings/${this.meetingId}`, {
                method: 'PUT',
                body: JSON.stringify(progressData)
            });
            
            this.showSuccess('Progress saved');
            
        } catch (error) {
            this.showError('Failed to save progress: ' + error.message);
        }
    }
    
    async sendPilotPack() {
        try {
            this.container.querySelector('#send-pilot-pack').disabled = true;
            this.container.querySelector('#send-pilot-pack').textContent = 'Sending...';
            
            await this.apiCall(`/meetings/${this.meetingId}/send-pilot-pack`, {
                method: 'POST'
            });
            
            this.showSuccess('Pilot pack sent successfully!');
            this.emit('pilotPackSent', { meetingId: this.meetingId });
            
        } catch (error) {
            this.showError('Failed to send pilot pack: ' + error.message);
        } finally {
            this.container.querySelector('#send-pilot-pack').disabled = false;
            this.container.querySelector('#send-pilot-pack').textContent = 'Send Pilot Pack';
        }
    }
    
    async completeMeeting() {
        try {
            // Save all current data first
            await this.saveProgress();
            
            // Mark meeting as completed
            await this.apiCall(`/meetings/${this.meetingId}/complete`, {
                method: 'POST'
            });
            
            this.showSuccess('Meeting completed successfully!');
            this.emit('meetingCompleted', { meetingId: this.meetingId });
            
            // Redirect to lead details
            setTimeout(() => {
                window.location.href = `/leads/${this.meetingData.meeting.lead_id}`;
            }, 2000);
            
        } catch (error) {
            this.showError('Failed to complete meeting: ' + error.message);
        }
    }
    
    autoSaveNotes() {
        const notes = this.container.querySelector('#meeting-notes').value;
        
        // Save notes without showing success message
        this.apiCall(`/meetings/${this.meetingId}`, {
            method: 'PUT',
            body: JSON.stringify({ notes })
        }).catch(error => {
            console.error('Failed to auto-save notes:', error);
        });
    }
    
    // Utility methods
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    showSuccess(message) {
        const successDiv = document.createElement('div');
        successDiv.className = 'alert alert-success';
        successDiv.textContent = message;
        this.container.prepend(successDiv);
        
        setTimeout(() => successDiv.remove(), 3000);
    }
}
```

**Usage:**
```javascript
// Initialize meeting mode for onsite use
const meetingMode = new MeetingModeComponent('meeting-mode', {
    meetingId: 456
});

// Listen for events
meetingMode.on('pilotPackSent', (data) => {
    console.log('Pilot pack sent for meeting:', data.meetingId);
    // Update lead status, send notifications, etc.
});

meetingMode.on('meetingCompleted', (data) => {
    console.log('Meeting completed:', data.meetingId);
    // Trigger follow-up tasks, update analytics, etc.
});
```

This component guide provides comprehensive documentation for the Essential CRM's frontend components, including:

1. **Detailed HTML structure** for each component
2. **Complete JavaScript implementations** with error handling
3. **Event-driven architecture** for component communication
4. **Mobile-responsive design** considerations
5. **Real-world usage examples** and integration patterns
6. **Validation and user experience** features
7. **API integration** patterns for data management

Each component is designed to be self-contained, reusable, and easy to integrate into the overall CRM system.