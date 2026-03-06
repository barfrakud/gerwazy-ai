# Stage 7 - Enabling CD For Staging

Staging is the first real consumer of the image from the private registry.
This is where you confirm that the artifact is actually deployable.

## Goal

Automatically deploy the validated image to the staging environment.

## Scope

After a merge to `main`:
1. Jenkins selects a specific image tag or digest.
2. Jenkins connects to the app server over SSH.
3. The runtime executes `docker compose pull`.
4. The runtime executes `docker compose up -d`.
5. Migrations are executed.
6. A smoke test runs against `GET /up`.

## What is already prepared in the repo

This repository already includes:
- stage `Deploy To Staging` in `Jenkinsfile`,
- remote deployment script `scripts/cd/deploy-staging.sh`,
- runtime compose file `docker-compose.prod.yml`,
- runtime environment template `docker/runtime.env.example`.

Initially the deploy stage was disabled:
- `STAGING_DEPLOY_ENABLED = 'false'`

After completing Stage 7 it can stay enabled:
- `STAGING_DEPLOY_ENABLED = 'true'`

## Migration note

If you previously deployed to `app.example.com`, treat that as transitional.
At this stage:
- staging moves to `staging.example.com`,
- production stays on `app.example.com` as described in Stage 8.

## Infrastructure context for your setup

In this project:
- Jenkins, the registry, and runtime live on the same VPS,
- staging is a logical runtime environment on that VPS,
- deployment goes from the build agent to the VPS over SSH,
- the runtime VPS is `arm64`, so the registry image must include a `linux/arm64` manifest,
- staging has its own domain: `staging.example.com`,
- staging has its own runtime directory: `/srv/gerwazy/runtime-staging`.

## Step 1 - Prepare staging runtime on the VPS

On the VPS you need:
- `/srv/gerwazy/runtime-staging/docker-compose.prod.yml`
- `/srv/gerwazy/runtime-staging/runtime.env`

If you have a repo checkout on the VPS at `/srv/gerwazy/repo/gerwazy`, the simplest method is:

```bash
sudo mkdir -p /srv/gerwazy/runtime-staging
sudo cp /srv/gerwazy/repo/gerwazy/docker-compose.prod.yml /srv/gerwazy/runtime-staging/docker-compose.prod.yml
sudo cp /srv/gerwazy/repo/gerwazy/docker/runtime.env.example /srv/gerwazy/runtime-staging/runtime.env
sudo chown -R deploy-user:deploy-user /srv/gerwazy/runtime-staging
```

Then fill `/srv/gerwazy/runtime-staging/runtime.env` with:
- `APP_KEY`
- DB passwords
- OpenAI keys
- `APP_URL=https://staging.example.com`
- `ASSET_URL=https://staging.example.com`

Check that `APP_KEY` is not empty:

```bash
grep -E '^APP_KEY=' /srv/gerwazy/runtime-staging/runtime.env
```

If it is empty, set it, for example:

```bash
sed -i "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" /srv/gerwazy/runtime-staging/runtime.env
```

## Step 2 - Manual one-time runtime test

On the VPS as a user with Docker access:

```bash
cd /srv/gerwazy/runtime-staging
docker login registry.example.com
APP_IMAGE=registry.example.com/gerwazy/app:main docker compose --env-file runtime.env -f docker-compose.prod.yml pull
APP_IMAGE=registry.example.com/gerwazy/app:main docker compose --env-file runtime.env -f docker-compose.prod.yml up -d
APP_IMAGE=registry.example.com/gerwazy/app:main docker compose --env-file runtime.env -f docker-compose.prod.yml exec -T app php artisan migrate --force
curl -f https://staging.example.com/up
```

If this does not work manually, do not enable automation in Jenkins yet.

## Step 2a - Apache reverse proxy in aaPanel

Eventually `staging.example.com` should point to the staging runtime container:
- upstream: `http://127.0.0.1:8001`
- TLS terminated by Apache or aaPanel
- forwarded `X-Forwarded-*` headers
- access limited to selected IPs

Ready-made vhost example:
- [Example Apache vhost for staging](./examples/apache/staging.example.com.vhost.conf.example)

Important aaPanel notes:
- do not duplicate proxy rules both in `Config` and in the `Reverse Proxy` tab,
- if you use a full vhost with `ProxyPass` in `Config`, disable the extra entry in `Reverse Proxy`,
- make sure the allowlist includes:
  - your public IP,
  - the VPS public IP for smoke tests executed locally on the VPS,
  - localhost (`127.0.0.1` and `::1`) for local calls from the VPS.

Quick validation after saving:

```bash
curl -I https://staging.example.com/up
curl -s https://staging.example.com/login | grep -Eo 'https?://[^"]+/build/[^"]+' | head
```

Assets should resolve to `https://...`, not `http://...`.

## Step 3 - SSH credential in Jenkins

