# Spec Delta

## ADDED Requirements

### Requirement: Member and access events are audited
The system SHALL record an organization audit entry when a member profile or learner number is changed, an external identifier is added, changed, removed or revealed, the member or second-factor settings change, a view-as starts, ends, opens a page or is refused a change, and a member's account is anonymized. Identifier values SHALL never be recorded.

#### Scenario: Identifier changed
- **WHEN** an administrator changes a member's national ID
- **THEN** one entry records the administrator, the member and the type, with both values hidden

#### Scenario: Extra role marked
- **WHEN** an owner marks the teacher role as requiring a second factor
- **THEN** one entry records it

## MODIFIED Requirements

### Requirement: Account and security actions are audited
The system SHALL record an audit entry for: sign-in succeeded, failed or blocked after too many attempts; sign-out; password changed, reset by passcode or by a platform administrator, or set for the first time; mobile number verified or changed; second factor added, confirmed, removed or reset; recovery codes generated or used; sessions revoked; account suspended or reactivated; data downloaded; deletion requested, cancelled, refused or carried out; account looked up by platform staff (AUD-01, AUD-06).

#### Scenario: Failed sign-in
- **WHEN** someone enters a wrong password for a mobile number
- **THEN** a sign-in failure is recorded with the mobile number as entered, the address it came from and the time, and no password

#### Scenario: Two-factor disabled
- **WHEN** a person turns off two-factor authentication
- **THEN** an entry records it with that person as actor

#### Scenario: Factor reset
- **WHEN** a platform administrator resets a person's second factors with a reason
- **THEN** one platform entry records the administrator, the person and the reason

#### Scenario: Failed learner-number sign-in
- **WHEN** someone enters a wrong password for a learner number
- **THEN** a sign-in failure is recorded with the number as entered and the organization's slug, and no password
