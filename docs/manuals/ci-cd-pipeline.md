# CI/CD Pipeline - Staged Rollout Plan For Gerwazy

This document is the rollout roadmap for CI/CD in this repository.
It does not describe only the target architecture. It also breaks the work into stages that can be implemented and validated one by one.

## 1. Purpose

The target state for this project is:
- GitHub as source control and webhook trigger,
- Jenkins as the pipeline orchestrator,
- Docker Registry as the image registry,
- a dedicated build agent,
- staging before production,
- deployment based on prebuilt container images rather than building directly on the runtime server.

This document exists to:
- define the implementation order,
- separate the current state from the target state,
- define checkpoints after each stage,
- link to focused installation guides.

## 2. Current State Vs Target State

### Current state in the repository

At the moment the project:
- uses Laravel Sail for local development,
- has `docker-compose.yml` intended mainly for development,
- has `docker/Dockerfile.dev` for development rather than production runtime,
- has `docker/Dockerfile.prod` as a separate CI build artifact,
- has a `Jenkinsfile` prepared for quality gates and image builds,
- still includes a host-oriented `deploy.sh` that installs dependencies and builds assets directly on the server,
- exposes `/up` as the health check endpoint.

That means the repository is not yet fully aligned with an image-based pipeline model (`build once, promote many`).

### Target state

The intended end state is:
- CI builds and tests the application in a controlled environment,
- the deployment artifact is a versioned container image,
- the same image moves through staging and production,
- the runtime does not compile code or assets during deployment,
- deployment is predictable, reproducible, and rollback-friendly.

## 3. Working Method

Work sequentially:
1. Plan and prepare the documentation first.
2. Implement one stage.
3. Validate the result.
4. Only then move to the next stage.

Each stage has:
- a goal,
- a scope,
- an expected result,
- acceptance criteria,
- a link to a dedicated guide.

This is better than one large installation document because:
- the main document stays readable,
- installation guides stay shorter and easier to maintain,
- individual components can be updated without rewriting the whole architecture.

## 4. Target Architecture

### 4.1 Agreed topology for this project

The working infrastructure model is:
- local development on Windows 11 + WSL Ubuntu 22.04.5 LTS + Docker Desktop,
- local development uses a dedicated `docker-compose.yml`,
- `jenkins.example.com` for the Jenkins controller,
- `registry.example.com` for the Docker Registry,
- `staging.example.com` for the staging application,
- `app.example.com` for the production application,
- Jenkins, the registry, and the runtime all run on the same VPS,
- MySQL and Redis for runtime also run locally on that VPS,
- the application runtime is containerized,
- the build agent stays on a separate machine and connects inbound to Jenkins over HTTPS.

### 4.2 ASCII overview of the full pipeline

```text
  +------------------------------------------------------------------+
  | Developer Workstation                                             |
  | Windows 11 + WSL Ubuntu 22.04.5 LTS + Docker Desktop             |
  | - separate docker-compose for development                         |
  | - local testing and app startup                                   |
  +-------------------------------+----------------------------------+
                                  |
                                  | git push / pull request (HTTPS 443)
                                  v
                               INTERNET
                                  |
                                  v
                    +----------------------------------+
                    |             GitHub               |
                    | repo, PR, main, release tags     |
                    +----------------+-----------------+
                                     |
                                     | webhook / git fetch (HTTPS 443)
                                     v
  +------------------------------------------------------------------------+
  |                           VPS: example.com                               |
  |                                                                        |
  |  Public entrypoints:                                                   |
  |  - jenkins.example.com                                                 |
  |  - registry.example.com                                                |
  |  - staging.example.com                                                 |
  |  - app.example.com                                                     |
  |                                                                        |
  |  +--------------------+     +--------------------+                     |
  |  | Jenkins Controller |<--->| Docker Registry    |                     |
  |  | pipeline, creds,   |     | images, tags,      |                     |
  |  | webhook receiver   |     | basic auth         |                     |
  |  +---------+----------+     +--------------------+                     |
  |            |                                                           |
  |            | SSH deploy                                                |
  |            v                                                           |
  |  +--------------------------------+   +-----------------------------+  |
  |  | Staging Runtime                |   | Production Runtime          |  |
  |  | - app/http (8001)              |   | - app/http (8000)           |  |
  |  | - worker / scheduler           |   | - worker / scheduler        |  |
  |  | - local MySQL / Redis          |   | - local MySQL / Redis       |  |
  |  +------------------+-------------+   +--------------+--------------+  |
  |                     |                                |                 |
  |                     | local container network        |                 |
  +------------------------------------------------------------------------+
                                 ^
                                 |
                                 | inbound agent / build / push (HTTPS 443)
                                 |
                    +-------------------------------+
                    |   Build Agent (separate VM)   |
                    |   checkout, tests, build      |
                    |   push images to registry     |
                    +-------------------------------+
```

