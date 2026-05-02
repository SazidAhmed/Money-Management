# User Features

This document summarizes the user-related features implemented in this API.

## User Model Fields

The user entity currently includes the following important fields:

- `id`
- `name`
- `email`
- `password`
- `email_verified_at`
- `is_active`
- `is_admin`
- `is_trashed`
- `remember_token`
- `created_at`
- `updated_at`

## User Resource Output

User responses return:

- `id`
- `name`
- `email`
- `is_active`
- `is_admin`
- `is_trashed`
- `email_verified_at`
- `created_at`
- `updated_at`

## User Status Flags

### `is_active`

- Controls whether the account is active
- Verified users are activated automatically during email verification
- Inactive users cannot log in
- Inactive users cannot access approved protected routes

### `is_admin`

- Controls access to admin-only user management APIs
- Only admin users can create, update, trash, restore, permanently delete users, send OTPs, and view OTP audit logs

### `is_trashed`

- Implements the soft-delete style workflow for users
- Trashed users:
  - cannot log in
  - cannot access approved protected routes
  - are excluded from the normal user list
  - appear in the deleted-user list

## User Listing

### Active User List

- Endpoint: `GET /api/userList`
- Requires:
  - `auth:sanctum`
  - token ability `access-api`
  - approved account status
- Returns only non-trashed users

### Filters

Supported query parameters:

- `search`
  - searches by `name` or `email`
- `is_active`
- `is_admin`
- `per_page`
- `page`

### Response Shape

Returns:

- `users`
- `meta`
  - `current_page`
  - `last_page`
  - `per_page`
  - `total`

## Deleted User Listing

- Endpoint: `GET /api/userDeletedList`
- Admin-only
- Returns only trashed users
- Supports:
  - `search`
  - `is_active`
  - `is_admin`
  - `per_page`
  - `page`

## Single User Fetch

- Endpoint: `GET /api/userGetById/{id}`
- Requires:
  - `auth:sanctum`
  - token ability `access-api`
  - approved account status
- Returns only non-trashed users

## User Creation

- Endpoint: `POST /api/userCreate`
- Admin-only
- Validates:
  - `name`
  - `email`
  - `password`
  - `password_confirmation`
  - optional `is_active`
  - optional `is_admin`
  - optional `is_trashed`
- Returns:
  - success message
  - created user

## User Update

- Endpoint: `PUT /api/userUpdate/{id}`
- Admin-only
- `throttle:api` is disabled for this route
- Updates only non-trashed users
- Validates optional fields:
  - `name`
  - `email`
  - `password`
  - `password_confirmation`
  - `is_active`
  - `is_admin`
  - `is_trashed`
- Returns:
  - success message
  - updated user

## User Trash Flow

### Move User to Trash

- Endpoint: `DELETE /api/userDelete/{id}`
- Admin-only
- Works on non-trashed users
- Does not remove the row from the database
- Sets:
  - `is_trashed = true`
- Deletes all Sanctum tokens for that user

### Restore User

- Endpoint: `PUT /api/userRestore/{id}`
- Admin-only
- Works on trashed users
- Sets:
  - `is_trashed = false`
- Returns:
  - success message
  - restored user

### Delete User Permanently

- Endpoint: `DELETE /api/userDeletePermanently/{id}`
- Admin-only
- Works on trashed users only
- Deletes all Sanctum tokens for that user
- Removes the user from the database permanently

## User Access Rules

### Authenticated Approved Users

The following user-related APIs are available to authenticated, approved users:

- `GET /api/userList`
- `GET /api/userGetById/{id}`

### Admin-Only User Management APIs

The following are restricted to admin users:

- `GET /api/userDeletedList`
- `GET /api/userOtpAuditList`
- `POST /api/userCreate`
- `POST /api/userSendOtp/{id}`
- `PUT /api/userUpdate/{id}`
- `PUT /api/userRestore/{id}`
- `DELETE /api/userDelete/{id}`
- `DELETE /api/userDeletePermanently/{id}`

## Admin OTP Support for Users

### Send OTP to a User

- Endpoint: `POST /api/userSendOtp/{id}`
- Admin-only
- Works only for:
  - non-trashed users
  - verified users
- Generates a 6-digit OTP
- Stores the hashed OTP in `password_reset_tokens`
- Sends the OTP to the user's email
- Returns a success message when sent

### OTP Throttle Handling

- Reuses the password reset throttle configuration
- If an OTP was sent too recently, the API returns:
  - a message
  - `wait_seconds`

### OTP Send Restrictions

- Cannot send OTP to an unverified user
- Cannot send OTP to a trashed user
- Non-admin users cannot send OTPs

## OTP Audit Logging Under User Management

### Audit Storage

Table: `user_otp_audit_logs`

Stored fields include:

- `admin_user_id`
- `target_user_id`
- `target_email`
- `status`
- `wait_seconds`
- `ip_address`
- `user_agent`
- `meta`
- timestamps

### Audit Status Values

- `sent`
- `blocked_unverified`
- `throttled`

### OTP Audit List

- Endpoint: `GET /api/userOtpAuditList`
- Admin-only
- Supports filters:
  - `user_id`
  - `admin_user_id`
  - `status`
  - `date_from`
  - `date_to`
  - `per_page`
  - `page`
- Returns:
  - `logs`
  - pagination `meta`

Each log entry includes:

- admin user info
- target user info
- status
- throttle wait time
- IP address
- user agent
- metadata
- creation time

## User-Related Security and State Enforcement

- Trashed users are excluded from normal read/update flows
- Trashed users cannot log in
- Trashed users cannot access approved protected routes
- Unverified users cannot receive admin reset OTPs
- Verified users are automatically activated when their email is verified
- Deleting or resetting a user password revokes their Sanctum tokens where applicable

## Notes

- User list and deleted-user list are paginated
- Update and get-by-id routes intentionally keep your existing route naming style
- Some user management actions are closely tied to authentication state, but this document focuses on the user-management surface and user lifecycle behavior
