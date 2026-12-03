# support-access Specification

## Purpose

Lets platform staff look at an organization's pages only through a support grant: requested with a reason, approved by an owner, time-boxed, read-only, visible to the organization and recorded in its audit history.

## Requirements

### Requirement: Requesting a support grant
A person with a platform role SHALL be able to request a support grant for one active organization from the console. The request SHALL state a reason of at least 10 characters and a duration of 1 to 24 whole hours (PRV-16).

#### Scenario: Valid request
- **WHEN** a platform support person requests access to organization A for 4 hours with the reason "Owner reports the logo will not upload"
- **THEN** a pending grant exists for that person and organization A, and organization A's history records the request with the reason and duration

#### Scenario: Too long
- **WHEN** a platform administrator requests a grant of 25 hours
- **THEN** a field error says the longest grant is 24 hours and no grant is created

#### Scenario: No reason
- **WHEN** a platform support person submits a request with an empty or very short reason
- **THEN** a field error is shown and no grant is created

#### Scenario: Organization not active
- **WHEN** a platform support person requests access to a suspended or archived organization
- **THEN** the request is refused and no grant is created

#### Scenario: One open grant at a time
- **WHEN** a platform support person who already has a pending or active grant for organization A requests another for organization A
- **THEN** the request is refused with a message naming the open grant

### Requirement: Owners are told about a request
The system SHALL notify every active owner of the organization of a new support request by SMS and, where they have an email address, by email. The message SHALL name the requester, the reason, the duration and where to decide, and SHALL contain no link that grants access by itself.

#### Scenario: Two owners
- **WHEN** a support grant is requested for an organization with two active owners and one suspended owner
- **THEN** the two active owners are notified and the suspended owner is not

### Requirement: Owners approve or deny
Only an active owner of the organization SHALL be able to approve or deny a pending grant. Approval SHALL start the grant, which then lasts for the requested duration. A denial MAY carry a note. A request not decided within 24 hours SHALL lapse and cannot be approved (PRV-16).

#### Scenario: Approval starts the clock
- **WHEN** a request for 4 hours made at 09:00 is approved by an owner at 10:30
- **THEN** the grant is active from 10:30 until 14:30, and the history records the approving owner

#### Scenario: Administrator cannot approve
- **WHEN** an administrator of the organization who is not an owner tries to approve a pending grant
- **THEN** the request is refused and the grant stays pending

#### Scenario: Denied
- **WHEN** an owner denies a pending grant with the note "Please call us first"
- **THEN** the grant is denied, can no longer be approved, and the requester sees the note in the console

#### Scenario: Lapsed request
- **WHEN** an owner tries to approve a request made more than 24 hours earlier
- **THEN** the approval is refused with a message that the request has lapsed

#### Scenario: Requester is the owner
- **WHEN** a platform administrator who is also an owner of the organization tries to approve their own request
- **THEN** the approval is refused

### Requirement: Grants end early or lapse
An active owner SHALL be able to end an active grant at any time, and the requester SHALL be able to cancel a pending request or give up an active grant. A grant SHALL end by itself at its end time. An ended grant SHALL never become active again. Suspending or archiving the organization SHALL end its open grants.

#### Scenario: Owner ends a grant
- **WHEN** an owner ends an active grant while its holder is viewing a page
- **THEN** the holder's next request to the organization answers "not found", and the history records who ended it

#### Scenario: Grant runs out
- **WHEN** the end time of an active grant passes
- **THEN** the holder's next request to the organization answers "not found"

#### Scenario: Organization suspended
- **WHEN** a platform administrator suspends an organization with an active and a pending grant
- **THEN** both grants are ended and recorded as ended by the suspension

### Requirement: Grants are visible to the organization
The organization SHALL have a "Support access" page that lists every grant, past and present, with the requester, reason, duration, status, who decided and when it started and ended. Active owners SHALL see approve, deny and end actions. Holders of "view audit history" SHALL see the list without actions. Everyone else SHALL be refused (PRV-16).

#### Scenario: Owner sees a pending request
- **WHEN** an owner opens the Support access page while a request is pending
- **THEN** the request is listed with its reason and duration and approve and deny actions

#### Scenario: Auditor sees the list
- **WHEN** a person whose only role is a custom role holding "view audit history" opens the Support access page
- **THEN** the grants are listed without any action

#### Scenario: Learner refused
- **WHEN** a learner opens the Support access page
- **THEN** access is refused and no grant is shown

#### Scenario: Another organization's grant
- **WHEN** an owner of organization B sends an approval for a grant of organization A
- **THEN** the response is "not found" and the grant is unchanged

### Requirement: Read-only support view
While a grant is active, its holder SHALL be able to open the organization's pages with a fixed set of view permissions: viewing users, the permission matrix and the audit history. The set SHALL never include changing anything, exporting, or any learner content, and new permissions SHALL be excluded unless added to it on purpose (PRV-16).

#### Scenario: Opening the users list
- **WHEN** the holder of an active grant opens the organization's users page
- **THEN** the users are listed with no create, reset or edit controls

#### Scenario: Export refused
- **WHEN** the holder of an active grant asks to export the audit history
- **THEN** the request is refused

#### Scenario: Page outside the view set
- **WHEN** the holder of an active grant opens a page that needs a permission outside the view set, such as the organization profile form
- **THEN** access is refused and no data from that page is shown

### Requirement: Every change is refused during a support visit
The system SHALL refuse every request that could change data while the person acts under a support grant, whatever the page or permission, and SHALL record each refusal in the organization's history as a security event. The person's own account settings outside the organization SHALL be unaffected.

#### Scenario: Form submitted
- **WHEN** the holder of an active grant submits a period edit form for the organization
- **THEN** the request is refused, nothing changes, and a refused-change entry is recorded under the grant

#### Scenario: Own account
- **WHEN** the holder of an active grant changes their own password from their account settings
- **THEN** the change succeeds as for anyone else

### Requirement: Support visits show a banner
Every organization page opened under a support grant SHALL show a banner that cannot be dismissed. It SHALL say that this is a read-only support view, name the organization and the end time, and offer to leave the view.

#### Scenario: Banner
- **WHEN** the holder of an active grant opens the organization's dashboard
- **THEN** a banner states the read-only support view and the grant's end time in the organization's time zone, with a "Leave support view" action

### Requirement: Support visits are recorded
Every organization page or file opened under a support grant SHALL be recorded in the organization's audit history with the holder as actor, the page opened and the grant (AUD-06, AUD-08).

#### Scenario: Two pages
- **WHEN** the holder of an active grant opens the users page and then the audit history
- **THEN** two visit entries are recorded, each naming the page and carrying the grant

#### Scenario: Owner reviews the visits
- **WHEN** an owner filters the audit history by the support group of actions
- **THEN** the request, the approval, each visit and the end of the grant are listed in order

### Requirement: Platform staff see their own grants
The console SHALL list a platform staff member's own grants with organization, status, start and end, and the owner's note when denied. It SHALL offer "Open" for an active grant and "Cancel" for a pending one. It SHALL NOT list other staff members' grants to platform support.

#### Scenario: Active grant
- **WHEN** a platform support person with an approved grant opens their grants in the console
- **THEN** the grant is listed as active with its end time and an "Open" action that leads to the organization's dashboard
