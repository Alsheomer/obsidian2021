## Meeting Mode

Meeting Mode guides on-site conversations, captures site details, and produces a pilot agreement.

### Flow
1. Intro → What Essentia is → Guest benefits → Venue benefits
2. Short demo → Discovery questions → ROI math
3. Walk the floor → Spot photo → Measure outlet distance and walkway width
4. Generate & send 30-day pilot agreement

### Talk track (outline)
- Elevator: "You give us a 2.25-foot spot and an outlet. We do the rest."
- Guest benefits: curated scents, quick contactless checkout, sealed 10 mL atomizers
- Venue benefits: new revenue stream, no staff load, refunds via support QR

### Discovery checklist
- Foot traffic (daily)
- Decision maker name/role
- Fit considerations (audience, layout)
- Electrical outlet distance (ft)
- Walkway width (ft)

### ROI Calculator
Inputs:
- Foot traffic daily
- Conversion rate estimate (e.g., 0.1–0.5%)
- Average sale price
- Venue share percent

Output:
- Projected monthly revenue
- Venue share per month

Formula:
`visits = foot_traffic_daily * 30`
`conversions = visits * conversion_rate`
`revenue = conversions * avg_sale_price`
`venue_share = revenue * venue_share_pct`

### Photo capture
- Accepts image (jpeg/png, < 10MB), auto-orients and compresses
- Stores as `documents` of type `photo`, linked to meeting and lead

### Agreement generation
- Fills merge fields (venue name, address, contact, photo link)
- Produces PDF and emails to decision maker with COI and W-9 attached

