# access-control Specification

## Purpose

Decides what each person may do inside an organization: a fixed catalogue of permissions, system role templates and custom roles that bundle them, and role assignments within each organization, with one authorization order that every page, action, download and job follows.

## Requirements

### Requirement: Permission catalogue
The system SHALL define organization permissions as a fixed, code-defined catalogue. Every permission SHALL have a stable key, a group and a label. Organizations SHALL NOT be able to add permissions. The catalogue SHALL hold no platform-level permission and no wildcard or "all permissions" entry (ROL-01, ROL-06, ROL-07).

#### Scenario: Catalogue is the only source
- **WHEN** a role is saved with a permission key that is not in the catalogue
- **THEN** the save is refused and nothing changes

#### Scenario: No implied permissions
- **WHEN** a person holds every permission of a group except one listed as separate, such as "manage roles"
- **THEN** the person is refused the action that needs that separate permission

### Requirement: System role templates
These system roles SHALL be available in every organization: owner, administrator, training manager, teacher, assistant/assessor, learner, guardian, internal verifier, external verifier, workplace supervisor, employer contact, observer, applicant and invigilator. Their permissions are defined by the platform. An organization SHALL NOT be able to rename, edit or delete them (ROL-02).

#### Scenario: Template is read-only
- **WHEN** an owner tries to change the permissions of the administrator template or delete the teacher template
- **THEN** the request is refused and the template is unchanged

#### Scenario: Templates present in a new organization
- **WHEN** an operator creates an organization
- **THEN** all system roles are available to assign in it

#### Scenario: Template change on deploy
- **WHEN** a release gives a template a new permission
- **THEN** every organization's holders of that template have the permission after the release, with no change by the organizations

### Requirement: Custom roles
A person holding the "manage roles" permission SHALL be able to create a custom role by cloning a system template or an existing custom role, naming it and choosing its permissions. They SHALL be able to rename and edit custom roles, and to delete a custom role that nobody holds.

- A custom role SHALL belong to one organization and SHALL NOT be visible or assignable in any other.
- Custom role names SHALL be unique within the organization and SHALL NOT repeat a system role's name (ROL-03).

#### Scenario: Auditor role
- **WHEN** an owner clones the observer template as "Auditor", adds "view audit history" and "export audit history", and grants it to a person
- **THEN** that person can open and export the organization's audit history and nothing else that the role does not grant

#### Scenario: Role still held
- **WHEN** an owner deletes a custom role that one person still holds
- **THEN** the deletion is refused with a message naming how many people hold it

#### Scenario: Without the permission
- **WHEN** an administrator without "manage roles" opens the new-role page or submits a role
- **THEN** the request is refused

#### Scenario: Another organization's role
- **WHEN** a request edits, deletes or grants a custom role that belongs to another organization
- **THEN** the request answers "not found" and nothing changes

### Requirement: No granting beyond your own permissions
The system SHALL refuse any role edit or role grant that would give someone a permission the acting person does not hold, including when the acting person holds "manage roles" (ROL-06).

#### Scenario: Adding a permission you lack
- **WHEN** a person who holds "manage roles" but not "export audit history" adds "export audit history" to a custom role
- **THEN** the save is refused and the role is unchanged

#### Scenario: Granting a stronger role
- **WHEN** an administrator grants the owner role, or any role holding a permission the administrator lacks
- **THEN** the grant is refused

### Requirement: Role assignments within an organization
The system SHALL grant permissions only through roles that a person holds in an organization. A person MAY hold several roles in one organization and different roles in different organizations. A role SHALL apply to the whole organization. Holding a role in one organization SHALL grant nothing in another (ROL-04).

#### Scenario: Several roles
- **WHEN** a person holds both teacher and learner in one organization
- **THEN** they have the permissions of both roles there

#### Scenario: Different organizations
- **WHEN** a person is administrator in organization A and learner in organization B
- **THEN** every administrator action in organization B is refused to them

### Requirement: Authorization order
Every authorization decision on page data, actions, downloads and background work SHALL check, in order:

1. an active membership in the record's organization, else an active support grant there;
2. the permission there: a member's roles, or the read-only support set for a grant holder.

