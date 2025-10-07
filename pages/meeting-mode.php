<?php
/**
 * Meeting Mode Page
 * 
 * Guided meeting workflow with talk track, ROI calculator, and pilot agreement generation
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Lead.php';
require_once __DIR__ . '/../includes/MeetingDetail.php';
require_once __DIR__ . '/../includes/Activity.php';
require_once __DIR__ . '/../includes/helpers.php';

$pageTitle = "Meeting Mode - Essential CRM";

$lead = new Lead();
$meetingDetail = new MeetingDetail();
$activity = new Activity();

// Get meeting leads (leads in meeting stage or contacted stage)
$meetingLeads = array_merge(
    $lead->getByStage('meeting'),
    $lead->getByStage('contacted')
);

// If lead_id is provided, load that lead
$selectedLead = null;
if (isset($_GET['lead_id'])) {
    $selectedLead = $lead->getById($_GET['lead_id']);
}

include __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="mb-4">
            <i class="fas fa-handshake"></i> Meeting Mode
        </h1>
        <p class="lead">Guided workflow for in-person meetings and pilot closes</p>
    </div>
</div>

<!-- Lead Selection -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-building"></i> Select Lead for Meeting
            </div>
            <div class="card-body">
                <select class="form-control form-control-lg" id="leadSelect" onchange="selectLead(this.value)">
                    <option value="">Choose a lead...</option>
                    <?php foreach ($meetingLeads as $mtgLead): ?>
                    <option value="<?php echo $mtgLead['id']; ?>" 
                            <?php echo ($selectedLead && $selectedLead['id'] == $mtgLead['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($mtgLead['venue_name']); ?> - 
                        <?php echo htmlspecialchars($mtgLead['city']); ?>
                        (<?php echo number_format($mtgLead['foot_traffic_estimate'] ?? 0); ?> daily traffic)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<?php if ($selectedLead): ?>
<!-- Meeting Content -->
<div class="row" id="meetingContent">
    <!-- Talk Track -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-list-ol"></i> Talk Track
            </div>
            <div class="card-body">
                <div class="talk-track">
                    <ol>
                        <li>Introduction - Who you are</li>
                        <li>What Essentia is - Premium fragrance vending</li>
                        <li>What guests get - Quick, contactless sampling</li>
                        <li>What venue gets - Passive revenue stream</li>
                        <li>Quick demo - Show the machine image</li>
                        <li>Discovery questions - Learn their needs</li>
                        <li>ROI calculation - Show the numbers</li>
                        <li>Walk the floor - Find perfect spot</li>
                        <li>Close on 30-day pilot - No risk trial</li>
                    </ol>
                </div>
                
                <div class="alert alert-info">
                    <strong>Key Message:</strong><br>
                    "You give us a 2.25-foot spot and an outlet. We do the rest. 
                    You get a new revenue stream without lifting a finger—just collect your share."
                </strong>
            </div>
        </div>
    </div>
    
    <!-- ROI Calculator -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-calculator"></i> ROI Calculator
            </div>
            <div class="card-body">
                <div class="roi-calculator">
                    <div class="form-group">
                        <label>Daily Foot Traffic</label>
                        <input type="number" class="form-control" id="footTraffic" 
                               value="<?php echo $selectedLead['foot_traffic_estimate'] ?? 0; ?>"
                               onchange="calculateROI()">
                    </div>
                    
                    <div class="form-group">
                        <label>Conversion Rate (%)</label>
                        <input type="number" step="0.1" class="form-control" id="conversionRate" 
                               value="2" onchange="calculateROI()">
                        <small class="text-muted">Default: 2% of foot traffic</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Average Sale ($)</label>
                        <input type="number" step="0.01" class="form-control" id="avgSale" 
                               value="15" onchange="calculateROI()">
                    </div>
                    
                    <button class="btn btn-primary btn-block" onclick="calculateROI()">
                        <i class="fas fa-calculator"></i> Calculate
                    </button>
                </div>
                
                <div id="roiResults" class="mt-4" style="display: none;">
                    <hr>
                    <h5>Results:</h5>
                    <table class="table table-sm">
                        <tr>
                            <td>Daily Transactions:</td>
                            <td><strong id="dailyTransactions">-</strong></td>
                        </tr>
                        <tr>
                            <td>Daily Revenue:</td>
                            <td><strong id="dailyRevenue">-</strong></td>
                        </tr>
                        <tr>
                            <td>Monthly Revenue:</td>
                            <td><strong id="monthlyRevenue">-</strong></td>
                        </tr>
                        <tr class="table-success">
                            <td><strong>Venue Monthly Share:</strong></td>
                            <td><strong id="venueShare" class="text-success">-</strong></td>
                        </tr>
                    </table>
                    
                    <button class="btn btn-sm btn-outline-primary" onclick="saveROI()">
                        <i class="fas fa-save"></i> Save Calculation
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Discovery Questions -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-question-circle"></i> Discovery Questions
            </div>
            <div class="card-body">
                <form id="discoveryForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="discovery-question">
                                <label>What's your peak traffic time?</label>
                                <input type="text" class="form-control" name="peak_time">
                            </div>
                            
                            <div class="discovery-question">
                                <label>What's your typical customer profile?</label>
                                <textarea class="form-control" name="customer_profile" rows="2"></textarea>
                            </div>
                            
                            <div class="discovery-question">
                                <label>Any current vendor partnerships?</label>
                                <textarea class="form-control" name="current_vendors" rows="2"></textarea>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="discovery-question">
                                <label>Decision-making process?</label>
                                <textarea class="form-control" name="decision_process" rows="2"></textarea>
                            </div>
                            
                            <div class="discovery-question">
                                <label>Timeline for implementation?</label>
                                <input type="text" class="form-control" name="timeline">
                            </div>
                            
                            <div class="discovery-question">
                                <label>Main concerns or objections?</label>
                                <textarea class="form-control" name="objections" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <button type="button" class="btn btn-primary" onclick="saveDiscovery()">
                        <i class="fas fa-save"></i> Save Discovery Answers
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Spot Details -->
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-map-marker-alt"></i> Proposed Spot Details
            </div>
            <div class="card-body">
                <form id="spotForm">
                    <div class="form-group">
                        <label>Photo of Proposed Spot</label>
                        <input type="file" class="form-control-file" id="spotPhoto" accept="image/*">
                        <small class="text-muted">Take a photo of the exact placement location</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Distance to Nearest Outlet</label>
                        <input type="text" class="form-control" id="outletDistance" placeholder="e.g., 6 feet">
                    </div>
                    
                    <div class="form-group">
                        <label>Walkway Width/Clearance</label>
                        <input type="text" class="form-control" id="walkwayWidth" placeholder="e.g., 8 feet wide">
                    </div>
                    
                    <div class="form-group">
                        <label>Spot Notes</label>
                        <textarea class="form-control" id="spotNotes" rows="3" 
                                  placeholder="Additional notes about the location..."></textarea>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-file-contract"></i> Pilot Agreement
            </div>
            <div class="card-body">
                <h5>30-Day Risk-Free Pilot</h5>
                <p>Ready to close? Generate and send the pilot agreement package:</p>
                
                <ul class="list-unstyled">
                    <li><i class="fas fa-check text-success"></i> 30-day pilot agreement</li>
                    <li><i class="fas fa-check text-success"></i> Certificate of Insurance</li>
                    <li><i class="fas fa-check text-success"></i> W-9 Form</li>
                    <li><i class="fas fa-check text-success"></i> One-page flyer</li>
                    <li><i class="fas fa-check text-success"></i> Photo of proposed spot</li>
                </ul>
                
                <button class="btn btn-success btn-lg btn-block" onclick="sendPilotPack()">
                    <i class="fas fa-paper-plane"></i> Send Pilot Pack
                </button>
                
                <div class="mt-3">
                    <button class="btn btn-outline-secondary btn-block" onclick="logMeeting()">
                        <i class="fas fa-save"></i> Save Meeting Notes Only
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const leadId = <?php echo $selectedLead['id']; ?>;
let meetingDetailId = null;
let currentROI = null;

// Initialize meeting detail
async function initMeetingDetail() {
    try {
        const result = await EssentialCRM.api('meetings.php', 'POST', {
            lead_id: leadId,
            meeting_date: new Date().toISOString()
        });
        
        meetingDetailId = result.data.id;
    } catch (error) {
        console.error('Error creating meeting detail:', error);
    }
}

// Calculate ROI
function calculateROI() {
    const footTraffic = parseFloat($('#footTraffic').val()) || 0;
    const conversionRate = parseFloat($('#conversionRate').val()) / 100 || 0.02;
    const avgSale = parseFloat($('#avgSale').val()) || 15;
    
    currentROI = EssentialCRM.calculateROI(footTraffic, conversionRate, avgSale);
    
    $('#dailyTransactions').text(currentROI.dailyTransactions.toFixed(2));
    $('#dailyRevenue').text(EssentialCRM.formatCurrency(currentROI.dailyRevenue));
    $('#monthlyRevenue').text(EssentialCRM.formatCurrency(currentROI.monthlyRevenue));
    $('#venueShare').text(EssentialCRM.formatCurrency(currentROI.venueMonthlyShare));
    
    $('#roiResults').slideDown();
}

// Save ROI calculation
async function saveROI() {
    if (!meetingDetailId) await initMeetingDetail();
    if (!currentROI) return;
    
    try {
        await EssentialCRM.api('meetings.php', 'PATCH', {
            id: meetingDetailId,
            action: 'save_roi',
            roi_data: currentROI
        });
        
        EssentialCRM.showAlert('ROI calculation saved!', 'success');
    } catch (error) {
        console.error('Error saving ROI:', error);
    }
}

// Save discovery answers
async function saveDiscovery() {
    if (!meetingDetailId) await initMeetingDetail();
    
    const answers = {};
    $('#discoveryForm').serializeArray().forEach(item => {
        answers[item.name] = item.value;
    });
    
    try {
        await EssentialCRM.api('meetings.php', 'PATCH', {
            id: meetingDetailId,
            action: 'save_discovery',
            answers: answers
        });
        
        EssentialCRM.showAlert('Discovery answers saved!', 'success');
    } catch (error) {
        console.error('Error saving discovery:', error);
    }
}

// Log meeting
async function logMeeting() {
    if (!meetingDetailId) await initMeetingDetail();
    
    try {
        // Update meeting detail with spot info
        await EssentialCRM.api('meetings.php', 'PUT', {
            id: meetingDetailId,
            outlet_distance: $('#outletDistance').val(),
            walkway_width: $('#walkwayWidth').val(),
            notes: $('#spotNotes').val()
        });
        
        // Log activity
        await EssentialCRM.api('activities.php', 'POST', {
            lead_id: leadId,
            activity_type: 'meeting',
            content: `Meeting completed. ${$('#spotNotes').val()}`,
            outcome: 'positive'
        });
        
        // Update lead stage
        await EssentialCRM.api('leads.php', 'PATCH', {
            id: leadId,
            stage: 'meeting'
        });
        
        EssentialCRM.showAlert('Meeting logged successfully!', 'success');
        
        setTimeout(() => {
            window.location = 'lead-detail.php?id=' + leadId;
        }, 1500);
    } catch (error) {
        console.error('Error logging meeting:', error);
    }
}

// Send pilot pack
async function sendPilotPack() {
    if (!EssentialCRM.confirm('Send the complete pilot pack to this venue?')) return;
    
    if (!meetingDetailId) await initMeetingDetail();
    
    EssentialCRM.showLoading();
    
    try {
        // Save all meeting data
        await logMeeting();
        
        // Mark pilot as sent
        await EssentialCRM.api('meetings.php', 'PATCH', {
            id: meetingDetailId,
            action: 'mark_pilot_sent'
        });
        
        // Update lead stage to pilot
        await EssentialCRM.api('leads.php', 'PATCH', {
            id: leadId,
            stage: 'pilot'
        });
        
        EssentialCRM.hideLoading();
        EssentialCRM.showAlert('Pilot pack sent successfully! Lead moved to Pilot stage.', 'success');
        
        setTimeout(() => {
            window.location = 'lead-detail.php?id=' + leadId;
        }, 2000);
    } catch (error) {
        EssentialCRM.hideLoading();
        console.error('Error sending pilot pack:', error);
    }
}

// Auto-calculate ROI on load
<?php if ($selectedLead['foot_traffic_estimate']): ?>
$(document).ready(function() {
    calculateROI();
});
<?php endif; ?>
</script>

<?php else: ?>
<div class="row">
    <div class="col-12">
        <div class="alert alert-info text-center">
            <i class="fas fa-arrow-up fa-3x mb-3 d-block"></i>
            <h4>Select a lead above to start the meeting workflow</h4>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function selectLead(leadId) {
    if (leadId) {
        window.location = '?lead_id=' + leadId;
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
