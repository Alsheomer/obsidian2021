<?php
/**
 * Today's 25 Page
 * 
 * Daily outreach workflow - shows 25 leads to contact today
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Lead.php';
require_once __DIR__ . '/../includes/Template.php';
require_once __DIR__ . '/../includes/helpers.php';

$pageTitle = "Today's 25 - Essential CRM";

$lead = new Lead();
$template = new Template();

// Get today's outreach leads
$limit = $_GET['limit'] ?? 25;
$outreachLeads = $lead->getTodaysOutreach($limit);

// Get templates
$emailTemplates = $template->getByType('email');
$callScripts = $template->getByType('call_script');
$dmTemplates = $template->getByType('linkedin_dm');

include __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="mb-4">
            <i class="fas fa-tasks"></i> Today's 25
        </h1>
        <p class="lead">Your daily outreach list - Make 25 contacts today!</p>
    </div>
</div>

<!-- Progress Bar -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h5>Today's Progress</h5>
                <div class="progress" style="height: 30px;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated" 
                         role="progressbar" 
                         id="progressBar"
                         style="width: 0%">
                        0 / <?php echo $limit; ?>
                    </div>
                </div>
                <div class="row text-center mt-3">
                    <div class="col-md-4">
                        <h4 id="emailCount">0</h4>
                        <small class="text-muted">Emails Sent</small>
                    </div>
                    <div class="col-md-4">
                        <h4 id="callCount">0</h4>
                        <small class="text-muted">Calls Made</small>
                    </div>
                    <div class="col-md-4">
                        <h4 id="dmCount">0</h4>
                        <small class="text-muted">DMs Sent</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Outreach Leads -->
<div class="row">
    <?php if (empty($outreachLeads)): ?>
    <div class="col-12">
        <div class="alert alert-info text-center">
            <i class="fas fa-check-circle fa-3x mb-3 d-block"></i>
            <h4>All caught up!</h4>
            <p>You've contacted all available leads. Great work!</p>
        </div>
    </div>
    <?php else: ?>
    <?php foreach ($outreachLeads as $outreachLead): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card lead-card" data-lead-id="<?php echo $outreachLead['id']; ?>">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h5 class="card-title mb-0">
                        <i class="fas <?php echo getVenueTypeIcon($outreachLead['venue_type']); ?>"></i>
                        <?php echo htmlspecialchars($outreachLead['venue_name']); ?>
                    </h5>
                    <span class="badge badge-primary"><?php echo $outreachLead['score']; ?>/10</span>
                </div>
                
                <p class="text-muted mb-2">
                    <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($outreachLead['city']); ?> •
                    <i class="fas fa-users"></i> <?php echo number_format($outreachLead['foot_traffic_estimate'] ?? 0); ?>/day
                </p>
                
                <?php if ($outreachLead['decision_maker']): ?>
                <p class="mb-2">
                    <strong><i class="fas fa-user"></i> <?php echo htmlspecialchars($outreachLead['decision_maker']); ?></strong>
                </p>
                <?php endif; ?>
                
                <?php if ($outreachLead['last_contact']): ?>
                <p class="text-muted mb-3">
                    <small>Last contact: <?php echo getRelativeTime($outreachLead['last_contact']); ?></small>
                </p>
                <?php else: ?>
                <p class="text-warning mb-3">
                    <small><i class="fas fa-exclamation-triangle"></i> Never contacted</small>
                </p>
                <?php endif; ?>
                
                <div class="btn-group btn-group-sm w-100" role="group">
                    <button class="btn btn-outline-primary" 
                            onclick="sendEmail(<?php echo $outreachLead['id']; ?>)">
                        <i class="fas fa-envelope"></i> Email
                    </button>
                    <button class="btn btn-outline-success" 
                            onclick="logCall(<?php echo $outreachLead['id']; ?>)">
                        <i class="fas fa-phone"></i> Call
                    </button>
                    <button class="btn btn-outline-info" 
                            onclick="sendDM(<?php echo $outreachLead['id']; ?>)">
                        <i class="fab fa-linkedin"></i> DM
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Email Template Modal -->
<div class="modal fade" id="emailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Send Email</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="emailForm">
                <div class="modal-body">
                    <input type="hidden" id="emailLeadId" name="lead_id">
                    
                    <div class="form-group">
                        <label>Template</label>
                        <select class="form-control" id="emailTemplate" required>
                            <option value="">Select a template...</option>
                            <?php foreach ($emailTemplates as $tpl): ?>
                            <option value="<?php echo $tpl['id']; ?>"><?php echo htmlspecialchars($tpl['template_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Subject</label>
                        <input type="text" class="form-control" id="emailSubject" name="subject" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Message</label>
                        <textarea class="form-control" id="emailContent" name="content" rows="10" required></textarea>
                    </div>
                    
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="emailFollowup" checked>
                        <label class="form-check-label" for="emailFollowup">
                            Create follow-up task in 2 days
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-info" onclick="copyEmailToClipboard()">
                        <i class="fas fa-copy"></i> Copy
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Log as Sent
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Call Script Modal -->
<div class="modal fade" id="callModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Call Script</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="callForm">
                <div class="modal-body">
                    <input type="hidden" id="callLeadId" name="lead_id">
                    
                    <div class="form-group">
                        <label>Script</label>
                        <select class="form-control" id="callScript">
                            <option value="">Select a script...</option>
                            <?php foreach ($callScripts as $script): ?>
                            <option value="<?php echo $script['id']; ?>"><?php echo htmlspecialchars($script['template_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div id="scriptContent" class="template-preview mb-3" style="display: none;"></div>
                    
                    <div class="form-group">
                        <label>Call Notes</label>
                        <textarea class="form-control" id="callNotes" name="notes" rows="4" placeholder="How did the call go?"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Outcome</label>
                        <select class="form-control" id="callOutcome" name="outcome">
                            <option value="positive">Positive - Interested</option>
                            <option value="neutral" selected>Neutral - Need follow-up</option>
                            <option value="negative">Negative - Not interested</option>
                            <option value="no_response">No answer</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check"></i> Log Call
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- DM Modal -->
<div class="modal fade" id="dmModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">LinkedIn DM</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="dmForm">
                <div class="modal-body">
                    <input type="hidden" id="dmLeadId" name="lead_id">
                    
                    <div class="form-group">
                        <label>Template</label>
                        <select class="form-control" id="dmTemplate" required>
                            <option value="">Select a template...</option>
                            <?php foreach ($dmTemplates as $dmTpl): ?>
                            <option value="<?php echo $dmTpl['id']; ?>"><?php echo htmlspecialchars($dmTpl['template_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Message</label>
                        <textarea class="form-control" id="dmContent" name="content" rows="6" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-info" onclick="copyDMToClipboard()">
                        <i class="fas fa-copy"></i> Copy
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check"></i> Log as Sent
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentLeadData = null;
let contactedToday = { email: 0, call: 0, dm: 0 };

// Load template content when selected
$('#emailTemplate').on('change', async function() {
    const templateId = $(this).val();
    if (!templateId || !currentLeadData) return;
    
    try {
        const result = await EssentialCRM.api(`templates.php?render=1&template_id=${templateId}&lead_id=${currentLeadData.id}`);
        
        $('#emailSubject').val(result.data.subject || '');
        $('#emailContent').val(result.data.content || '');
    } catch (error) {
        console.error('Error loading template:', error);
    }
});

$('#callScript').on('change', async function() {
    const templateId = $(this).val();
    if (!templateId || !currentLeadData) return;
    
    try {
        const result = await EssentialCRM.api(`templates.php?render=1&template_id=${templateId}&lead_id=${currentLeadData.id}`);
        
        $('#scriptContent').html(result.data.content.replace(/\n/g, '<br>')).show();
    } catch (error) {
        console.error('Error loading script:', error);
    }
});

$('#dmTemplate').on('change', async function() {
    const templateId = $(this).val();
    if (!templateId || !currentLeadData) return;
    
    try {
        const result = await EssentialCRM.api(`templates.php?render=1&template_id=${templateId}&lead_id=${currentLeadData.id}`);
        
        $('#dmContent').val(result.data.content || '');
    } catch (error) {
        console.error('Error loading template:', error);
    }
});

// Send email
async function sendEmail(leadId) {
    try {
        const result = await EssentialCRM.api(`leads.php?id=${leadId}`);
        currentLeadData = result.data;
        
        $('#emailLeadId').val(leadId);
        $('#emailModal').modal('show');
    } catch (error) {
        console.error('Error:', error);
    }
}

// Log call
async function logCall(leadId) {
    try {
        const result = await EssentialCRM.api(`leads.php?id=${leadId}`);
        currentLeadData = result.data;
        
        $('#callLeadId').val(leadId);
        $('#callModal').modal('show');
    } catch (error) {
        console.error('Error:', error);
    }
}

// Send DM
async function sendDM(leadId) {
    try {
        const result = await EssentialCRM.api(`leads.php?id=${leadId}`);
        currentLeadData = result.data;
        
        $('#dmLeadId').val(leadId);
        $('#dmModal').modal('show');
    } catch (error) {
        console.error('Error:', error);
    }
}

// Copy functions
function copyEmailToClipboard() {
    const subject = $('#emailSubject').val();
    const content = $('#emailContent').val();
    EssentialCRM.copyToClipboard(`Subject: ${subject}\n\n${content}`);
}

function copyDMToClipboard() {
    EssentialCRM.copyToClipboard($('#dmContent').val());
}

// Form submissions
$('#emailForm').on('submit', async function(e) {
    e.preventDefault();
    
    const leadId = $('#emailLeadId').val();
    const subject = $('#emailSubject').val();
    const content = $('#emailContent').val();
    const createFollowup = $('#emailFollowup').is(':checked');
    
    try {
        await EssentialCRM.api('activities.php', 'POST', {
            lead_id: leadId,
            activity_type: 'email',
            subject: subject,
            content: content,
            create_followup: createFollowup
        });
        
        contactedToday.email++;
        updateProgress();
        markLeadContacted(leadId);
        
        EssentialCRM.showAlert('Email logged successfully!', 'success');
        $('#emailModal').modal('hide');
    } catch (error) {
        console.error('Error logging email:', error);
    }
});

$('#callForm').on('submit', async function(e) {
    e.preventDefault();
    
    const leadId = $('#callLeadId').val();
    const notes = $('#callNotes').val();
    const outcome = $('#callOutcome').val();
    
    try {
        await EssentialCRM.api('activities.php', 'POST', {
            lead_id: leadId,
            activity_type: 'call',
            content: notes,
            outcome: outcome,
            create_followup: outcome !== 'negative'
        });
        
        contactedToday.call++;
        updateProgress();
        markLeadContacted(leadId);
        
        EssentialCRM.showAlert('Call logged successfully!', 'success');
        $('#callModal').modal('hide');
    } catch (error) {
        console.error('Error logging call:', error);
    }
});

$('#dmForm').on('submit', async function(e) {
    e.preventDefault();
    
    const leadId = $('#dmLeadId').val();
    const content = $('#dmContent').val();
    
    try {
        await EssentialCRM.api('activities.php', 'POST', {
            lead_id: leadId,
            activity_type: 'dm',
            content: content,
            create_followup: true
        });
        
        contactedToday.dm++;
        updateProgress();
        markLeadContacted(leadId);
        
        EssentialCRM.showAlert('DM logged successfully!', 'success');
        $('#dmModal').modal('hide');
    } catch (error) {
        console.error('Error logging DM:', error);
    }
});

function updateProgress() {
    const total = contactedToday.email + contactedToday.call + contactedToday.dm;
    const limit = <?php echo $limit; ?>;
    const percent = Math.min((total / limit) * 100, 100);
    
    $('#progressBar').css('width', percent + '%').text(`${total} / ${limit}`);
    $('#emailCount').text(contactedToday.email);
    $('#callCount').text(contactedToday.call);
    $('#dmCount').text(contactedToday.dm);
}

function markLeadContacted(leadId) {
    $(`.lead-card[data-lead-id="${leadId}"]`)
        .addClass('border-success')
        .find('.btn-group')
        .html('<span class="text-success"><i class="fas fa-check-circle"></i> Contacted</span>');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
