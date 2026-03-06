# Gerwazy Current Capabilities

This document describes the features that are currently implemented in the application.
It intentionally excludes roadmap or planned functionality.

## Product strengths
- Controlled AI access: users can only use models explicitly approved by administrators.
- Practical daily workflow: persistent chat and transcription history in one dashboard.
- Admin governance: registration, model catalog, prompt library, and diagnostics are centrally managed.
- Operational visibility: OpenAI usage/costs dashboard plus searchable application logs.

## Functional capabilities

### Private Chat
- Create and continue conversations with approved OpenAI chat models.
- Set or adjust initial system instruction for conversation behavior.
- Search and insert prompt templates from enabled prompt library entries.
- Edit the latest user message and regenerate assistant response.
- View model and token usage for the latest assistant answer.
- Save chat sessions and reopen them from dashboard history.
- Manage saved chats in dashboard table:
  - search,
  - sorting by key columns,
  - pagination,
  - deletion.

### Audio Transcription
- Upload audio/video inputs (current validation scope) with 25 MB max size.
- Select language and approved transcription model.
- Run transcription with compatibility fallback when needed (ffmpeg-based normalization path).
- Store transcription text and metadata:
  - duration,
  - word count,
  - character count,
  - selected model,
  - language,
  - estimated cost.
- Browse saved transcriptions from dashboard.
- Open transcription details page with audio playback/download.
- Delete transcription records.

### Prompt Library (prompts.chat)
- Import templates from popular external source `f/prompts.chat` (GitHub CSV).
- Default source URL:
  - `https://raw.githubusercontent.com/f/prompts.chat/main/prompts.csv`
- Source is configurable via `PROMPTS_LIBRARY_URL`.
- If remote source is unavailable, local fallback prompt CSV is used.
- Enabled templates are available directly in Chat Arena.

### Account and profile
- Login/logout, password reset, email verification (Laravel auth flow).
- Profile update and password change.
- Account deletion.

## Administrator capabilities

All admin capabilities are protected by `manage-app-settings` authorization (admin role).

### Access and registration
- Enable/disable public registration.
- Review pending users and approve accounts.
- Registration defaults to disabled.
- New users are created as not approved and cannot log in until approved.

### Model governance
- Open model management panel.
- Sync model list from OpenAI.
- Create manual models.
- Edit model details and pricing metadata.
- Enable/disable models for end-user usage.
- Delete models.
- Track model state:
  - enabled/disabled,
  - available/not available in API,
  - source (from OpenAI or manual),
  - sync timestamp.

### Prompt governance
- Import prompt templates from external source.
- Default external source is `f/prompts.chat` GitHub CSV.
- Use fallback prompt source if remote import is unavailable.
- Search/filter prompt templates.
- Edit prompt name/content.
- Enable/disable prompt availability in Chat Arena.

### Diagnostics and monitoring
- OpenAI usage and cost dashboards for selectable windows (1/7/30 days).
- Cost breakdown by line item.
- Completion usage breakdown by model.
- Search and filter application logs by severity and query.
- Paginate and inspect full log entry content.

## Guardrails and reliability behavior
- Per-user authorization for chat/transcription resources.
- Chat and transcription rate limiting to reduce abuse and API pressure.
- Chat request compatibility retries for certain OpenAI parameter mismatches.
- Transcription fallback conversion path for decode/format errors when applicable.
- Health endpoint available at `GET /up`.

## Not in scope (not implemented today)
- Calendar/task/contact management.
- Email inbox integration.
- Third-party app automations.
- Push notifications system.
- Generic analytics dashboards beyond current diagnostics pages.
