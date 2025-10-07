/**
 * Essential CRM - Main JavaScript
 * 
 * Core functionality and API helper functions
 */

const EssentialCRM = {
    apiBase: '/essential-crm/api',
    
    /**
     * Make API request
     */
    api: async function(endpoint, method = 'GET', data = null) {
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        };
        
        if (data && method !== 'GET') {
            options.body = JSON.stringify(data);
        }
        
        try {
            const response = await fetch(`${this.apiBase}/${endpoint}`, options);
            const result = await response.json();
            
            if (!response.ok) {
                throw new Error(result.error || 'API request failed');
            }
            
            return result;
        } catch (error) {
            console.error('API Error:', error);
            this.showAlert(error.message, 'danger');
            throw error;
        }
    },
    
    /**
     * Show alert message
     */
    showAlert: function(message, type = 'success') {
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            </div>
        `;
        
        $('#alerts-container').html(alertHtml);
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            $('.alert').alert('close');
        }, 5000);
    },
    
    /**
     * Show loading spinner
     */
    showLoading: function() {
        const spinner = `
            <div class="spinner-overlay" id="loading-spinner">
                <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                    <span class="sr-only">Loading...</span>
                </div>
            </div>
        `;
        $('body').append(spinner);
    },
    
    /**
     * Hide loading spinner
     */
    hideLoading: function() {
        $('#loading-spinner').remove();
    },
    
    /**
     * Format currency
     */
    formatCurrency: function(amount) {
        return '$' + parseFloat(amount).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    },
    
    /**
     * Format date
     */
    formatDate: function(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    },
    
    /**
     * Get relative time
     */
    getRelativeTime: function(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diff = Math.floor((now - date) / 1000);
        
        if (diff < 60) return 'just now';
        if (diff < 3600) return Math.floor(diff / 60) + ' minutes ago';
        if (diff < 86400) return Math.floor(diff / 3600) + ' hours ago';
        if (diff < 604800) return Math.floor(diff / 86400) + ' days ago';
        
        return this.formatDate(dateString);
    },
    
    /**
     * Get stage badge HTML
     */
    getStageBadge: function(stage) {
        const badges = {
            'new': 'badge-primary',
            'contacted': 'badge-info',
            'meeting': 'badge-warning',
            'pilot': 'badge-success',
            'installed': 'badge-dark',
            'lost': 'badge-secondary'
        };
        
        const names = {
            'new': 'New',
            'contacted': 'Contacted',
            'meeting': 'Meeting',
            'pilot': 'Pilot',
            'installed': 'Installed',
            'lost': 'Lost'
        };
        
        const badgeClass = badges[stage] || 'badge-secondary';
        const name = names[stage] || stage;
        
        return `<span class="badge ${badgeClass}">${name}</span>`;
    },
    
    /**
     * Get venue type icon
     */
    getVenueIcon: function(type) {
        const icons = {
            'mall': 'fa-shopping-bag',
            'gym': 'fa-dumbbell',
            'hotel': 'fa-hotel',
            'restaurant': 'fa-utensils',
            'airport': 'fa-plane',
            'casino': 'fa-dice',
            'spa': 'fa-spa',
            'office': 'fa-building',
            'other': 'fa-store'
        };
        
        return icons[type] || 'fa-store';
    },
    
    /**
     * Render template with data
     */
    renderTemplate: function(templateId, data) {
        let template = $(templateId).html();
        
        for (const [key, value] of Object.entries(data)) {
            const regex = new RegExp(`{{${key}}}`, 'g');
            template = template.replace(regex, value || '');
        }
        
        return template;
    },
    
    /**
     * Confirm dialog
     */
    confirm: function(message) {
        return window.confirm(message);
    },
    
    /**
     * Copy to clipboard
     */
    copyToClipboard: function(text) {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        
        this.showAlert('Copied to clipboard!', 'success');
    },
    
    /**
     * Calculate ROI
     */
    calculateROI: function(footTraffic, conversionRate = 0.02, avgSale = 15) {
        const dailyTransactions = footTraffic * conversionRate;
        const dailyRevenue = dailyTransactions * avgSale;
        const monthlyRevenue = dailyRevenue * 30;
        const venueShare = monthlyRevenue * 0.5;
        
        return {
            footTraffic: footTraffic,
            conversionRate: (conversionRate * 100) + '%',
            dailyTransactions: Math.round(dailyTransactions * 100) / 100,
            dailyRevenue: Math.round(dailyRevenue * 100) / 100,
            monthlyRevenue: Math.round(monthlyRevenue * 100) / 100,
            venueMonthlyShare: Math.round(venueShare * 100) / 100
        };
    },
    
    /**
     * Validate email
     */
    validateEmail: function(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    },
    
    /**
     * Format phone number
     */
    formatPhone: function(phone) {
        const cleaned = phone.replace(/\D/g, '');
        if (cleaned.length === 10) {
            return `(${cleaned.slice(0, 3)}) ${cleaned.slice(3, 6)}-${cleaned.slice(6)}`;
        }
        return phone;
    },
    
    /**
     * Debounce function
     */
    debounce: function(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },
    
    /**
     * Initialize tooltips
     */
    initTooltips: function() {
        $('[data-toggle="tooltip"]').tooltip();
    },
    
    /**
     * Initialize popovers
     */
    initPopovers: function() {
        $('[data-toggle="popover"]').popover();
    }
};

// Initialize on document ready
$(document).ready(function() {
    // Create alerts container if it doesn't exist
    if ($('#alerts-container').length === 0) {
        $('.container-fluid').prepend('<div id="alerts-container"></div>');
    }
    
    // Initialize Bootstrap components
    EssentialCRM.initTooltips();
    EssentialCRM.initPopovers();
    
    // Auto-format phone inputs
    $(document).on('blur', 'input[type="tel"], .phone-input', function() {
        const formatted = EssentialCRM.formatPhone($(this).val());
        $(this).val(formatted);
    });
    
    // Prevent double form submissions
    $('form').on('submit', function() {
        $(this).find('button[type="submit"]').prop('disabled', true);
    });
});

// Export to window
window.EssentialCRM = EssentialCRM;