### 4.3 End-to-end flow

1. The developer pushes changes to GitHub.
2. Local work uses a development-only `docker-compose`.
3. GitHub sends a webhook to `jenkins.example.com`.
4. Jenkins starts the pipeline on the build agent.
5. The build agent checks out the repo and runs lint, tests, and build steps.
6. The build agent builds the image and pushes it to `registry.example.com`.
7. After success, Jenkins connects over SSH to the runtime on the same VPS.
8. The runtime pulls the selected image from the local registry.
9. The runtime starts or replaces the application containers.
10. Staging runs migrations and a smoke test against `GET https://staging.example.com/up`.
11. Production uses a separate approval gate and smoke test against `GET https://app.example.com/up`.

```text
GitHub -> Jenkins -> Build Agent -> Registry -> App Server
                    |                          |
                    +------ statuses --------->+

PR to main:
- checkout
- lint
- tests
- frontend build
- no deploy

Merge to main:
- checkout
- lint
- tests
- image build
- push to registry
- deploy to staging
- smoke test

Release tag:
- promote a tested image
- approval
- deploy to production
- smoke test
```

Important corrections compared to older assumptions:
- the smoke test should target `/up`, not `/health`,
- production should consume the same image as staging, ideally by digest instead of rebuilding,
- the repository already contains a `Jenkinsfile`, but it still depends on a configured registry, Jenkins controller, and build agent.

### 4.4 Operational meaning of this layout

- One VPS simplifies the initial rollout and lowers cost, but it also increases the blast radius of a failure.
- Jenkins should not execute heavy builds on the controller even if it lives on the same VPS as the runtime.
- Keeping the registry and runtime on the same VPS simplifies image pulls, but the registry should still be treated as a separate logical component.
- Local MySQL and Redis simplify deployment, but they still require backups and monitoring on the same host.

## 5. Implementation Stages

### Stage 0. Finalize the plan and technical decisions

Goal:
- confirm the target deployment model, naming, and responsibilities.

Scope:
- finalize hostnames,
- decide whether Jenkins and the registry share one VPS,
- decide whether MySQL and Redis for runtime are local or external,
- confirm that runtime is containerized.

Result:
- agreed infrastructure parameters and execution order.

Acceptance:
- the infrastructure checklist is complete and the model does not change during later stages.

Guide:
- this document.

---
Current answers for Stage 0:
- Hostnames: `jenkins.example.com`, `registry.example.com`, `staging.example.com`, `app.example.com`
- Jenkins and the registry will run on the same VPS
- MySQL and Redis for runtime will be local
- Runtime will be containerized on the same VPS as Jenkins and the registry

The missing piece in the earlier version was the overall pipeline architecture. It is now included above as text and an ASCII diagram.

### Stage 1. Harden the application for CI/CD

Goal:
- prepare the repository for pipeline work without installing infrastructure yet.

Scope:
- separate development Docker from production Docker,
- define health checks and smoke tests precisely,
- define the deployment artifact,
- limit what is built on the runtime server.

Result:
- the repository is ready to produce a predictable application image.

Acceptance:
- there is a clear production image plan and clear runtime deployment requirements.

Guide:
- [Stage 1 - Application Hardening](./ci-cd/step-01-application-hardening.md)

### Stage 2. Prepare runtime containerization

Goal:
- prepare the final server-side runtime model.

Scope:
- production `Dockerfile`,
- runtime `compose.yml`,
- rules for `queue`, `scheduler`, volumes, and secrets,
- deployment without `npm install` and `composer install` on the runtime host.

Result:
- a clear model for running the app as containers on staging and production.

