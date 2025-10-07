<?php
/**
 * Dashboard Page
 * 
 * Main overview with statistics and quick actions
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Analytics.php';
require_once __DIR__ . '/../includes/Lead.php';
require_once __DIR__ . '/../includes/Task.php';
require_once __DIR__ . '/../includes/helpers.php';

$pageTitle = 'Dashboard - Essential CRM';

$analytics = new Analytics();
$lead = new Lead();
$task = new Task();

// Get dashboard data
$todayStats = $analytics->getTodaysStats();
$weekStats = $analytics->getWeekStats();
$monthStats = $analytics->getMonthStats();
$stageStats = $lead->getStageStats();
$todaysTasks = $task->getTodaysTasks();
$topLeads = $analytics->getTopLeads(5);

include __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="mb-4">
            <i class="fas fa-chart-line"></i> Dashboard
        </h1>
    </div>
</div>

<!-- Today's Stats -->
<div class="row">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body stat-card stat-success">
                <div class="stat-number"><?php echo $todayStats['meetings_booked'] ?? 0; ?></div>
                <div class="stat-label">Meetings Today</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body stat-card stat-primary">
                <div class="stat-number"><?php echo $todayStats['emails_sent'] ?? 0; ?></div>
                <div class="stat-label">Emails Sent</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body stat-card stat-info">
                <div class="stat-number"><?php echo $todayStats['calls_made'] ?? 0; ?></div>
                <div class="stat-label">Calls Made</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body stat-card stat-warning">
                <div class="stat-number"><?php echo $todayStats['pilots_signed'] ?? 0; ?></div>
                <div class="stat-label">Pilots Signed</div>
            </div>
        </div>
    </div>
</div>

<!-- This Week's Stats -->
<div class="row mt-3">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-calendar-week"></i> This Week's Progress
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-2">
                        <h4><?php echo $weekStats['meetings_booked'] ?? 0; ?></h4>
                        <small class="text-muted">Meetings</small>
                    </div>
                    <div class="col-md-2">
                        <h4><?php echo $weekStats['pilots_signed'] ?? 0; ?></h4>
                        <small class="text-muted">Pilots</small>
                    </div>
                    <div class="col-md-2">
                        <h4><?php echo $weekStats['installs_completed'] ?? 0; ?></h4>
                        <small class="text-muted">Installs</small>
                    </div>
                    <div class="col-md-2">
                        <h4><?php echo $weekStats['leads_added'] ?? 0; ?></h4>
                        <small class="text-muted">Leads Added</small>
                    </div>
                    <div class="col-md-2">
                        <h4><?php echo $weekStats['emails_sent'] ?? 0; ?></h4>
                        <small class="text-muted">Emails</small>
                    </div>
                    <div class="col-md-2">
                        <h4><?php echo $weekStats['calls_made'] ?? 0; ?></h4>
                        <small class="text-muted">Calls</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pipeline & Tasks -->
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-funnel-dollar"></i> Pipeline by Stage
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <?php
                    $stages = [
                        'new' => ['name' => 'New', 'class' => 'primary'],
                        'contacted' => ['name' => 'Contacted', 'class' => 'info'],
                        'meeting' => ['name' => 'Meeting', 'class' => 'warning'],
                        'pilot' => ['name' => 'Pilot', 'class' => 'success'],
                        'installed' => ['name' => 'Installed', 'class' => 'dark'],
                        'lost' => ['name' => 'Lost', 'class' => 'secondary']
                    ];
                    
                    foreach ($stages as $stage => $info):
                        $count = $stageStats[$stage] ?? 0;
                    ?>
                    <a href="leads.php?stage=<?php echo $stage; ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span>
                            <i class="fas fa-circle text-<?php echo $info['class']; ?>"></i>
                            <?php echo $info['name']; ?>
                        </span>
                        <span class="badge badge-<?php echo $info['class']; ?> badge-pill"><?php echo $count; ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-tasks"></i> Today's Tasks</span>
                <a href="tasks.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($todaysTasks)): ?>
                    <p class="text-muted text-center py-4">
                        <i class="fas fa-check-circle fa-3x mb-3 d-block"></i>
                        All caught up! No tasks for today.
                    </p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach (array_slice($todaysTasks, 0, 5) as $task): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($task['title']); ?></h6>
                                    <small class="text-muted">
                                        <i class="fas fa-building"></i> <?php echo htmlspecialchars($task['venue_name']); ?>
                                        <?php if ($task['due_date'] < date('Y-m-d')): ?>
                                            <span class="badge badge-danger ml-2">Overdue</span>
                                        <?php endif; ?>
                                    </small>
                                </div>
                                <button class="btn btn-sm btn-outline-success" onclick="completeTask(<?php echo $task['id']; ?>)">
                                    <i class="fas fa-check"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Top Leads -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-star"></i> Top Priority Leads
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Venue</th>
                                <th>Type</th>
                                <th>Foot Traffic</th>
                                <th>Score</th>
                                <th>Stage</th>
                                <th>Last Activity</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topLeads as $topLead): ?>
                            <tr onclick="window.location='lead-detail.php?id=<?php echo $topLead['id']; ?>'" style="cursor: pointer;">
                                <td>
                                    <strong><?php echo htmlspecialchars($topLead['venue_name']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($topLead['city']); ?></small>
                                </td>
                                <td>
                                    <i class="fas <?php echo getVenueTypeIcon($topLead['venue_type']); ?>"></i>
                                    <?php echo ucfirst($topLead['venue_type']); ?>
                                </td>
                                <td><?php echo number_format($topLead['foot_traffic_estimate'] ?? 0); ?></td>
                                <td>
                                    <span class="badge badge-primary"><?php echo $topLead['score']; ?>/10</span>
                                </td>
                                <td>
                                    <?php echo getStageBadge($topLead['stage']); ?>
                                </td>
                                <td>
                                    <?php echo $topLead['last_activity'] ? getRelativeTime($topLead['last_activity']) : 'Never'; ?>
                                </td>
                                <td onclick="event.stopPropagation();">
                                    <a href="lead-detail.php?id=<?php echo $topLead['id']; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-bolt"></i> Quick Actions
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <a href="todays-25.php" class="btn btn-primary btn-block btn-lg">
                            <i class="fas fa-tasks"></i><br>
                            Today's 25
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="meeting-mode.php" class="btn btn-success btn-block btn-lg">
                            <i class="fas fa-handshake"></i><br>
                            Meeting Mode
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-info btn-block btn-lg" data-toggle="modal" data-target="#addLeadModal">
                            <i class="fas fa-plus-circle"></i><br>
                            Add Lead
                        </button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="analytics.php" class="btn btn-warning btn-block btn-lg">
                            <i class="fas fa-chart-bar"></i><br>
                            Analytics
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Lead Modal -->
<div class="modal fade" id="addLeadModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Lead</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="addLeadForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Venue Name *</label>
                                <input type="text" class="form-control" name="venue_name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Venue Type *</label>
                                <select class="form-control" name="venue_type" required>
                                    <option value="mall">Mall</option>
                                    <option value="gym">Gym</option>
                                    <option value="hotel">Hotel</option>
                                    <option value="restaurant">Restaurant</option>
                                    <option value="airport">Airport</option>
                                    <option value="casino">Casino</option>
                                    <option value="spa">Spa</option>
                                    <option value="office">Office</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>City *</label>
                                <input type="text" class="form-control" name="city" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>State</label>
                                <input type="text" class="form-control" name="state">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Decision Maker</label>
                                <input type="text" class="form-control" name="decision_maker">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" class="form-control" name="email">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Phone</label>
                                <input type="tel" class="form-control phone-input" name="phone">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Foot Traffic Estimate</label>
                                <input type="number" class="form-control" name="foot_traffic_estimate" placeholder="Daily estimate">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Priority Score (1-10)</label>
                                <input type="number" class="form-control" name="score" min="1" max="10" value="5">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Lead</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Complete task function
async function completeTask(taskId) {
    event.stopPropagation();
    
    if (!confirm('Mark this task as completed?')) return;
    
    try {
        await EssentialCRM.api('tasks.php', 'PATCH', {
            id: taskId,
            action: 'complete'
        });
        
        EssentialCRM.showAlert('Task completed!', 'success');
        setTimeout(() => location.reload(), 1000);
    } catch (error) {
        console.error('Error completing task:', error);
    }
}

// Add lead form submission
$('#addLeadForm').on('submit', async function(e) {
    e.preventDefault();
    
    const formData = {};
    $(this).serializeArray().forEach(item => {
        formData[item.name] = item.value;
    });
    
    try {
        const result = await EssentialCRM.api('leads.php', 'POST', formData);
        
        EssentialCRM.showAlert('Lead added successfully!', 'success');
        $('#addLeadModal').modal('hide');
        
        setTimeout(() => {
            window.location = 'lead-detail.php?id=' + result.data.id;
        }, 1000);
    } catch (error) {
        console.error('Error adding lead:', error);
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
