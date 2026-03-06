# Stage 6 - Enabling The CI Pipeline

At this stage you are building the quality gate.
You are still not deploying automatically to production.

## Goal

Automatically validate the quality of changes for PRs and `main`.

## Scope

The CI pipeline should perform:
1. Repository checkout.
2. Dependency installation.
3. Linting and formatting checks.
4. Tests.
5. Frontend build.
6. Image build.
7. Push to the private registry for changes that are supposed to produce an artifact.

## Repository and infrastructure state for this project

The repository already contains a baseline Jenkins pipeline:
- `Jenkinsfile` defines the quality gate for PRs and `main`,
- `scripts/ci/prepare-env.sh` prepares an isolated Laravel CI environment on SQLite,
- the pipeline builds the image from `docker/Dockerfile.prod`,
- image push is limited to merges on `main`.

On the infrastructure side, this stage requires:
- a multibranch pipeline job or equivalent,
- an agent labeled `docker-builder`,
- Jenkins credential `registry-basic-auth` of type `usernamePassword`,
- a working private registry at `registry.example.com`,
- PHP on the agent with `mbstring`, `pdo_sqlite`, `sqlite3`,
- a GitHub webhook pointing to Jenkins.

In your setup that means:
- Jenkins: `https://jenkins.example.com`
- Registry: `https://registry.example.com`
- Agent node: `gerwazy-build-agent` (`online`, label `docker-builder`)
- Controller executors: `0`

## Trigger split

- pull request to `main`: lint, tests, build; no deploy.
- merge to `main`: lint, tests, image build, push to registry.

## What to configure and verify in Jenkins

1. Open the `gerwazy-ci` job (`Multibranch Pipeline`).
2. In `Scan Repository Log`, confirm:
   - branch `main` has a detected `Jenkinsfile`,
   - indexing ends with `SUCCESS`.
3. In `Manage Jenkins` -> `Nodes`, confirm:
   - `gerwazy-build-agent` is `online`,
   - the label includes `docker-builder`.
4. In `Manage Jenkins` -> `Credentials`, confirm:
   - `registry-basic-auth` exists,
   - the username and password match the registry account such as `registrypush`.
5. In the GitHub repo, verify the webhook:
   - `https://jenkins.example.com/github-webhook/`,
   - `Recent Deliveries` return `2xx` responses, most commonly `200`.

## First test: branch build without pushing to the registry

Start with a safe test on a branch other than `main`:

1. Create a branch, for example `ci/smoke-step-06`.
2. Make a small change and push it.
3. Confirm that Jenkins starts a pipeline for the new branch.
4. Confirm the expected stage order:
   - `Checkout`
   - `Validate Agent Tooling`
   - `Prepare CI Environment`
   - `Install PHP Dependencies`
   - `Install Node Dependencies`
   - `Lint`
   - `Tests`
   - `Build Frontend`
   - `Build Image`
   - `Record Build Metadata`
5. Confirm that `Push Image To Registry` is skipped. That is correct for a branch or PR build.

## Second test: image push after merge to `main`

1. Merge the change to `main`.
2. Wait for build `gerwazy-ci » main`.
3. Confirm that `Push Image To Registry` completes successfully.
4. In the logs, look for:
   - `docker login registry.example.com`
   - `docker push registry.example.com/gerwazy/app:<git-sha>`
   - `docker push registry.example.com/gerwazy/app:main`

## CI artifact verification

The pipeline archives:
- `build/ci-image.env`

This file should contain:
- `IMAGE_REPOSITORY=registry.example.com/gerwazy/app`
- `IMAGE_TAG=<short-git-sha>`
- `IMAGE_REF=registry.example.com/gerwazy/app:<short-git-sha>`

That is the contract for the next CD stage.

Optional verification from any host with Docker:

```bash
docker login registry.example.com
docker pull registry.example.com/gerwazy/app:main
```

## Most common problems

- Build stays queued:
  - agent offline, wrong label, or no match for `docker-builder`.
- Push fails:
  - invalid `registry-basic-auth`,
  - the account lacks access to namespace `gerwazy`.
- Agent or handshake errors:
  - inconsistent `secret`,
  - WebSocket proxy issues on the Jenkins side.
- PHP failure:
  - missing `mbstring`, `pdo_sqlite`, or `sqlite3`.
  - diagnostics: run `php --ini` and `php -m` on the agent as user `jenkins`.
- SQLite error `Database file at path [testing] does not exist`:
  - tests run without a correct `DB_DATABASE`,
  - in CI, force `DB_CONNECTION=sqlite` and an absolute `DB_DATABASE` path.
- `419 Page Expired` in feature tests:
  - tests are not running under `APP_ENV=testing`,
  - force `APP_ENV=testing` during the test stage or CSRF middleware may remain active.

## Good practices

- Treat `git sha` as the primary unique image tag.
- The extra `main` tag is useful, but it should not be the only identifier.
- If you add security scanning, let it block promotion only after you define the policy clearly.

## Acceptance criteria

Move on only when:
- PRs trigger a repeatable test set,
- a merge to `main` produces an artifact in the registry,
- `build/ci-image.env` points to a specific `git sha` that can later be used in CD,
- Jenkins runs builds consistently on the agent (`docker-builder`), not on the controller.

## Next step

After acceptance, continue with:
- [Stage 7 - Staging CD](./step-07-cd-staging.md)
