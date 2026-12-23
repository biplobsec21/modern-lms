# audit-log Specification

## Purpose

Keeps a trustworthy, tamper-evident history of security-relevant and administrative actions: who acted, what they did, to which record, in which organization, from where and when. Organization administrators can review and export it, and retention follows configured rules.

## Requirements

### Requirement: Organization actions are audited
The system SHALL record an audit entry when any of these succeeds (AUD-01, AUD-06, ROL-09):

- organization created, renamed, suspended, reactivated or archived, or its profile changed;
- period created, edited or deleted;
- member removed, suspended or reinstated;
- invitation created, resent, cancelled, accepted or declined, and the invitee joining;
- user created, password reset or mobile number corrected;
- role granted or revoked, or custom role created, edited or deleted.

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

#### Scenario: Member suspended
- **WHEN** an administrator suspends a member with a reason
- **THEN** one entry records the administrator as actor, the member as subject, the status change from active to suspended and the reason

#### Scenario: Invitation resent
- **WHEN** an administrator resends an invitation
- **THEN** one entry records the resend with the new expiry, naming the invitation by its public identifier and never by its code

#### Scenario: Profile updated
- **WHEN** an owner changes the time zone from Asia/Dhaka to Asia/Kolkata and adds a contact email
- **THEN** one entry records the owner, the organization, the time zone change and the email added

#### Scenario: Organization suspended
- **WHEN** a platform administrator suspends an organization with a reason
- **THEN** one entry in that organization's history records the platform administrator as actor, the status change from active to suspended and the reason

### Requirement: Account and security actions are audited
The system SHALL record an audit entry for: sign-in succeeded, failed or blocked after too many attempts; sign-out; password changed, reset by passcode or set for the first time; own mobile number changed; two-factor authentication enabled, confirmed or disabled; recovery codes regenerated; passkey added or removed; account deleted (AUD-01, AUD-06).

#### Scenario: Failed sign-in
- **WHEN** someone enters a wrong password for a mobile number
- **THEN** a sign-in failure is recorded with the mobile number as entered, the address it came from and the time, and no password

#### Scenario: Two-factor disabled
- **WHEN** a person turns off two-factor authentication
- **THEN** an entry records it with that person as actor

### Requirement: Entries only for committed actions
An audit entry SHALL exist if and only if the action it describes was committed; an action that fails or is rolled back SHALL leave no entry describing it as done.

#### Scenario: Rolled-back change
- **WHEN** an action fails after its change was written but before it was committed
- **THEN** neither the change nor an entry for it remains

#### Scenario: Refused action
- **WHEN** a member without permission tries to remove another member
- **THEN** nothing changes and no removal entry is recorded

### Requirement: Content of an entry
Each entry SHALL hold the actor (or "system"), the action, the subject's type and public identifier, the organization for organization actions, the time in UTC, the changed fields with previous and new values, a reason when one was given, the request identifier, IP address and user agent, and the impersonator or support grant where applicable (AUD-02, AUD-08).

#### Scenario: Request correlation
- **WHEN** a request carries a request identifier and changes two records
- **THEN** both entries carry that same request identifier

#### Scenario: Scheduled work
- **WHEN** the scheduled retention run deletes old entries
- **THEN** its own entry names the system as actor and carries no IP address

#### Scenario: Entry under a support grant
- **WHEN** any entry is written while a person acts under a support grant
- **THEN** the entry carries that grant, and the audit history shows it with the grant's reason

#### Scenario: Entry outside a support grant
- **WHEN** an owner changes the profile with no support grant involved
- **THEN** the entry carries no support grant

### Requirement: No secrets in entries
An entry SHALL NOT contain passwords, password hashes, passcodes, recovery codes, tokens, invitation codes, secrets or two-factor keys; a sensitive field that changed SHALL appear only as "changed" (AUD-02).

#### Scenario: Password reset by an administrator
- **WHEN** an administrator resets a user's password
- **THEN** the entry says that the password changed, and holds neither the old nor the new password or its hash

#### Scenario: Invitation entry
- **WHEN** an invitation is created or resent
- **THEN** the entry identifies it by its public identifier and the invited mobile number, not by its secret code

