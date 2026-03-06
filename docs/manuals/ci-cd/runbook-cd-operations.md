# CD Runbook - Staging And Production

Short operational guide for the current release model:
- staging deploys automatically after `main`,
- production uses manual approval in the Jenkins UI.

## 1. Standard release flow (manual approval)

1. Merge to `main`.
2. In Jenkins (`gerwazy-ci`), verify:
   - `Push Image To Registry` = `SUCCESS`
   - `Deploy To Staging` = `SUCCESS`
3. Open the `Deploy To Production` stage and click `Proceed`.
4. Verify the environment after deployment:

```bash
curl -f https://staging.example.com/up
curl -f https://app.example.com/up
```

## 2. Where to click in Jenkins

- Job: `gerwazy-ci`
- Build: latest build for `main`
- `Console Output`: detailed logs
- `Pipeline Steps`: stage status
- `Deploy To Production`: `Proceed` or `Abort`

Note:
- `Build Now` starts the whole pipeline from the beginning, including image push.
- If possible, prefer `Restart from Stage` from the deploy stage onward.

## 3. Quick production rollback

1. Identify the previous image tag or digest from the last successful deployment log.
2. On the VPS:

```bash
cd /srv/gerwazy/runtime-prod
APP_IMAGE=registry.example.com/gerwazy/app:<previous-tag-or-digest> docker compose --env-file runtime.env -f docker-compose.prod.yml up -d app worker scheduler
APP_IMAGE=registry.example.com/gerwazy/app:<previous-tag-or-digest> docker compose --env-file runtime.env -f docker-compose.prod.yml exec -T app php artisan migrate --force
curl -f https://app.example.com/up
```

## 4. Switching release mode to tag-based `v*`

1. In `Jenkinsfile`, set:
   - `PRODUCTION_DEPLOY_MODE = 'tag'`
2. In Jenkins Multibranch, enable `Discover tags`.
3. Create a release:

```bash
git tag v1.7.0
git push origin v1.7.0
```

For `v*` tags, the pipeline will deploy production without manual approval, according to the configured mode.

## 5. Post-deploy checks

```bash
docker buildx imagetools inspect registry.example.com/gerwazy/app:main | grep -E 'linux/(amd64|arm64)'
```

On the VPS:

```bash
cd /srv/gerwazy/runtime-staging
docker compose --env-file runtime.env -f docker-compose.prod.yml ps

cd /srv/gerwazy/runtime-prod
docker compose --env-file runtime.env -f docker-compose.prod.yml ps
```

## 6. Common failures and fixes

- `failed to mkdir ... app-storage/_data/logs: file exists` during the first production deploy:

```bash
cd /srv/gerwazy/runtime-prod
APP_IMAGE=registry.example.com/gerwazy/app:main docker compose --env-file runtime.env -f docker-compose.prod.yml down -v --remove-orphans
```

- `500` on `/login` while `/up` is healthy:
  - missing `storage/framework/cache/data` in the storage volume.

- `403` on staging despite correct proxy configuration:
  - missing `127.0.0.1` and `::1` in the Apache IP allowlist.
