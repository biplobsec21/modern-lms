# Spec Delta

## MODIFIED Requirements

### Requirement: Organization actions are audited
The system SHALL record an audit entry when any of these succeeds (AUD-01, ROL-09):

- an operator creates the organization, or it is renamed;
- a member is removed;
- an invitation is created, cancelled, accepted or declined, including the person joining;
- an administrator creates a user, resets a password or corrects a mobile number;
- a role is granted to or revoked from a member;
- a custom role is created, edited or deleted.

#### Scenario: Administrator changes a role
- **WHEN** an administrator grants a member the teacher role
- **THEN** one entry records:
  - the administrator as actor;
  - the grant as action;
  - the member as subject;
  - the organization and the time;
  - the role granted.

#### Scenario: Invitation accepted
- **WHEN** a person accepts an invitation
- **THEN** one entry records the acceptance, and one records the person joining with the invited role

### Requirement: Reviewing the organization audit history
People holding the "view audit history" permission SHALL be able to open the organization's audit history, newest first, page by page. They SHALL be able to filter it by:
- date range;
- actor;
- action or group of actions;
- subject.

They SHALL be able to open an entry's details, including its changes and reason. Everyone else SHALL be refused (AUD-04).

#### Scenario: Filter by actor and date
- **WHEN** an administrator filters by one actor and the last seven days
- **THEN** only that actor's entries from those days are listed

#### Scenario: Member refused
- **WHEN** a member without the audit permission opens the audit history
- **THEN** access is refused and no entry is shown

#### Scenario: Auditor custom role
- **WHEN** a person whose only role is a custom "Auditor" role holding "view audit history" opens the audit history
- **THEN** the history is shown

#### Scenario: Page data
- **WHEN** the audit history page is shown
- **THEN** people and records are identified by name and public identifier, never by internal numeric identifiers

### Requirement: Exporting the organization audit history
People holding the "export audit history" permission SHALL be able to export the entries matching the current filters as a CSV file. The export SHALL:

- be limited to the organization's own entries;
- hold at most a configured maximum number of rows;
- be recorded as an audit entry naming the filters used (AUD-04, AUD-01).

#### Scenario: Export with filters
- **WHEN** an administrator exports with the action group "user administration" selected
- **THEN** the file contains only that organization's user administration entries, and a new entry records the export and its filters

#### Scenario: Too many rows
- **WHEN** the filters match more entries than the configured export maximum
- **THEN** the administrator is told to narrow the filters and no file is produced

#### Scenario: View without export
- **WHEN** a person who holds "view audit history" but not "export audit history" requests an export
- **THEN** the request is refused and no entry is recorded
