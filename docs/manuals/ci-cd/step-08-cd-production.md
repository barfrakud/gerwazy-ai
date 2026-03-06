# Stage 8 - Enabling CD For Production

Production is a separate environment from staging, even if both run on the same VPS.

Short operational guide after rollout:
- [CD Runbook - Staging And Production](./runbook-cd-operations.md)

## Goal

Deploy to production the same artifact that was already verified on staging, with an additional approval gate.

## Target model (1 VPS, 2 environments)

- `staging.example.com` -> staging runtime (`/srv/gerwazy/runtime-staging`, port `127.0.0.1:8001`)
- `app.example.com` -> production runtime (`/srv/gerwazy/runtime-prod`, port `127.0.0.1:8000`)

Staging:
- auto deploy after `main`,
- restricted access with an IP allowlist,
- place for quick post-deploy checks.

Production:
- deploy after manual approval in Jenkins UI,
- public access without IP restriction.

## Step 1 - Prepare production runtime

On the VPS:

```bash
sudo mkdir -p /srv/gerwazy/runtime-prod
sudo cp /srv/gerwazy/repo/gerwazy/docker-compose.prod.yml /srv/gerwazy/runtime-prod/docker-compose.prod.yml
sudo cp /srv/gerwazy/repo/gerwazy/docker/runtime.env.example /srv/gerwazy/runtime-prod/runtime.env
sudo chown -R deploy-user:deploy-user /srv/gerwazy/runtime-prod
```

Fill `/srv/gerwazy/runtime-prod/runtime.env` with:
- `APP_KEY`
- DB passwords for the dedicated production database
- OpenAI keys
- `APP_URL=https://app.example.com`
- `ASSET_URL=https://app.example.com`

Important:
- do not use one shared DB for staging and production,
- do not use one shared Redis instance for staging and production.

## Step 2 - Production reverse proxy in aaPanel

The production vhost should point to:
- upstream: `http://127.0.0.1:8000`
- domain: `app.example.com`

Staging must remain separate:
- upstream: `http://127.0.0.1:8001`
- domain: `staging.example.com`

## Step 3 - Use the production deploy script

The repository already contains:
- `scripts/cd/deploy-production.sh`

The script defaults to:
- `RUNTIME_DIR=/srv/gerwazy/runtime-prod`
- `HEALTHCHECK_URL=https://app.example.com/up`

## Step 4 - Jenkinsfile: add the production stage (manual approval)

Add environment variables:
- `PRODUCTION_DEPLOY_ENABLED = 'true'`
- `PRODUCTION_DEPLOY_MODE = 'manual'` (`manual` or `tag`)
- `PRODUCTION_DEPLOY_HOST = 'app.example.com'`
- `PRODUCTION_RUNTIME_DIR = '/srv/gerwazy/runtime-prod'`
- `PRODUCTION_RUNTIME_ENV_FILE = 'runtime.env'`
- `PRODUCTION_COMPOSE_FILE = 'docker-compose.prod.yml'`
- `PRODUCTION_HEALTHCHECK_URL = 'https://app.example.com/up'`

Add stage `Deploy To Production`:
- condition: only on `main`, not on PRs, with `PRODUCTION_DEPLOY_ENABLED=true`,
- if `PRODUCTION_DEPLOY_MODE=manual`, add `input` as the Jenkins UI approval button,
- deploy over SSH in the same style as staging, but call `scripts/cd/deploy-production.sh`,
- to start, you can reuse the same SSH credential as staging (`staging-ssh-key`) if the user and host are the same.

## Step 5 - How manual release works in Jenkins UI

After a push to `main`:
1. the pipeline builds and publishes the image,
2. staging deploys automatically,
3. the pipeline pauses at `Deploy To Production` (`input`),
4. in Jenkins UI you click `Proceed` or `Abort`.

That is your release gate.

## Step 6 - Option to switch to release-driven deployment (tag `v*`)

Keep the same production stage, but change the mode:
- `PRODUCTION_DEPLOY_MODE='tag'`

Additionally:
- in Multibranch Pipeline enable `Discover tags`,
- make the stage condition deploy only for tags matching `v*`.

Example flow:
1. a commit on `main` passes CI and staging,
2. you create tag `v1.7.0` on the verified commit,
3. pushing the tag starts the pipeline and deploys production.

## Step 7 - Production validation

In `Deploy To Production` logs, confirm:
- `Deploy image: registry.example.com/gerwazy/app:<git-sha>`
- `Run migrations`
- `Smoke test`
- `Deployed digest(s)`

Additionally:

```bash
curl -f https://app.example.com/up
```

## Minimal rollback

Rollback means:
1. select the previous image tag or digest,
2. run `docker compose up -d` again on production with that image,
3. run the `/up` smoke test.

## Most common issue on the first production deploy

If you see:
- `failed to mkdir ... runtime-prod_app-storage/_data/logs: file exists`

it means the `runtime-prod_app-storage` volume has an inconsistent initial state.

Fix it only during the first empty production run:

```bash
cd /srv/gerwazy/runtime-prod
APP_IMAGE=registry.example.com/gerwazy/app:main docker compose --env-file runtime.env -f docker-compose.prod.yml down -v --remove-orphans
```

Then redeploy from Jenkins (`Build Now` and `Proceed` on the production gate).

## Acceptance criteria

This stage is complete only when:
- staging and production run as separate runtimes on separate domains,
- production deploy has a manual gate in Jenkins UI,
- you can switch the mode to `tag` without rewriting the pipeline,
- you know the rollback procedure to the previous digest.
