# Essential CRM

A lightweight, battle-tested CRM built for turning venue leads into live Essentia placements.

## Tech Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: Server-rendered HTML with jQuery
- **Server**: Apache (LAMP stack)

## Quick Start

1. **Setup Database**
   ```bash
   mysql -u root -p < database/schema.sql
   ```

2. **Configure**
   ```bash
   cp config/config.sample.php config/config.php
   # Edit config.php with your database credentials
   ```

3. **Set Permissions**
   ```bash
   chmod 755 uploads/
   chmod 755 documents/
   ```

4. **Access**
   Navigate to `http://localhost/essential-crm`

## Features

- **Lead Tracker**: Manage 200+ venues with stages (New, Contacted, Meeting, Pilot, Installed, Lost)
- **Meeting Mode**: Guided talk track, ROI calculator, photo capture, and one-click pilot agreement
- **Templates**: Pre-built email, call script, LinkedIn DM templates
- **Document Management**: Store and send flyers, COI, W-9, pilot agreements
- **Follow-up Automation**: Auto-create tasks and daily "Do List"
- **Analytics**: Track meetings, pilots, installs, and conversion rates

## Documentation

- [API Documentation](docs/API.md)
- [Database Schema](docs/DATABASE.md)
- [User Guide](docs/USER_GUIDE.md)
- [Function Reference](docs/FUNCTIONS.md)
- [Deployment Guide](docs/DEPLOYMENT.md)

## File Structure

```
essential-crm/
├── api/              # API endpoints
├── assets/           # CSS, JS, images
├── components/       # Reusable PHP components
├── config/           # Configuration files
├── database/         # Database schema and migrations
├── docs/             # Documentation
├── includes/         # Core PHP includes
├── pages/            # Main application pages
├── templates/        # Email/message templates
├── uploads/          # User uploads (photos, etc.)
└── documents/        # Stored documents
```

## License

Proprietary - Essential CRM for Essentia business use
