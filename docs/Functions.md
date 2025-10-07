## Server-side Functions and Utilities

This section documents public PHP functions and controllers exposed to templates.

### Authentication
- `loginUser(string $email, string $password): array` — returns `[token, user]` or throws
- `requireAuth(): User` — ensures session; redirects or throws if missing

### Leads
- `listLeads(array $filters, array $pagination): array` — returns `{ items, total }`
- `createLead(array $data): Lead`
- `getLead(int $id): Lead`
- `updateLead(int $id, array $data): Lead`
- `updateLeadStage(int $id, string $stage): Lead`

### Activities
- `listActivities(int $leadId): array`
- `createActivity(int $leadId, array $data): Activity`

### Meetings
- `createMeeting(int $leadId, array $data): Meeting`
- `getMeeting(int $id): Meeting`
- `sendPilotAgreement(int $meetingId): void`
- `uploadMeetingPhoto(int $meetingId, UploadedFile $file): Document`

### Documents
- `listDocuments(int $leadId): array`
- `uploadDocument(int $leadId, UploadedFile $file, string $type): Document`
- `streamDocument(int $documentId): Response`

### Tasks
- `getTodaysTasks(int $userId): array`
- `createTask(int $leadId, array $data): Task`
- `updateTask(int $taskId, array $data): Task`

### Templates
- `listTemplates(array $filters = []): array`
- `renderTemplate(int $templateId, array $mergeFields): RenderedTemplate`

### Utilities
- `render(string $template, array $vars = []): string` — server-rendered view
- `csvImport(resource $handle): ImportReport`
- `csvExport(array $filters): resource`
- `roiProject(array $inputs): array` — returns `visits, conversions, revenue, venue_share`