The decision SHALL deny when either check cannot be evaluated, such as a record with no organization or an unknown permission. Hiding a control SHALL NOT replace this check (ROL-08, ROL-12, PRV-16).

#### Scenario: Suspended membership with a role
- **WHEN** a person whose membership is suspended still holds the administrator role
- **THEN** every request to that organization answers "not found"

#### Scenario: Record from another organization
- **WHEN** an administrator of organization B requests an action on a user who belongs only to organization A
- **THEN** the request answers "not found"

#### Scenario: Unknown permission
- **WHEN** code asks whether a person holds a permission key that is not in the catalogue
- **THEN** the answer is "no" and the attempt is reported as an error

#### Scenario: Grant holder asks for a write permission
- **WHEN** code asks whether the holder of an active support grant holds "update organization"
- **THEN** the answer is "no"

#### Scenario: Grant in another organization
- **WHEN** code asks whether the holder of an active support grant for organization A may view users in organization B
- **THEN** the answer is "no"

### Requirement: Changes take effect on the next request
Granting or revoking a role, or editing a role's permissions, SHALL take effect on the affected people's next request, without them signing out (ROL-09).

#### Scenario: Role revoked while signed in
- **WHEN** an owner revokes a signed-in administrator's administrator role
- **THEN** the administrator's next request to a user-administration page is refused

### Requirement: Staff and learner in one organization
A person SHALL NOT use staff permissions on records about themselves. Where they are both staff and learner in the same organization, they SHALL see only learner views of their own records (ROL-13, business rule 13).

#### Scenario: Administrator who is also a learner
- **WHEN** a person who holds both administrator and learner roles opens their own user record in user administration, or tries to reset their own password or change their own roles there
- **THEN** the request is refused

### Requirement: Organization always has an owner
Every organization SHALL keep at least one active member holding the owner role. The following SHALL be refused:

- revoking the owner role from the last active holder;
- removing the last active holder from the organization;
- suspending the last active holder.

The owner role SHALL be granted only by a person who holds it.

#### Scenario: Last owner
- **WHEN** an owner revokes the owner role from the only owner of the organization
- **THEN** the request is refused with a message that the organization needs an owner

#### Scenario: Owner role granted by an administrator
- **WHEN** an administrator who is not an owner grants someone the owner role
- **THEN** the grant is refused

#### Scenario: Suspending the last active owner
- **WHEN** one of two owners suspends the other, and the remaining owner then tries to suspend themselves
- **THEN** the first suspension succeeds and the second is refused with a message that the organization needs an owner

#### Scenario: Suspended owner does not count
- **WHEN** an organization has two owners, one of them suspended, and the active owner revokes their own owner role
- **THEN** the request is refused with a message that the organization needs an owner

### Requirement: Permission matrix
The system SHALL show people holding "view permission matrix" a matrix of every catalogue permission against every role available in their organization: the system templates and the organization's own custom roles. The matrix SHALL mark which permissions each role grants and which permissions are separate (ROL-01).

#### Scenario: Matrix lists custom roles
- **WHEN** an owner opens the permission matrix after creating the "Auditor" custom role
- **THEN** the matrix shows the system templates and "Auditor", each with its permissions, and no other organization's roles

### Requirement: Role changes are audited
The system SHALL record an organization audit entry, with before and after values, when a custom role is created, edited or deleted, and when a role is granted to or revoked from a person. The entry SHALL name the role (ROL-09, AUD-01).

#### Scenario: Role granted
- **WHEN** an owner grants a person the teacher role
- **THEN** one audit entry records the owner as actor, the person as subject, and the role

#### Scenario: Custom role edited
- **WHEN** an owner adds "export audit history" to the "Auditor" role
- **THEN** one audit entry records the role's permission list before and after

### Requirement: Generated permission matrix tests
The automated test suite SHALL generate a case for every combination of system role template and catalogue permission. Each case SHALL assert the template's defined answer, and the suite SHALL include a person who is both staff and learner (TST-03, ROL-13).

#### Scenario: New permission without a decision
- **WHEN** a developer adds a permission to the catalogue without stating which templates hold it
- **THEN** the matrix test fails and names the permission
