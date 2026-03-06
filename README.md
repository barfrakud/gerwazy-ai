# Gerwazy

Laravel + Livewire application for OpenAI chat and audio transcription, built as a technical portfolio project focused on CI/CD, containerized runtime, and operational discipline.

## Short Project Overview

Gerwazy combines application features with infrastructure work:
- user-facing AI workspace (chat, transcription, prompt library),
- strict admin governance over model access and registration,
- production-oriented delivery path: quality gates, container image build, registry push, staging/prod deployment, smoke checks.

## Key Goals / Scope

- Build and run a real Laravel app with role-based admin controls.
- Implement repeatable CI/CD instead of host-side "build on server".
- Separate local development from runtime deployment architecture.
- Document operational decisions and deployment procedures in `/docs`.

## Tech Stack

- Backend: PHP 8.2, Laravel 11, Livewire 3, OpenAI PHP SDK
- Frontend build: Vite, Tailwind, Node.js 22
- Datastores: MySQL 8, Redis 7 (runtime compose), SQLite (CI test environment)
- Containers: Docker, Docker Compose, Laravel Sail (local dev)
- CI/CD: Jenkins pipeline (`Jenkinsfile`)

## Architecture / Environment

- Local development uses [docker-compose.yml](./docker-compose.yml) (Sail + MySQL, optional phpMyAdmin profile).
- Runtime deployment uses [docker-compose.prod.yml](./docker-compose.prod.yml) with dedicated services:
  - `app` (HTTP),
  - `worker` (queue),
  - `scheduler` (cron-like jobs),
  - `mysql`, `redis`.
- Production image is built from [docker/Dockerfile.prod](./docker/Dockerfile.prod) (multi-stage: Composer deps, frontend build, PHP Apache runtime).
- Health endpoint used in pipeline and deploy scripts: `GET /up`.

## CI/CD And Deployment Overview

Primary pipeline is implemented in [Jenkinsfile](./Jenkinsfile):

- Quality gate on build agent (`docker-builder`):
  - toolchain validation,
  - isolated CI env preparation via [scripts/ci/prepare-env.sh](./scripts/ci/prepare-env.sh),
  - `composer install`, `npm ci`,
  - `pint --test`, `php artisan test`, `npm run build`.
- Container build and release:
  - image build from `docker/Dockerfile.prod`,
  - multi-arch push (`linux/amd64`, `linux/arm64`) to private registry,
  - archived build metadata (`build/ci-image.env`).
- CD flow:
  - staging deploy on `main` via SSH script [scripts/cd/deploy-staging.sh](./scripts/cd/deploy-staging.sh),
  - production deploy via [scripts/cd/deploy-production.sh](./scripts/cd/deploy-production.sh),
  - manual approval gate for production in `manual` mode (or tag-based mode with `v*` branches),
  - smoke checks against `/up`.

## Security / Secrets Hygiene

Before any public release, run this minimum checklist:
- keep runtime secrets only in private env files and secret managers (never in git),
- run local scan: `npm run scan:secrets`,
- enable local pre-commit hook scan: `bash scripts/security/install-hooks.sh`,
- if you wire secret scanning into Jenkins, fail the pipeline on any detected leak,
- rotate exposed credentials immediately if any leak is suspected.

Recommended `gitleaks` installation examples:
- Linux/macOS package managers: install `gitleaks` from your preferred package source,
- Manual binary: download from official releases and place it in your `PATH`.

If your project had a previous secret leak, follow the publication guide:
- [docs/manuals/security-secrets-hygiene.md](./docs/manuals/security-secrets-hygiene.md)

## Repository / Documentation Structure

- [docs/current-capabilities.md](./docs/current-capabilities.md) - implemented product capabilities
- [docs/manuals/ci-cd-pipeline.md](./docs/manuals/ci-cd-pipeline.md) - CI/CD architecture and rollout plan
- [docs/manuals/ci-cd/runbook-cd-operations.md](./docs/manuals/ci-cd/runbook-cd-operations.md) - staging/prod operational runbook
- [docs/manuals/ci-cd/vps-layout.md](./docs/manuals/ci-cd/vps-layout.md) - recommended VPS directory/layout model
- [docs/manuals/security-secrets-hygiene.md](./docs/manuals/security-secrets-hygiene.md) - secure publication and secret-handling checklist

## Why This Project Matters (DevOps / Linux Engineer)

- Shows end-to-end delivery thinking: from source code to image artifact to staged rollout.
- Uses Linux-native automation patterns (shell scripts, SSH-based deploy, health checks, rollback-ready image references).
- Distinguishes development ergonomics from runtime reliability (separate compose files and deployment model).
- Treats documentation as part of engineering output, not an afterthought.

## Screenshots

### Jenkins CD Flow (manual production gate)

![Jenkins pipeline with production approval step](resources/img/jenkins-pipeline-production-approval.png)

Pipeline run showing end-to-end flow with manual approval before production deploy.

### Container Artifact Validation (multi-arch)

![Docker multi-arch manifest inspection](resources/img/registry-multiarch-manifest.png)

Image manifest check confirming published platforms (`linux/amd64` and `linux/arm64`).

### Runtime Health (staging)

![Staging docker compose service status](resources/img/runtime-staging-compose-ps.png)

Runtime services on staging (`app`, `worker`, `scheduler`, `mysql`, `redis`) after deploy.

### Runtime Health (production)

![Production docker compose service status](resources/img/runtime-production-compose-ps.png)

Runtime services on production with healthy core dependencies.

### Application UI - Login

![Gerwazy login screen](resources/img/app-login-screen.png)

Authentication entry point for user and admin access.

### Admin UI - Model Governance

![Admin models panel with approvals](resources/img/admin-model-governance.png)

Admin panel for model sync, approval state, and usage control by model type.

### Admin UI - OpenAI Diagnostics

![OpenAI diagnostics and application logs](resources/img/admin-openai-diagnostics.png)

Operational dashboard for usage/cost overview and searchable application logs.

## Additional Docs

For operational details and step-by-step procedures, start in [`docs/manuals`](./docs/manuals) and use README as a high-level overview.