Acceptance:
- it is clear which compose file will run on the server and which commands deployment will execute.

Guide:
- [Stage 2 - Runtime Containerization](./ci-cd/step-02-runtime-containerization.md)

### Stage 3. Install Docker Registry

Goal:
- run a simple private registry and prepare push/pull basics.

Result:
- `registry:3` is running with TLS via reverse proxy and basic authentication.

Acceptance:
- you can log in to the registry and manually push and pull a test image.

Guide:
- [Shared VPS Layout](./ci-cd/vps-layout.md)
- [Stage 3 - Docker Registry](./ci-cd/step-03-docker-registry.md)

### Stage 4. Install Jenkins Controller

Goal:
- start the central pipeline orchestrator.

Result:
- Jenkins is reachable over HTTPS with baseline credentials and webhook configuration.

Acceptance:
- Jenkins receives webhooks and can start an empty or test pipeline.

Guide:
- [Shared VPS Layout](./ci-cd/vps-layout.md)
- [Stage 4 - Jenkins Controller](./ci-cd/step-04-jenkins-controller.md)

### Stage 5. Install the build agent

Goal:
- add a separate executor for builds and tests.

Result:
- the VM agent connects inbound to Jenkins and has tools for checkout, build, and push.

Acceptance:
- Jenkins sees the agent online and can run a simple job on it.

Guide:
- [Stage 5 - Build Agent](./ci-cd/step-05-build-agent.md)

### Stage 6. Enable the CI pipeline

Goal:
- automate the quality gate for PRs and merges to `main`.

Result:
- the pipeline runs checkout, lint, tests, image build, and stores artifact metadata.

Acceptance:
- PRs pass or block merges based on CI results,
- merges to `main` publish an image to the registry tagged by git SHA.

Guide:
- [Stage 6 - CI](./ci-cd/step-06-ci-pipeline.md)

### Stage 7. Enable CD for staging

Goal:
- automatically deploy the verified image to the test environment.

Result:
- a merge to `main` ends with a staging deployment and a `/up` smoke test.

Acceptance:
- staging pulls the image from the registry and starts the new version without building on the server.

Guide:
- [Stage 7 - Staging CD](./ci-cd/step-07-cd-staging.md)

### Stage 8. Enable CD for production

Goal:
- deploy the same verified artifact to production.

Result:
- release uses promotion of an existing image, approval, and smoke tests.

Acceptance:
- production deploys the same image that already passed staging, with a clear rollback path.

Guide:
- [Stage 8 - Production CD](./ci-cd/step-08-cd-production.md)

## 6. Recommended Execution Order

The practical order is:
1. Stage 0: finalize technical decisions.
2. Stage 1: prepare the repo for pipeline work.
3. Stage 2: prepare the runtime model.
4. Stage 3: install Docker Registry.
5. Stage 4: install Jenkins Controller.
6. Stage 5: install the build agent.
7. Stage 6: enable CI.
8. Stage 7: enable staging.
9. Stage 8: enable production.

Do not skip directly to Stages 6 to 8 before Stages 1 to 5 are complete.

## 7. Technical Rules For This Project

### 7.1 Health check

The current health endpoint is:
- `GET /up`

All future smoke tests, load balancer checks, and monitoring should use `/up` unless the application is intentionally changed.

### 7.2 Deployment artifact

The target artifact is:
- a container image versioned by `git sha`,
- optionally tagged with a release tag,
- promoted by `digest`.

That means:
- staging and production should not build separate images,
- a release should not trigger a new uncontrolled build of the same commit.

### 7.3 Development vs production separation

Current development files must not be treated as production files:
- `docker-compose.yml` is for development,
- `docker/Dockerfile.dev` is the development image,
- `docker/Dockerfile.prod` builds the runtime artifact,
- `deploy.sh` represents the current host-based model and should be treated as transitional,
- `deploy-container.sh` is the target deployment script for containerized runtime.

## 8. What To Do Next

The next practical step is:
1. Close Stage 2 after runtime validation.
2. Install Docker Registry, Jenkins Controller, and the build agent.
3. Connect the `Jenkinsfile` to the Jenkins job and run the first CI build.

Until Jenkins, the registry, and the build agent are configured, this document should guide preparation of code and infrastructure rather than pretending the full pipeline already exists.
