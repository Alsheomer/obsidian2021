-- Essential CRM Database Schema
-- MySQL 5.7+

CREATE DATABASE IF NOT EXISTS essential_crm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE essential_crm;

-- Leads (Venues) Table
CREATE TABLE leads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venue_name VARCHAR(255) NOT NULL,
    venue_type ENUM('mall', 'gym', 'hotel', 'restaurant', 'airport', 'casino', 'spa', 'office', 'other') NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(50),
    address TEXT,
    foot_traffic_estimate INT,
    decision_maker VARCHAR(255),
    decision_maker_title VARCHAR(100),
    email VARCHAR(255),
    phone VARCHAR(50),
    stage ENUM('new', 'contacted', 'meeting', 'pilot', 'installed', 'lost') DEFAULT 'new',
    score INT DEFAULT 0 COMMENT 'Priority score 1-10',
    fit_rating ENUM('excellent', 'good', 'fair', 'poor') DEFAULT 'good',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_stage (stage),
    INDEX idx_venue_type (venue_type),
    INDEX idx_score (score),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- Activities Table (Emails, Calls, Meetings)
CREATE TABLE activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lead_id INT NOT NULL,
    activity_type ENUM('email', 'call', 'meeting', 'dm', 'note') NOT NULL,
    subject VARCHAR(255),
    content TEXT,
    outcome ENUM('positive', 'neutral', 'negative', 'no_response') DEFAULT 'neutral',
    activity_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
    INDEX idx_lead_id (lead_id),
    INDEX idx_activity_type (activity_type),
    INDEX idx_activity_date (activity_date)
) ENGINE=InnoDB;

-- Meeting Details Table
CREATE TABLE meeting_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lead_id INT NOT NULL,
    activity_id INT,
    meeting_date TIMESTAMP,
    proposed_spot_photo VARCHAR(255),
    outlet_distance VARCHAR(50) COMMENT 'Distance to nearest outlet',
    walkway_width VARCHAR(50) COMMENT 'Walkway clearance width',
    discovery_answers TEXT COMMENT 'JSON encoded discovery Q&A',
    roi_calculation TEXT COMMENT 'JSON encoded ROI data',
    pilot_sent BOOLEAN DEFAULT FALSE,
    pilot_sent_date TIMESTAMP NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE SET NULL,
    INDEX idx_lead_id (lead_id),
    INDEX idx_meeting_date (meeting_date)
) ENGINE=InnoDB;

-- Documents Table
CREATE TABLE documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lead_id INT,
    document_type ENUM('flyer', 'coi', 'w9', 'pilot_agreement', 'other') NOT NULL,
    document_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_size INT,
    mime_type VARCHAR(100),
    is_template BOOLEAN DEFAULT FALSE COMMENT 'True if this is a template document',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
    INDEX idx_lead_id (lead_id),
    INDEX idx_document_type (document_type),
    INDEX idx_is_template (is_template)
) ENGINE=InnoDB;

-- Tasks Table (Follow-ups)
CREATE TABLE tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lead_id INT NOT NULL,
    task_type ENUM('call', 'email', 'meeting', 'follow_up', 'other') NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    due_date DATE NOT NULL,
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
    INDEX idx_lead_id (lead_id),
    INDEX idx_due_date (due_date),
    INDEX idx_status (status),
    INDEX idx_priority (priority)
) ENGINE=InnoDB;

-- Templates Table (Email, Call Scripts, DMs)
CREATE TABLE templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    template_type ENUM('email', 'call_script', 'linkedin_dm', 'follow_up') NOT NULL,
    template_name VARCHAR(255) NOT NULL,
    subject VARCHAR(255) COMMENT 'For email templates',
    content TEXT NOT NULL,
    variables TEXT COMMENT 'JSON array of available variables',
    is_active BOOLEAN DEFAULT TRUE,
    usage_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_template_type (template_type),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB;

