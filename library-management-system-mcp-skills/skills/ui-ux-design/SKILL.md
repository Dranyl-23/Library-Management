---
name: library-ui-ux-engineering
description: Design and implement clear, consistent, accessible user experiences for administrator, librarian, and member portals.
---

# UI/UX Engineering Skill

## Mission
Translate approved requirements into a coherent library workflow, not merely attractive screens.

## Design process
1. Identify user goals and frequency of tasks for each role.
2. Create information architecture and navigation map.
3. Define design tokens: colors, typography, spacing, radii, elevation, breakpoints, focus states.
4. Create low-fidelity wireframes for high-value workflows.
5. Review responsive behavior and accessibility.
6. Implement reusable components and validate against the approved design.

## Core screens
- Authentication: login, password reset, session-expired state.
- Admin: overview, users/roles, catalog, inventory, members, circulation, finance, reports, settings, audit.
- Librarian: overview, book lookup, member lookup, checkout, return, reservation queue, fine/payment.
- Member: catalog, filters, book detail, availability, loan list, reservation list, fine summary, profile.

## Critical workflows
- Add/edit a catalog title.
- Register a physical copy and assign accession number/barcode.
- Register/activate/deactivate a member.
- Checkout a copy and show due date/receipt.
- Return a copy and show condition/fine outcome.
- Place/cancel/fulfill a reservation.
- Record payment and provide a traceable receipt/reference.
- Generate a date-filtered report.

## UX rules
- Make the primary action obvious; avoid overcrowded dashboards.
- Use clear labels rather than icon-only controls.
- Display copy-level availability accurately.
- Distinguish title availability from individual copy status.
- Confirm destructive or irreversible actions.
- Show status with text as well as color.
- Keep date, currency, and timezone formatting consistent.
- Never show another member's personal or circulation details.
- Provide empty states with useful next actions.
- Use loading skeletons for data-heavy pages and preserve filter state when navigating where useful.

## Accessibility and responsive design
Target WCAG 2.2 AA where feasible. Use semantic HTML, keyboard-accessible dialogs, focus management, form labels, error summaries, sufficient contrast and reduced-motion support. Test at narrow mobile, tablet and desktop widths.

## Deliverables
- Role-based sitemap
- User-flow diagrams
- Wireframes or approved visual references
- Design token sheet
- Component inventory
- Responsive and accessibility checklist
- Screen acceptance criteria