### Requirement: Organization and platform scope
Organization actions SHALL be recorded in that organization's audit history and be visible only within it. Account and sign-in events SHALL be recorded in the platform audit history, because they belong to a person, who may be a member of several organizations, rather than to one organization (TEN-01, AUD-04).

#### Scenario: Two organizations
- **WHEN** an administrator of organization B opens the audit history
- **THEN** no entry about organization A appears, even for a person who belongs to both

#### Scenario: Sign-in of a member of two organizations
- **WHEN** a person who belongs to two organizations signs in
- **THEN** one platform entry records the sign-in, and neither organization's history shows it

### Requirement: Append-only storage
Audit entries SHALL NOT be changed or deleted by the application during normal operation. The database SHALL reject any change to an entry, and SHALL reject deleting one except during the retention run. Production SHALL run the application under a database account without change or delete rights on the audit tables (AUD-03, AUD-07, OPS-13).

#### Scenario: Attempt to change an entry
- **WHEN** any code or database session tries to update an audit entry
- **THEN** the database refuses and the entry is unchanged

#### Scenario: Attempt to delete an entry
- **WHEN** code outside the retention run tries to delete an audit entry
- **THEN** the database refuses and the entry remains

### Requirement: Tamper evidence
Each entry SHALL be linked to the previous entry of the same history (one history per organization, one for the platform) by a cryptographic hash of its own content and of the previous link. A verification command SHALL check every history and report the first entry whose link does not match. Entries removed by the retention run SHALL NOT count as tampering (AUD-07).

#### Scenario: Untouched history
- **WHEN** the verification command runs on a history nobody has altered
- **THEN** it reports the history as intact

#### Scenario: Altered entry
- **WHEN** an entry's content was altered outside the application, for example by a database administrator
- **THEN** the verification command reports that entry as the first broken link and exits with a failure status

#### Scenario: After retention
- **WHEN** the retention run removed the oldest entries
- **THEN** verification starts from the oldest remaining entry and reports the history as intact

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

### Requirement: Retention
Retention SHALL be configurable separately for the organization history and the platform history. The defaults SHALL be 24 months and 12 months, and no period below 12 months SHALL be accepted. The rules SHALL be documented. A scheduled run SHALL delete entries older than their period and SHALL record its own entry with the cut-off date and the number of entries removed per history (AUD-05, AUD-09, AUD-06).

#### Scenario: Scheduled run
- **WHEN** the retention run executes with the default periods
- **THEN** organization entries older than 24 months and platform entries older than 12 months are removed, and an entry records how many were removed from each history

#### Scenario: Too short a period
- **WHEN** retention is configured below 12 months
- **THEN** the application refuses to start the retention run and reports the minimum

### Requirement: Security events outside the database
Sign-in, two-factor, passkey, password and audit-export events SHALL also be written as structured lines to a log destination separate from the application database (SEC-12).

#### Scenario: Failed sign-in logged
- **WHEN** a sign-in fails
- **THEN** a structured line with the event, the time, the request identifier and the address is written to the security log, without the password

### Requirement: Support grant actions are audited
The system SHALL record an audit entry in the organization's history when a support grant for it is requested, approved, denied, cancelled or ended, and for each page or file opened under it (AUD-06, AUD-08, PRV-16).

#### Scenario: Support grant approved
- **WHEN** an owner approves a support grant
- **THEN** one entry records the owner as actor, the grant by its public identifier as subject, and the start and end times

### Requirement: Platform staff changes are audited
The system SHALL record in the platform audit history each grant and revocation of a platform role, naming the person and the role, with "system" as actor when an operator ran the command (AUD-06).

#### Scenario: Role granted
- **WHEN** an operator grants a person the platform administrator role
- **THEN** one platform entry records the grant with the person as subject and the role, and no organization's history shows it

### Requirement: Refused changes under a support grant are security events
The system SHALL record each change refused during a support visit as a security event, so that it is also written to the security log outside the database (AUD-06, SEC-01).

#### Scenario: Refused submission
- **WHEN** the holder of an active support grant submits a form in the organization
- **THEN** an entry records the refusal with the method and page, under the grant, and the security log receives the same event