Add this credential:
- ID: `staging-ssh-key`
- type: `SSH Username with private key`
- username: the VPS user with access to Docker and `/srv/gerwazy/runtime-staging`
- private key: the private key whose public part is added to `~/.ssh/authorized_keys` on the VPS

### Manual setup

```bash
# 1. On the build agent (VM, jenkins user), generate a key:

sudo -iu jenkins mkdir -p /home/jenkins/.ssh
sudo -iu jenkins chmod 700 /home/jenkins/.ssh
sudo -iu jenkins ssh-keygen -t ed25519 -f /home/jenkins/.ssh/staging_deploy -C "jenkins-staging-deploy"
sudo -iu jenkins cat /home/jenkins/.ssh/staging_deploy.pub
sudo -iu jenkins cat /home/jenkins/.ssh/staging_deploy

# 2. Add the public key on the VPS (deploy-user) to ~/.ssh/authorized_keys:

mkdir -p ~/.ssh
chmod 700 ~/.ssh
echo 'PASTE_PUBLIC_KEY_HERE' >> ~/.ssh/authorized_keys
chmod 600 ~/.ssh/authorized_keys

# 3. Test the connection from the build agent:

sudo -iu jenkins ssh -i /home/jenkins/.ssh/staging_deploy -o StrictHostKeyChecking=accept-new deploy-user@app.example.com 'whoami'
```

4. In Jenkins UI:
- `Manage Jenkins -> Credentials -> System -> Global credentials -> Add Credentials`
- type: `SSH Username with private key`
- username: `deploy-user`
- private key: paste the contents of `/home/jenkins/.ssh/staging_deploy`
- ID: `staging-ssh-key`

## Step 4 - Activate the deploy stage

In `Jenkinsfile`, change:
- `STAGING_DEPLOY_ENABLED = 'false'` -> `STAGING_DEPLOY_ENABLED = 'true'`

Optionally adjust:
- `STAGING_DEPLOY_HOST`
- `STAGING_RUNTIME_DIR` (`/srv/gerwazy/runtime-staging`)
- `STAGING_RUNTIME_ENV_FILE`
- `STAGING_COMPOSE_FILE`
- `STAGING_HEALTHCHECK_URL` (`https://staging.example.com/up`)

Commit and push to `main`.

## Step 5 - Validate automatic deployment

After a push to `main`, the pipeline should execute:
1. `Push Image To Registry`
2. `Deploy To Staging`

In the `Deploy To Staging` log, confirm:
- `Deploy image: registry.example.com/gerwazy/app:<git-sha>`
- `Run migrations`
- `Smoke test`
- image digest output

Additional check after deployment:

```bash
curl -f https://staging.example.com/up
```

Image manifest check from any host with Docker Buildx:

```bash
docker buildx imagetools inspect registry.example.com/gerwazy/app:main
```

The result should contain at least:
- `linux/amd64`
- `linux/arm64`

## Most common problems

- `Permission denied` over SSH:
  - wrong key in `staging-ssh-key`,
  - missing public key on the VPS,
  - wrong username.
- `docker: permission denied` on the VPS:
  - the deploy user is not in the `docker` group.
- `pull access denied`:
  - the runtime host is not logged in to `registry.example.com`.
- app container restart loop without useful logs:
  - very often caused by an empty `APP_KEY` in `runtime.env`.
- `500` on `/login` while `/up` works:
  - check whether `storage/framework/cache/data` exists,
  - missing this directory causes `file_put_contents(.../storage/framework/cache/data/...)` errors.
- missing styles while `/up` is healthy and `manifest.json` exists:
  - check whether `public/hot` exists inside the container,
  - `public/hot` forces Vite dev mode and tries to load assets from a dev server.
- `no matching manifest for linux/arm64/v8`:
  - the image was pushed as `amd64` only,
  - the pipeline must publish multi-arch images (`linux/amd64,linux/arm64`).
- `Error: missing runtime env/compose file`:
  - wrong values in `STAGING_RUNTIME_DIR`, `STAGING_RUNTIME_ENV_FILE`, or `STAGING_COMPOSE_FILE`.
- smoke test failure:
  - the app does not start correctly after migrations,
  - reverse proxy points to the wrong container port,
  - DNS resolution on the VPS does not resolve the staging domain locally,
  - temporary workaround: add `staging.example.com` to `/etc/hosts` on the VPS.

## Good practices

- Log the image digest deployed to staging.
- If needed, separate migrations from application restart.
- Never treat staging as a place to build anything manually.

## Acceptance criteria

Move on only when:
- staging pulls the image from the registry,
- deployment ends with a green `/up` smoke test,
- you know which digest was deployed,
- deployment starts automatically after `main` without manual VPS commands.

## Next step

After acceptance, continue with:
- [Stage 8 - Production CD](./step-08-cd-production.md)
