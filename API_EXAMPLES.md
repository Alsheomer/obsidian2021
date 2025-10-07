# Essential CRM - API Examples

This document provides practical examples of how to use the Essential CRM APIs.

## Authentication

All API requests require a valid session. Include the session cookie in your requests.

```javascript
// Example: Making an authenticated request
fetch('/api/leads.php', {
    method: 'GET',
    credentials: 'include', // Include session cookies
    headers: {
        'Content-Type': 'application/json'
    }
})
.then(response => response.json())
.then(data => console.log(data));
```

## Lead Management Examples

### Get All Leads with Filtering

```javascript
// Get leads in "Contacted" stage
fetch('/api/leads.php?stage=Contacted&limit=20')
    .then(response => response.json())
    .then(data => {
        data.data.forEach(lead => {
            console.log(`${lead.name} - ${lead.city} - ${lead.fit_score}/10`);
        });
    });
```

### Create a New Lead

```javascript
const newLead = {
    name: "Downtown Fitness Center",
    type: "gym",
    city: "Austin",
    state: "TX",
    foot_traffic_estimate: 35000,
    decision_maker_name: "Sarah Johnson",
    decision_maker_title: "General Manager",
    email: "sarah@downtownfitness.com",
    phone: "(512) 555-0123",
    notes: "High-end gym with affluent clientele"
};

fetch('/api/leads.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify(newLead)
})
.then(response => response.json())
.then(data => {
    if (data.success) {
        console.log(`Lead created with ID: ${data.data.id}`);
    }
});
```

### Update Lead Stage

```javascript
// Move lead to "Meeting" stage
fetch('/api/leads.php?id=123', {
    method: 'PUT',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        stage: 'Meeting',
        notes: 'Meeting scheduled for next Tuesday'
    })
})
.then(response => response.json())
.then(data => {
    console.log('Lead updated successfully');
});
```

## Meeting Management Examples

### Create Meeting Record

```javascript
const meetingData = {
    venue_id: 123,
    meeting_date: "2024-01-25T14:00:00Z",
    duration_minutes: 60,
    attendees: "John Smith (GM), Jane Doe (Operations)",
    discovery_answers: {
        foot_traffic: "45,000 daily average",
        peak_hours: "6-9am, 5-8pm",
        target_demographic: "25-45 year old professionals",
        competitors: "No fragrance competitors in facility",
        concerns: "Space availability and installation timeline"
    },
    proposed_location: "Main lobby near entrance, right side",
    outlet_distance_feet: 12,
    walkway_width_feet: 9.5,
    roi_calculation: {
        daily_potential: 135,
        monthly_revenue: 4050,
        venue_share: 2025,
        payback_period_months: 3.5
    }
};

fetch('/api/meetings.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify(meetingData)
})
.then(response => response.json())
.then(data => {
    if (data.success) {
        console.log('Meeting recorded successfully');
    }
});
```

### Get Meeting History for Venue

```javascript
fetch('/api/meetings.php?venue_id=123')
    .then(response => response.json())
    .then(data => {
        data.data.forEach(meeting => {
            console.log(`Meeting: ${meeting.meeting_date} - ${meeting.duration_minutes} minutes`);
            console.log(`Outcome: ${meeting.next_action}`);
        });
    });
```

## Task Management Examples

### Get Today's Tasks

```javascript
const today = new Date().toISOString().split('T')[0];

fetch(`/api/tasks.php?due_date=${today}&completed=false`)
    .then(response => response.json())
    .then(data => {
        console.log(`You have ${data.data.length} tasks due today:`);
        data.data.forEach(task => {
            console.log(`- ${task.title} (${task.venue_id})`);
        });
    });
```

### Create Follow-up Task

```javascript
const followUpTask = {
    venue_id: 123,
    title: "Follow up on pilot agreement",
    description: "Call to check on pilot agreement status and answer questions",
    due_date: "2024-01-27"
};

fetch('/api/tasks.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify(followUpTask)
})
.then(response => response.json())
.then(data => {
    console.log('Follow-up task created');
});
```

### Mark Task as Complete

```javascript
fetch('/api/tasks.php?id=456', {
    method: 'PUT',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        completed: true,
        completed_at: new Date().toISOString()
    })
})
.then(response => response.json())
.then(data => {
    console.log('Task marked as complete');
});
```

## Document Management Examples

### Upload Document

```javascript
const formData = new FormData();
formData.append('venue_id', '123');
formData.append('document_type', 'pilot_agreement');
formData.append('file', fileInput.files[0]);

fetch('/api/documents.php', {
    method: 'POST',
    body: formData
})
.then(response => response.json())
.then(data => {
    if (data.success) {
        console.log('Document uploaded successfully');
    }
});
```

