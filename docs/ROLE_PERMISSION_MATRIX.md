# Venscora LK role and permission matrix

The original use-case and workflow references define three roles. Authorization is enforced in WorkspaceController before the requested operation; navigation only reflects those server-side rules.

| Capability | Admin | Buyer | Reviewer |
|---|---:|---:|---:|
| Sign in / sign out | Yes | Yes | Yes |
| Open account administration | Yes | No | No |
| View suppliers | No | Yes | Yes |
| Create or update suppliers | No | Yes | No |
| View quotation rounds | No | Yes | Yes |
| Create quotation rounds | No | Yes | No |
| Capture offer revisions | No | Yes, until profile approval locks the round | No |
| Download private evidence | No | Yes | Yes |
| Create scoring-profile drafts | No | Yes, until the round is locked | No |
| Return or approve profiles | No | No | Yes |
| Run weighted evaluation | No | Yes | No |
| View comparisons and reports | No | Yes | Yes |
| Save reviewer decisions | No | No | Yes |

## Navigation verification

- Admin navigation exposes only Users and the account-management workspace.
- Buyer and Reviewer navigation exposes Dashboard, Suppliers and Quotation rounds.
- Unauthorized direct requests are rejected by the controller role checks; hiding a link is not the enforcement mechanism.
- Admin dashboard requests redirect to admin.users, matching the original requirement that Admins manage accounts only.

## Protected actions

EnsureActiveUser rejects inactive sessions. All state-changing forms use CSRF protection. Supplier, round, offer, profile, evaluation, decision, evidence and user-update routes are behind authentication and the active-user middleware.
