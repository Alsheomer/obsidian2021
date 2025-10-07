## UI Components and Pages

This section documents server-rendered pages and jQuery-enhanced components.

### Pages
- **Dashboard (`/`)**: Summary cards (Today’s 25, meetings booked, pilots signed, installs)
- **Leads List (`/leads`)**: Filters (stage, venue_type, q), sort, pagination
- **Lead Detail (`/leads/{id}`)**: Lead fields, activities, meetings, tasks, documents
- **Meeting Mode (`/leads/{id}/meeting`)**: Talk track, checklist, ROI calculator, photo upload, agreement send
- **Templates (`/templates`)**: Manage templates (email, call, DM)
- **Documents (`/leads/{id}/documents`)**: Upload/download, attach to emails
- **Tasks (`/tasks/today`)**: Today’s 25 prioritized list
- **Analytics (`/analytics`)**: Summary and conversion by venue type

### Shared Components
- **Stage Badge**: Visual indicator for stages: new/contacted/meeting/pilot/installed/lost
- **Lead Score**: Numeric + color scale (low/medium/high)
- **Filter Bar**: Stage and venue type dropdowns, search box
- **Table**: Sortable columns, sticky header, responsive
- **Pagination**: Prev/next, page size selector
- **Task Row**: Title, due time, quick-complete checkbox
- **Document Card**: Type icon, file name, size, download button
- **Template Selector**: Channel tabs and list with quick preview

### jQuery Interactions
- **Inline Edit**: `[data-inline-edit]` turns spans into inputs on click; autosaves on blur
- **Async Actions**: Buttons with `data-action` perform `POST`/`PUT` and show toasts
- **File Upload**: `#file-input` with progress bar, accepts images/PDFs
- **ROI Live Calc**: Inputs debounce and update projection result area

### Validation & Accessibility
- All forms use server-side validation with concise inline errors
- Keyboard navigation first; buttons and links have clear focus states
- Minimum color contrast AA; aria labels for icons