### Get Documents for Venue

```javascript
fetch('/api/documents.php?venue_id=123')
    .then(response => response.json())
    .then(data => {
        console.log('Documents for this venue:');
        data.data.forEach(doc => {
            console.log(`${doc.document_type}: ${doc.file_name} (${doc.file_size} bytes)`);
        });
    });
```

## Analytics Examples

### Get Weekly Performance

```javascript
fetch('/api/analytics.php?period=week')
    .then(response => response.json())
    .then(data => {
        const metrics = data.data;
        console.log(`This week's performance:`);
        console.log(`Meetings booked: ${metrics.meetings_booked}`);
        console.log(`Pilots signed: ${metrics.pilots_signed}`);
        console.log(`Conversion rate: ${metrics.conversion_rate}%`);
    });
```

### Get Venue Type Performance

```javascript
fetch('/api/analytics.php?metric=venue_type_performance')
    .then(response => response.json())
    .then(data => {
        const performance = data.data.venue_type_performance;
        Object.keys(performance).forEach(type => {
            const stats = performance[type];
            console.log(`${type}: ${stats.converted}/${stats.total} (${(stats.converted/stats.total*100).toFixed(1)}%)`);
        });
    });
```

## Error Handling Examples

### Comprehensive Error Handling

```javascript
async function apiCall(endpoint, options = {}) {
    try {
        const response = await fetch(endpoint, {
            credentials: 'include',
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            },
            ...options
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.message || 'API request failed');
        }
        
        return data;
    } catch (error) {
        console.error('API call failed:', error.message);
        // Handle error appropriately (show user message, retry, etc.)
        throw error;
    }
}

// Usage example
apiCall('/api/leads.php')
    .then(data => {
        console.log('Leads loaded:', data.data);
    })
    .catch(error => {
        alert('Failed to load leads. Please try again.');
    });
```

## Batch Operations Examples

### Bulk Update Lead Stages

```javascript
async function bulkUpdateStages(leadIds, newStage) {
    const promises = leadIds.map(id => 
        fetch(`/api/leads.php?id=${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ stage: newStage })
        })
    );
    
    try {
        const responses = await Promise.all(promises);
        const results = await Promise.all(responses.map(r => r.json()));
        
        const successful = results.filter(r => r.success).length;
        console.log(`Successfully updated ${successful}/${leadIds.length} leads`);
    } catch (error) {
        console.error('Bulk update failed:', error);
    }
}

// Usage
bulkUpdateStages([1, 2, 3, 4, 5], 'Contacted');
```

### Create Multiple Tasks

```javascript
const tasks = [
    {
        venue_id: 123,
        title: "Send follow-up email",
        due_date: "2024-01-26"
    },
    {
        venue_id: 124,
        title: "Schedule demo call",
        due_date: "2024-01-27"
    },
    {
        venue_id: 125,
        title: "Prepare pilot agreement",
        due_date: "2024-01-28"
    }
];

async function createMultipleTasks(tasks) {
    const promises = tasks.map(task =>
        fetch('/api/tasks.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(task)
        })
    );
    
    const responses = await Promise.all(promises);
    const results = await Promise.all(responses.map(r => r.json()));
    
    const successful = results.filter(r => r.success).length;
    console.log(`Created ${successful}/${tasks.length} tasks`);
}

createMultipleTasks(tasks);
```

## Real-time Updates Example

### Polling for New Tasks

```javascript
function startTaskPolling() {
    setInterval(async () => {
        try {
            const response = await fetch('/api/tasks.php?due_date=' + 
                new Date().toISOString().split('T')[0]);
            const data = await response.json();
            
            if (data.data.length > 0) {
                updateTaskDisplay(data.data);
            }
        } catch (error) {
            console.error('Failed to fetch tasks:', error);
        }
    }, 30000); // Poll every 30 seconds
}

function updateTaskDisplay(tasks) {
    const taskList = document.getElementById('task-list');
    taskList.innerHTML = '';
    
    tasks.forEach(task => {
        const taskElement = document.createElement('div');
        taskElement.className = 'task-item';
        taskElement.innerHTML = `
            <h4>${task.title}</h4>
            <p>Venue ID: ${task.venue_id}</p>
            <p>Due: ${task.due_date}</p>
            <button onclick="markTaskComplete(${task.id})">Complete</button>
        `;
        taskList.appendChild(taskElement);
    });
}

// Start polling when page loads
document.addEventListener('DOMContentLoaded', startTaskPolling);
```

These examples demonstrate the practical usage of all Essential CRM APIs with proper error handling, batch operations, and real-time updates.