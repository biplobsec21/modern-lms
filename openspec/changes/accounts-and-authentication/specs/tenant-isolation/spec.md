# Spec Delta

## MODIFIED Requirements

### Requirement: Session holds only the current organization
The system SHALL keep in the session no organization data beyond the current organization's identifier and a reference to the person's active view-as visit, and SHALL re-check membership and the visit instead of trusting them (TEN-09).

#### Scenario: Session from an earlier membership
- **WHEN** a person's session names an organization whose membership was later suspended
- **THEN** shared page data shows no information from that organization

#### Scenario: Stale view reference
- **WHEN** a session refers to a view-as visit that has ended
- **THEN** the request is treated as the person's own and no data of the viewed person is shown
