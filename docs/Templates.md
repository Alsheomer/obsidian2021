## Templates and Merge Fields

Templates speed communication for email, calls, and DMs.

### Channels
- Email: subject + body (HTML or plaintext)
- Call script: outline bullets
- LinkedIn DM: short, personalized message

### Merge fields
Available fields when rendering for a lead:
- `{{lead.venue_name}}`
- `{{lead.venue_type}}`
- `{{lead.city}}`
- `{{lead.decision_maker_name}}`
- `{{lead.decision_maker_role}}`
- `{{user.name}}` (sender)
- `{{today}}`

### Examples
Email subject:
```
Essentia 30-day pilot for {{lead.venue_name}}
```

Email body:
```
Hi {{lead.decision_maker_name}},

Great meeting today at {{lead.venue_name}}. As discussed, we only need a 2.25-foot spot and an outlet. We handle everything else and share revenue with you.

Attached: one-pager, COI, W-9, and a draft 30-day pilot agreement.

Best,
{{user.name}}
```

DM:
```
Quick follow-up on Essentia for {{lead.venue_name}}. Zero staff lift, new revenue stream. Open to a 10-min chat?
```

