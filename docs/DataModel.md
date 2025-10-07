## Data Model

This document outlines the relational schema for Essential CRM. All tables use `utf8mb4` and InnoDB.

### Entities

#### `users`
- `id` INT PK AUTO_INCREMENT
- `email` VARCHAR(255) UNIQUE NOT NULL
- `password_hash` VARCHAR(255) NOT NULL
- `name` VARCHAR(255) NOT NULL
- `role` ENUM('owner','sales','admin') DEFAULT 'sales'
- `created_at` DATETIME NOT NULL
- `updated_at` DATETIME NOT NULL

#### `leads`
- `id` INT PK AUTO_INCREMENT
- `venue_name` VARCHAR(255) NOT NULL
- `venue_type` ENUM('mall','gym','hotel','airport','university','other') NOT NULL
- `city` VARCHAR(255) NULL
- `foot_traffic_daily_estimate` INT NULL
- `decision_maker_name` VARCHAR(255) NULL
- `decision_maker_role` VARCHAR(255) NULL
- `email` VARCHAR(255) NULL
- `phone` VARCHAR(50) NULL
- `stage` ENUM('new','contacted','meeting','pilot','installed','lost') NOT NULL DEFAULT 'new'
- `score` INT NULL
- `fit_notes` TEXT NULL
- `owner_user_id` INT NOT NULL REFERENCES `users`(`id`)
- `created_at` DATETIME NOT NULL
- `updated_at` DATETIME NOT NULL
Indexes: (`stage`,`score`), (`venue_type`), (`owner_user_id`)

#### `activities`
- `id` INT PK AUTO_INCREMENT
- `lead_id` INT NOT NULL REFERENCES `leads`(`id`) ON DELETE CASCADE
- `type` ENUM('email','call','meeting','dm','note') NOT NULL
- `subject` VARCHAR(255) NULL
- `body` TEXT NULL
- `outcome` ENUM('scheduled','sent','left_vm','answered','no_answer','won','lost','other') NULL
- `at` DATETIME NOT NULL
- `created_by_user_id` INT NOT NULL REFERENCES `users`(`id`)
Indexes: (`lead_id`,`type`,`at`)

#### `meetings`
- `id` INT PK AUTO_INCREMENT
- `lead_id` INT NOT NULL REFERENCES `leads`(`id`) ON DELETE CASCADE
- `scheduled_at` DATETIME NOT NULL
- `location_notes` VARCHAR(255) NULL
- `discovery_answers` JSON NULL
- `spot_photo_path` VARCHAR(512) NULL
- `outlet_distance_ft` DECIMAL(6,2) NULL
- `walkway_width_ft` DECIMAL(6,2) NULL
- `roi_inputs` JSON NULL
- `agreement_sent_at` DATETIME NULL
- `created_at` DATETIME NOT NULL
- `updated_at` DATETIME NOT NULL
Indexes: (`lead_id`,`scheduled_at`)

#### `documents`
- `id` INT PK AUTO_INCREMENT
- `lead_id` INT NULL REFERENCES `leads`(`id`) ON DELETE SET NULL
- `type` ENUM('one_pager','coi','w9','pilot_agreement','photo') NOT NULL
- `path` VARCHAR(512) NOT NULL
- `file_name` VARCHAR(255) NOT NULL
- `mime_type` VARCHAR(127) NOT NULL
- `size_bytes` INT NOT NULL
- `uploaded_by_user_id` INT NOT NULL REFERENCES `users`(`id`)
- `uploaded_at` DATETIME NOT NULL
Indexes: (`lead_id`,`type`), (`uploaded_at`)

#### `tasks`
- `id` INT PK AUTO_INCREMENT
- `lead_id` INT NOT NULL REFERENCES `leads`(`id`) ON DELETE CASCADE
- `title` VARCHAR(255) NOT NULL
- `due_at` DATETIME NOT NULL
- `status` ENUM('open','done','cancelled') DEFAULT 'open'
- `created_by_user_id` INT NOT NULL REFERENCES `users`(`id`)
- `created_at` DATETIME NOT NULL
- `completed_at` DATETIME NULL
Indexes: (`due_at`,`status`), (`lead_id`,`status`)

#### `templates`
- `id` INT PK AUTO_INCREMENT
- `name` VARCHAR(255) UNIQUE NOT NULL
- `channel` ENUM('email','call','dm') NOT NULL
- `subject` VARCHAR(255) NULL
- `body` TEXT NOT NULL
- `is_active` TINYINT(1) DEFAULT 1
- `created_by_user_id` INT NOT NULL REFERENCES `users`(`id`)
- `created_at` DATETIME NOT NULL
- `updated_at` DATETIME NOT NULL
Indexes: (`channel`,`is_active`)

### Relationships
- A `lead` has many `activities`, `meetings`, `documents`, and `tasks`.
- A `meeting` belongs to a `lead` and may generate a `pilot_agreement` document.
- A `template` is global and reusable across leads.

### Stages lifecycle
`new` → `contacted` → `meeting` → (`pilot` → `installed`) or `lost`.
Transitions are driven by activities and meeting outcomes. Task creation rules ensure follow-ups are created automatically (e.g., send email → create call task in 2 days).

### ROI calculator inputs
- `foot_traffic_daily_estimate`
- `conversion_rate_estimate` (e.g., 0.1% to 0.5%)
- `avg_sale_price`
- `venue_share_pct`

### Example DDL (MySQL)
The full DDL is implementation-specific; below is illustrative for `leads`.

```sql
CREATE TABLE leads (
  id INT AUTO_INCREMENT PRIMARY KEY,
  venue_name VARCHAR(255) NOT NULL,
  venue_type ENUM('mall','gym','hotel','airport','university','other') NOT NULL,
  city VARCHAR(255) NULL,
  foot_traffic_daily_estimate INT NULL,
  decision_maker_name VARCHAR(255) NULL,
  decision_maker_role VARCHAR(255) NULL,
  email VARCHAR(255) NULL,
  phone VARCHAR(50) NULL,
  stage ENUM('new','contacted','meeting','pilot','installed','lost') NOT NULL DEFAULT 'new',
  score INT NULL,
  fit_notes TEXT NULL,
  owner_user_id INT NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX idx_stage_score (stage, score),
  INDEX idx_venue_type (venue_type),
  INDEX idx_owner (owner_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

