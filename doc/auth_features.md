# Authentication Features

This document summarizes the authentication-related features implemented in this API.

## Core Authentication

### Registration

- Endpoint: `POST /api/register`
- Validates:
  - `name`
  - `email`
  - `password`
  - `password_confirmation`
  - `device_name`
- Creates a new user with:
  - `is_active = false`
  - `is_trashed = false`
- Does not issue a Sanctum token on registration
- Dispatches Laravel's `Registered` event
- Sends an email verification notification
- Returns a success message instructing the user to verify their email

### Login

- Endpoint: `POST /api/login`
- Validates:
  - `email`
  - `password`
  - `device_name`
- Issues a Sanctum personal access token with ability:
  - `access-api`
- Login is blocked if:
  - credentials are invalid
  - the user is trashed
  - the user's email is not verified
  - the user is inactive

### Authenticated Profile

- Endpoint: `GET /api/user`
- Requires:
  - `auth:sanctum`
  - token ability `access-api`
  - approved account status
- Returns the authenticated user's profile data

### Logout

- Endpoint: `POST /api/logout`
- Requires:
  - `auth:sanctum`
  - token ability `access-api`
  - approved account status
- Deletes the current Sanctum access token

## Email Verification

### Send Verification Email Again

- Endpoint: `POST /api/email/verification-notification`
- Accepts:
  - `email`
- Sends a verification email if:
  - the user exists
  - the user is not verified
  - the user is not trashed
- Uses a generic response message

### Verify Email

- Endpoint: `GET /api/email/verify/{id}/{hash}`
- Requires a signed URL
- Verifies the email hash
- Marks `email_verified_at`
- Activates the account by setting:
  - `is_active = true`
- Returns a success message and user verification status

## Account Approval Rules

Approval is based on email verification.

A user is considered approved for protected API access only when:

- `email_verified_at` is not null
- `is_active = true`
- `is_trashed = false`

Protected API routes use the `approved` middleware to enforce this.

## Password Reset

### Forgot Password

- Endpoint: `POST /api/forgot-password`
- Accepts:
  - `email`
- Uses Laravel's password broker to send a reset link
- Uses a generic success message to avoid email enumeration
- Returns `429` if password reset requests are throttled

### Reset Password

- Endpoint: `POST /api/reset-password`
- Accepts:
  - `token`
  - `email`
  - `password`
  - `password_confirmation`
- Uses Laravel's password broker to validate the token
- Resets the password
- Regenerates `remember_token`
- Revokes all existing Sanctum tokens for that user

## Admin OTP Password Reset

### Send OTP

- Endpoint: `POST /api/userSendOtp/{id}`
- Admin-only
- Requires:
  - `auth:sanctum`
  - token ability `access-api`
  - approved account
  - `admin` middleware
- Only works for:
  - non-trashed users
  - verified users
- Generates a 6-digit OTP
- Stores the hashed OTP in `password_reset_tokens`
- Sends the OTP to the user's email
- Reuses the normal `POST /api/reset-password` endpoint by passing the OTP as the `token`

### OTP Throttling

- OTP sending respects the password reset throttle window from `config/auth.php`
- If throttled, the API returns:
  - a message
  - `wait_seconds`

### OTP Restrictions

- OTP cannot be sent to an unverified user
- Non-admin users cannot send OTPs

## OTP Audit Logging

### Audit Storage

- Table: `user_otp_audit_logs`
- Tracks:
  - admin user
  - target user
  - target email
  - status
  - wait time when throttled
  - IP address
  - user agent
  - metadata
  - timestamps

### Logged OTP Send States

- `sent`
- `blocked_unverified`
- `throttled`

### OTP Audit Listing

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
- Returns paginated audit log records with admin and target user info

## User Management Features Related to Authentication

### User Status Flags

The user model includes:

- `is_active`
- `is_admin`
- `is_trashed`

These flags affect authentication and admin operations.

### Trashed Users

- Trashed users cannot log in
- Trashed users are excluded from normal user list APIs
- Trashed users appear in the deleted-user list

### Admin-Only User Operations

The following endpoints are admin-only:

- `GET /api/userDeletedList`
- `GET /api/userOtpAuditList`
- `POST /api/userCreate`
- `POST /api/userSendOtp/{id}`
- `PUT /api/userUpdate/{id}`
- `PUT /api/userRestore/{id}`
- `DELETE /api/userDelete/{id}`
- `DELETE /api/userDeletePermanently/{id}`

## Middleware and Guards

### Sanctum

- API authentication uses Laravel Sanctum
- Issued tokens include the `access-api` ability

### Custom Middleware

- `approved`
  - blocks users who are unverified
  - blocks inactive users
  - blocks trashed users
- `admin`
  - restricts admin-only routes to `is_admin = true`

## Mail-Based Authentication Notifications

The system sends:

- email verification notifications
- password reset link emails
- admin-generated OTP emails

Current local environment note:

- `MAIL_MAILER=log`
- emails are written to Laravel logs unless a real mail transport is configured