-- Analytics/Stats Table
CREATE TABLE stats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    stat_date DATE NOT NULL,
    meetings_booked INT DEFAULT 0,
    pilots_signed INT DEFAULT 0,
    installs_completed INT DEFAULT 0,
    leads_added INT DEFAULT 0,
    emails_sent INT DEFAULT 0,
    calls_made INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_stat_date (stat_date),
    INDEX idx_stat_date (stat_date)
) ENGINE=InnoDB;

-- Settings Table
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_type ENUM('string', 'int', 'boolean', 'json') DEFAULT 'string',
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Insert Default Templates
INSERT INTO templates (template_type, template_name, subject, content, variables) VALUES
('email', 'Initial Outreach', 'New Revenue Stream for {{venue_name}}', 
'Hi {{decision_maker}},

I''m reaching out about a unique opportunity to add a new revenue stream to {{venue_name}} with zero upfront cost or staff time.

Essentia places premium fragrance vending machines in high-traffic venues. You give us a 2.25-foot spot and an outlet—we handle everything else. You collect your share of the revenue.

Would you have 15 minutes this week to discuss?

Best,
[Your Name]', 
'["venue_name", "decision_maker", "city"]'),

('email', 'Post-Meeting Follow-up', '30-Day Pilot Agreement - {{venue_name}}', 
'Hi {{decision_maker}},

Great meeting with you today! As discussed, I''ve attached:
- 30-day pilot agreement
- Certificate of Insurance
- W-9
- One-pager with product details
- Photo of the proposed location

The pilot is risk-free and we can have the machine installed within a week of your approval.

Let me know if you have any questions!

Best,
[Your Name]', 
'["venue_name", "decision_maker"]'),

('call_script', 'Initial Cold Call', NULL,
'Hi, this is [Your Name]. Is {{decision_maker}} available?

[If yes]
Great! I''m calling about a new revenue opportunity for {{venue_name}}. We place premium fragrance vending machines in high-traffic venues—you get a revenue share with zero work on your end.

Do you have 2 minutes for a quick overview?

[If interested]
Perfect! We need just a 2.25-foot spot and an outlet. We handle installation, restocking, maintenance, and customer support. Based on your foot traffic of about {{foot_traffic}}, you could see [calculate ROI].

Can we schedule 15 minutes to walk through the details?', 
'["decision_maker", "venue_name", "foot_traffic"]'),

('linkedin_dm', 'LinkedIn Introduction', NULL,
'Hi {{decision_maker}},

I noticed you''re with {{venue_name}}—I work with high-traffic venues to add a passive revenue stream through premium fragrance vending.

We handle everything: installation, maintenance, support. You just provide a small spot and collect your share.

Open to a quick conversation?', 
'["decision_maker", "venue_name"]'),

('follow_up', '48-Hour Follow-up', 'Following up - {{venue_name}}',
'Hi {{decision_maker}},

Just wanted to follow up on the pilot agreement I sent over on {{last_contact_date}}.

Happy to answer any questions or jump on a quick call if that''s easier.

Best,
[Your Name]', 
'["decision_maker", "venue_name", "last_contact_date"]');

-- Insert Default Settings
INSERT INTO settings (setting_key, setting_value, setting_type, description) VALUES
('daily_contact_goal', '25', 'int', 'Number of contacts to make per day'),
('pilot_duration_days', '30', 'int', 'Standard pilot duration in days'),
('roi_calculation_formula', '{"base_conversion": 0.02, "avg_sale": 15}', 'json', 'ROI calculation parameters'),
('meeting_talk_track', '1. Intro\n2. What Essentia is\n3. What guests get\n4. What venue gets\n5. Demo\n6. Discovery questions\n7. ROI calculation\n8. Walk the floor\n9. Close on 30-day pilot', 'string', 'Meeting mode talk track'),
('auto_followup_days', '2', 'int', 'Days until auto follow-up task is created');
