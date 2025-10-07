<?php
/**
 * Analytics Page
 * 
 * Comprehensive analytics and reporting dashboard
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Analytics.php';
require_once __DIR__ . '/../includes/Lead.php';
require_once __DIR__ . '/../includes/helpers.php';

$pageTitle = "Analytics - Essential CRM";

$analytics = new Analytics();
$lead = new Lead();

// Get date range (default: this month)
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');

// Get analytics data
$dashboardSummary = $analytics->getDashboardSummary();
$rangeStats = $analytics->getStatsForRange($startDate, $endDate);
$conversionFunnel = $analytics->getConversionFunnel();
$venuePerformance = $analytics->getVenueTypePerformance();
$activitySummary = $analytics->getActivitySummary($startDate, $endDate);

include __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="mb-4">
            <i class="fas fa-chart-bar"></i> Analytics & Reports
        </h1>
    </div>
</div>

<!-- Date Range Selector -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <form method="GET" class="form-inline">
                    <label class="mr-2">Date Range:</label>
                    <input type="date" name="start_date" class="form-control mr-2" value="<?php echo $startDate; ?>">
                    <label class="mr-2">to</label>
                    <input type="date" name="end_date" class="form-control mr-2" value="<?php echo $endDate; ?>">
                    <button type="submit" class="btn btn-primary mr-2">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <button type="button" class="btn btn-outline-secondary" onclick="setQuickRange('week')">This Week</button>
                    <button type="button" class="btn btn-outline-secondary ml-1" onclick="setQuickRange('month')">This Month</button>
                    <button type="button" class="btn btn-outline-secondary ml-1" onclick="setQuickRange('quarter')">This Quarter</button>
                    <a href="?export=1&start_date=<?php echo $startDate; ?>&end_date=<?php echo $endDate; ?>" 
                       class="btn btn-success ml-3">
                        <i class="fas fa-download"></i> Export CSV
                    </a>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Key Metrics Summary -->
<div class="row">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body stat-card stat-success">
                <div class="stat-number"><?php echo $dashboardSummary['month']['meetings_booked'] ?? 0; ?></div>
                <div class="stat-label">Meetings This Month</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body stat-card stat-primary">
                <div class="stat-number"><?php echo $dashboardSummary['month']['pilots_signed'] ?? 0; ?></div>
                <div class="stat-label">Pilots Signed</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body stat-card stat-warning">
                <div class="stat-number"><?php echo $dashboardSummary['month']['installs_completed'] ?? 0; ?></div>
                <div class="stat-label">Installs Completed</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body stat-card stat-info">
                <div class="stat-number"><?php echo $dashboardSummary['month']['leads_added'] ?? 0; ?></div>
                <div class="stat-label">New Leads</div>
            </div>
        </div>
    </div>
</div>

<!-- Conversion Funnel -->
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-funnel-dollar"></i> Conversion Funnel
            </div>
            <div class="card-body">
                <div class="funnel-container">
                    <?php
                    $funnelStages = [
                        ['name' => 'Total Leads', 'count' => $conversionFunnel['total_leads'], 'rate' => 100],
                        ['name' => 'Contacted', 'count' => $conversionFunnel['contacted'], 'rate' => $conversionFunnel['contact_rate'] ?? 0],
                        ['name' => 'Meeting', 'count' => $conversionFunnel['meeting'], 'rate' => $conversionFunnel['meeting_rate'] ?? 0],
                        ['name' => 'Pilot', 'count' => $conversionFunnel['pilot'], 'rate' => $conversionFunnel['pilot_rate'] ?? 0],
                        ['name' => 'Installed', 'count' => $conversionFunnel['installed'], 'rate' => $conversionFunnel['install_rate'] ?? 0]
                    ];
                    
                    foreach ($funnelStages as $stage):
                        $width = $stage['rate'];
                    ?>
                    <div class="funnel-stage mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong><?php echo $stage['name']; ?></strong>
                            <span><?php echo $stage['count']; ?> (<?php echo number_format($stage['rate'], 1); ?>%)</span>
                        </div>
                        <div class="progress" style="height: 30px;">
                            <div class="progress-bar bg-primary" style="width: <?php echo $width; ?>%">
                                <?php echo number_format($stage['rate'], 1); ?>%
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-chart-pie"></i> Activity Breakdown
            </div>
            <div class="card-body">
                <canvas id="activityChart"></canvas>
                <div class="mt-3">
                    <?php foreach ($activitySummary as $activityStat): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span>
                            <i class="fas fa-circle text-primary"></i>
                            <?php echo ucfirst($activityStat['activity_type']); ?>
                        </span>
                        <strong><?php echo $activityStat['count']; ?></strong>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Venue Type Performance -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-building"></i> Venue Type Performance
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Venue Type</th>
                                <th>Total Leads</th>
                                <th>In Pilot</th>
                                <th>Installed</th>
                                <th>Avg Score</th>
                                <th>Conversion Rate</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($venuePerformance as $venue): ?>
                            <tr>
                                <td>
                                    <i class="fas <?php echo getVenueTypeIcon($venue['venue_type']); ?>"></i>
                                    <?php echo ucfirst($venue['venue_type']); ?>
                                </td>
                                <td><?php echo $venue['total']; ?></td>
                                <td><?php echo $venue['pilot']; ?></td>
                                <td><strong><?php echo $venue['installed']; ?></strong></td>
                                <td><?php echo number_format($venue['avg_score'], 1); ?>/10</td>
                                <td><?php echo number_format($venue['conversion_rate'], 1); ?>%</td>
                                <td>
                                    <div class="progress" style="height: 20px; width: 100px;">
                                        <div class="progress-bar 
                                            <?php echo $venue['conversion_rate'] > 15 ? 'bg-success' : 
                                                      ($venue['conversion_rate'] > 10 ? 'bg-warning' : 'bg-danger'); ?>" 
                                             style="width: <?php echo min($venue['conversion_rate'] * 5, 100); ?>%">
                                        </div>
                                    </div>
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

<!-- Timeline Chart -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-chart-line"></i> Activity Timeline (<?php echo formatDate($startDate); ?> - <?php echo formatDate($endDate); ?>)
            </div>
            <div class="card-body">
                <canvas id="timelineChart" height="80"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Stats Table -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-table"></i> Daily Statistics
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Meetings</th>
                                <th>Pilots</th>
                                <th>Installs</th>
                                <th>Leads Added</th>
                                <th>Emails</th>
                                <th>Calls</th>
                                <th>Total Activity</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_reverse($rangeStats) as $dayStat): ?>
                            <tr>
                                <td><?php echo formatDate($dayStat['stat_date']); ?></td>
                                <td><?php echo $dayStat['meetings_booked']; ?></td>
                                <td><?php echo $dayStat['pilots_signed']; ?></td>
                                <td><?php echo $dayStat['installs_completed']; ?></td>
                                <td><?php echo $dayStat['leads_added']; ?></td>
                                <td><?php echo $dayStat['emails_sent']; ?></td>
                                <td><?php echo $dayStat['calls_made']; ?></td>
                                <td>
                                    <strong>
                                        <?php echo $dayStat['emails_sent'] + $dayStat['calls_made']; ?>
                                    </strong>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-info">
                                <td><strong>Totals</strong></td>
                                <td><strong><?php echo array_sum(array_column($rangeStats, 'meetings_booked')); ?></strong></td>
                                <td><strong><?php echo array_sum(array_column($rangeStats, 'pilots_signed')); ?></strong></td>
                                <td><strong><?php echo array_sum(array_column($rangeStats, 'installs_completed')); ?></strong></td>
                                <td><strong><?php echo array_sum(array_column($rangeStats, 'leads_added')); ?></strong></td>
                                <td><strong><?php echo array_sum(array_column($rangeStats, 'emails_sent')); ?></strong></td>
                                <td><strong><?php echo array_sum(array_column($rangeStats, 'calls_made')); ?></strong></td>
                                <td>
                                    <strong>
                                        <?php echo array_sum(array_column($rangeStats, 'emails_sent')) + 
                                                   array_sum(array_column($rangeStats, 'calls_made')); ?>
                                    </strong>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

<script>
// Quick date range functions
function setQuickRange(range) {
    const today = new Date();
    let start, end;
    
    if (range === 'week') {
        const day = today.getDay();
        start = new Date(today);
        start.setDate(today.getDate() - day + 1); // Monday
        end = new Date(today);
    } else if (range === 'month') {
        start = new Date(today.getFullYear(), today.getMonth(), 1);
        end = new Date(today.getFullYear(), today.getMonth() + 1, 0);
    } else if (range === 'quarter') {
        const quarter = Math.floor(today.getMonth() / 3);
        start = new Date(today.getFullYear(), quarter * 3, 1);
        end = new Date(today.getFullYear(), quarter * 3 + 3, 0);
    }
    
    const formatDate = (d) => d.toISOString().split('T')[0];
    window.location = `?start_date=${formatDate(start)}&end_date=${formatDate(end)}`;
}

// Activity Pie Chart
const activityCtx = document.getElementById('activityChart').getContext('2d');
const activityData = <?php echo json_encode($activitySummary); ?>;

new Chart(activityCtx, {
    type: 'doughnut',
    data: {
        labels: activityData.map(a => a.activity_type.charAt(0).toUpperCase() + a.activity_type.slice(1)),
        datasets: [{
            data: activityData.map(a => a.count),
            backgroundColor: [
                '#007bff', // blue
                '#28a745', // green
                '#ffc107', // yellow
                '#17a2b8', // cyan
                '#6c757d'  // gray
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                display: false
            }
        }
    }
});

// Timeline Chart
const timelineCtx = document.getElementById('timelineChart').getContext('2d');
const rangeData = <?php echo json_encode($rangeStats); ?>;

new Chart(timelineCtx, {
    type: 'line',
    data: {
        labels: rangeData.map(d => d.stat_date),
        datasets: [
            {
                label: 'Meetings',
                data: rangeData.map(d => d.meetings_booked),
                borderColor: '#28a745',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                tension: 0.4
            },
            {
                label: 'Pilots',
                data: rangeData.map(d => d.pilots_signed),
                borderColor: '#007bff',
                backgroundColor: 'rgba(0, 123, 255, 0.1)',
                tension: 0.4
            },
            {
                label: 'Emails',
                data: rangeData.map(d => d.emails_sent),
                borderColor: '#17a2b8',
                backgroundColor: 'rgba(23, 162, 184, 0.1)',
                tension: 0.4
            },
            {
                label: 'Calls',
                data: rangeData.map(d => d.calls_made),
                borderColor: '#ffc107',
                backgroundColor: 'rgba(255, 193, 7, 0.1)',
                tension: 0.4
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'top'
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
