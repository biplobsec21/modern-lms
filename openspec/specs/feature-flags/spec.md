# feature-flags Specification

## Purpose

Decides which optional modules of the platform are switched on for each organization: a fixed catalogue of modules, a platform default and lock for each, the organization's own choice, and the refusal of a module's pages while it is off (ORG-11, spec section 5.1).

## Requirements

### Requirement: Module catalogue
The system SHALL define the optional modules as a fixed, code-defined catalogue with one or more flags for every optional module of spec section 5.1. Every flag SHALL have a stable key, a label, the requirement groups it controls and a default state. Nobody SHALL be able to add, rename or remove flags from a page. Passkeys SHALL have no flag: they are a sign-in factor of the account, used before any organization is known (ORG-11).

#### Scenario: Catalogue contents
- **WHEN** the catalogue is listed
- **THEN** it holds exactly these flags, with these defaults:
  - on: `peer-assessment`, `packaged-content`, `lti-platform`, `standards-import`, `retrieval-practice`, `offline-access`, `automation-rules`;
  - off: `learner-support-records`, `guardian-access`, `self-registration`, `enterprise-identity`, `social-sign-in`, `discussion-forums`, `direct-messaging`, `sis-sync`, `live-classroom`, `ai-features`, `gamification`, `messaging-channels`, `commerce`, `plan-billing`, `verifiable-credentials`, `vocational-suite`, `remote-proctoring`, `custom-domain`.

#### Scenario: Passkeys
- **WHEN** the catalogue is listed
- **THEN** it holds no flag for passkeys, and passkeys work the same whatever any flag is set to

#### Scenario: Unknown flag
- **WHEN** a request names a flag key that is not in the catalogue
- **THEN** the response is "not found" and nothing changes

### Requirement: Availability of a module
A module SHALL be available only once the platform contains it. A module that is not available SHALL be off for every organization, whatever default, lock or choice is stored for it, and SHALL NOT be shown to organizations. Platform administrators SHALL still see it, marked as not built, and SHALL be able to prepare its default and lock.

#### Scenario: Module not built yet
- **WHEN** the platform default of a module that is not available is set to on
- **THEN** the module is still off for every organization, and no organization's features page lists it

#### Scenario: Module becomes available
- **WHEN** a module whose platform default was prepared as off and locked becomes available
- **THEN** it is off and locked for every organization from the first request

### Requirement: Platform default and lock
A platform administrator SHALL be able to set, for each flag, the platform default (on or off) and whether the flag is locked. A flag the platform has never set SHALL use its catalogue default and be unlocked. A locked flag SHALL have the platform's state in every organization (ORG-11).

#### Scenario: Default changed
- **WHEN** a platform administrator sets the default of "gamification" to on
- **THEN** every organization that has made no choice of its own has gamification on

#### Scenario: Flag locked off
- **WHEN** a platform administrator sets "ai-features" to off and locked
- **THEN** AI features are off in every organization, including one that had switched them on

### Requirement: Platform features page
The system SHALL provide a features page in the platform console that lists every flag with its catalogue default, platform default, lock and availability. Only platform administrators SHALL open it or change a flag; platform support and everyone without a platform role SHALL be answered "not found". Changing a flag SHALL require a recently confirmed password.

#### Scenario: Platform support
- **WHEN** a platform support person opens the platform features page or sends a change to a flag
- **THEN** the response is "not found" and the flag is unchanged

#### Scenario: Organization owner
- **WHEN** an organization owner with no platform role sends a change to a platform flag
- **THEN** the response is "not found" and the flag is unchanged

#### Scenario: Password not confirmed recently
- **WHEN** a platform administrator who has not confirmed their password recently changes a flag
- **THEN** they are asked for their password first, and the flag changes only after they confirm it

### Requirement: Organization choice
A person holding the "manage features" permission SHALL be able to switch an available, unlocked flag on or off for their organization. The choice SHALL apply to that organization only and SHALL stay in force when the platform default later changes. Anyone without the permission SHALL be refused and SHALL be shown no link to the features page.

#### Scenario: Owner switches a module on
- **WHEN** an owner switches "direct-messaging" on while it is available, unlocked and off by default
- **THEN** direct messaging is on in that organization and still off in every other organization

#### Scenario: Default changes after a choice
- **WHEN** an organization has switched a module on and the platform default is later set to off without a lock
- **THEN** the module stays on in that organization

#### Scenario: Teacher refused
- **WHEN** a teacher opens the features page or sends a change to a flag
- **THEN** the request is refused and nothing changes

#### Scenario: Another organization's address
- **WHEN** an owner of organization B sends a flag change to organization A's address
- **THEN** the response is "not found" and organization A's flags are unchanged

### Requirement: Locked and platform-only flags cannot be changed by organizations
The system SHALL refuse an organization's change to a flag the platform has locked, with a message that the platform manages it. The organization's earlier choice SHALL be kept and SHALL apply again when the lock is removed. The `plan-billing` flag SHALL be platform-only: it SHALL never be listed for, or changed by, an organization.

#### Scenario: Change to a locked flag
- **WHEN** an owner sends a change to a flag the platform has locked
- **THEN** the change is refused with a message and the flag is unchanged

#### Scenario: Lock removed
- **WHEN** an organization had switched a module on, the platform locked it off, and the platform later removes the lock
- **THEN** the module is on again in that organization

#### Scenario: Platform-only flag
- **WHEN** an owner sends a change to "plan-billing"
- **THEN** the response is "not found" and nothing changes

### Requirement: Organization features page
The system SHALL provide a features page inside the organization's address for holders of "manage features". It SHALL list only available flags that organizations may change, each with its label, its state and where the state comes from: the platform default, the organization's own choice, or a platform lock. A locked flag SHALL be shown read-only.

#### Scenario: No module available
- **WHEN** an owner opens the features page while no module is available
- **THEN** the page says that no optional features are available yet

#### Scenario: Locked module
- **WHEN** an owner opens the features page while an available module is locked on by the platform
- **THEN** the module is shown as on, marked as managed by the platform, with no control to change it

### Requirement: Resolving the state of a module
The system SHALL resolve whether a module is on for an organization in this order: off when the module is not available; otherwise the platform's state when the flag is locked; otherwise the organization's choice when it has made one; otherwise the platform default; otherwise the catalogue default. A change at either level SHALL take effect on the next request.

#### Scenario: No settings at all
- **WHEN** neither the platform nor the organization has set an available flag
- **THEN** the module has its catalogue default

#### Scenario: Next request
- **WHEN** an owner switches a module off while a member has one of its pages open
- **THEN** that member's next request to the module is answered "not found"

### Requirement: A module that is off does not respond
Every route of an optional module SHALL answer "not found" while the module is off for the organization in the address, whatever permissions the person holds. Page data SHALL list the modules that are on for the current organization, so that links and controls of a module that is off are not shown. The list SHALL hold nothing about any other organization.

#### Scenario: Module off
- **WHEN** an owner requests a page of a module that is off in their organization
- **THEN** the response is "not found"

#### Scenario: Module on in one organization only
- **WHEN** a person who belongs to organizations A and B, where a module is on in A and off in B, opens a page in B
- **THEN** the page data does not list the module, and the module's pages under B's address answer "not found"

#### Scenario: Module on
- **WHEN** a member with the needed permission requests a page of a module that is on in their organization
- **THEN** the page is served