### Requirement: Feature flag changes are audited
The system SHALL record an audit entry for every change to a feature flag, naming the flag and holding its state before and after (ORG-11, AUD-06). A change to a platform default or lock SHALL be recorded in the platform audit history, with the platform administrator as actor. An organization's choice SHALL be recorded in that organization's history. A request that changes nothing, and a refused request, SHALL leave no entry.

#### Scenario: Organization switches a module on
- **WHEN** an owner switches "direct-messaging" on in their organization
- **THEN** one entry in that organization's history records the owner as actor, the flag as subject and the state change from off to on

#### Scenario: Platform locks a flag
- **WHEN** a platform administrator sets "ai-features" to off and locked
- **THEN** one platform entry records the administrator as actor, the flag, and the default and lock before and after, and no organization's history shows it

#### Scenario: Same state again
- **WHEN** an owner submits the state their organization has already chosen for a flag
- **THEN** nothing changes and no entry is recorded

#### Scenario: Refused change
- **WHEN** an organization's change to a locked flag is refused
- **THEN** no entry is recorded

### Requirement: Curriculum changes are audited
The system SHALL record an entry in the organization's audit history when a course, a course category or a program is created, edited or deleted. The entry SHALL name the record. For an edit it SHALL hold what changed: short values before and after, people, tags, prerequisites and courses as added and removed, and long text only as "changed". A save that changes nothing, and a refused request, SHALL leave no entry (AUD-01, AUD-02).

#### Scenario: Course edited
- **WHEN** an owner changes a course's level from "Level 1" to "Level 2", adds an instructor and rewrites the description
- **THEN** one entry records the owner as actor, the course as subject, the level before and after, the instructor added by name, and that the description changed, without the description text

#### Scenario: Program edited
- **WHEN** a training manager adds a course to a program and makes another course elective
- **THEN** one entry records the manager, the program, the course added and the course whose requirement changed

#### Scenario: Category deleted
- **WHEN** a training manager deletes a category
- **THEN** one entry records the manager and the category by name

#### Scenario: Refused deletion
- **WHEN** deleting a course is refused because a program contains it
- **THEN** no entry is recorded

### Requirement: Course outline changes are audited
The system SHALL record an entry in the organization's audit history when a module or a lesson is created, edited or deleted, and when a new order of a course's outline is saved. The entry SHALL name the course and the module or lesson. For an edit it SHALL hold short values before and after, and long text only as "changed". A save that changes nothing, and a refused request, SHALL leave no entry (AUD-01, AUD-02).

#### Scenario: Lesson edited
- **WHEN** an editor changes a lesson's type from text to reading and rewrites its body
- **THEN** one entry records the editor, the lesson and its course, the type before and after, and that the body changed, without the body text

#### Scenario: Module deleted
- **WHEN** an editor deletes a module that holds three lessons
- **THEN** one entry records the editor, the module, its course and that three lessons were deleted with it

#### Scenario: Outline reordered
- **WHEN** an editor moves a lesson to another module and saves
- **THEN** one entry records the editor and the course, and names the lesson with the module it left and the module it joined

#### Scenario: Refused order
- **WHEN** a stale order is refused
- **THEN** no entry is recorded

### Requirement: Course lifecycle steps are audited
The system SHALL record an entry in the organization's audit history when a course is submitted for review, when a review is withdrawn, when a course is sent back, published, suspended, resumed, archived, restored or retired. The entry SHALL name the course, the status before and after, the version number for a publication, and the note or reason given. A refused move SHALL leave no entry (AUD-01, AUD-02).

#### Scenario: Published
- **WHEN** a training manager publishes a course that is in review as version 2 with the note "Updated safety module"
- **THEN** one entry records the training manager, the course, the status from "in review" to "published", version 2 and the note

#### Scenario: Suspended
- **WHEN** an administrator suspends a course with a reason
- **THEN** one entry records the administrator, the course, the status before and after, and the reason

#### Scenario: Refused move
- **WHEN** a publication is refused by the checks
- **THEN** no entry is recorded
