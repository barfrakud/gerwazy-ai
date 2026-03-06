# Shared VPS Layout For CI/CD

This document defines file layout and responsibilities on your VPS:
- Ubuntu 20.04.6 LTS,
- one host for Jenkins, Docker Registry, staging, and production runtime,
- aaPanel present on the server,
- CI/CD services running as Docker containers.

## Recommended directory layout

```text
/srv/gerwazy
+-- infra
|   +-- registry
|   |   +-- auth
|   |   +-- data
|   |   +-- docker-compose.yml
|   |   +-- logs
|   |   `-- registry.env
|   `-- jenkins
|       +-- docker-compose.yml
|       +-- jenkins.env
|       `-- casc
+-- runtime-staging
|   +-- docker-compose.prod.yml
|   +-- runtime.env
|   `-- shared
+-- runtime-prod
|   +-- docker-compose.prod.yml
|   +-- runtime.env
|   `-- shared
`-- repo
    `-- gerwazy
```

Meaning:
- `infra/registry` stores the private registry compose file and operational data,
- `infra/jenkins` stores Jenkins compose and env files, while Jenkins state itself can stay in named volume `jenkins_home`,
- `runtime-staging` stores the staging stack for `staging.example.com`,
- `runtime-prod` stores the production stack for `app.example.com`,
- `repo/gerwazy` is an optional repo checkout on the server.

Automation script that creates the layout above:
- `scripts/infra/bootstrap-vps-layout.sh`

## Role of aaPanel

In this model aaPanel should not manage the Jenkins or registry containers themselves.
The safest use of aaPanel is only:
- reverse proxy,
- TLS certificates,
- optionally simple DNS or web management.

## Reverse proxy and TLS

Recommended mapping:
- `jenkins.example.com` -> Jenkins (`127.0.0.1:8081`),
- `registry.example.com` -> Docker Registry (`127.0.0.1:5000`),
- `staging.example.com` -> staging runtime (`127.0.0.1:8001`),
- `app.example.com` -> production runtime (`127.0.0.1:8000`).

Staging should stay restricted:
- Apache IP allowlist (`Require ip ...`),
- optionally an extra Basic Auth layer.

## Recommended local ports

Example split:
- Jenkins: `127.0.0.1:8081 -> 8080`,
- Registry: `127.0.0.1:5000 -> 5000`,
- Staging runtime: `127.0.0.1:8001 -> 80`,
- Production runtime: `127.0.0.1:8000 -> 80`.

## Docker networks

A simple standard is enough:
- separate bridge for `infra`, for example `gerwazy-infra`,
- separate bridge for `staging`, for example `gerwazy-staging`,
- separate bridge for `production`, for example `gerwazy-prod`.

## Backups

Backups on this VPS should cover at least:
- named volume `jenkins_home` or its bind-mounted equivalent,
- registry data in `/srv/gerwazy/infra/registry/data`,
- `/srv/gerwazy/runtime-staging/runtime.env`,
- `/srv/gerwazy/runtime-prod/runtime.env`,
- DB and Redis data for `runtime-staging` and `runtime-prod` as separate volumes.

## Recommended implementation order

1. Prepare the base directory `/srv/gerwazy`.
2. Deploy Docker Registry.
3. Deploy Jenkins.
4. Prepare both runtimes: `runtime-staging` and `runtime-prod`.
5. Enable CD for staging after `main`.
6. Enable CD for production with manual approval in Jenkins UI.

## Notes about Ansible

This layout translates well into Ansible later:
- the directories map cleanly to future roles (`infra`, `runtime-staging`, `runtime-prod`),
- `env` and `compose` files have clear destinations,
- reverse proxy remains a separate component that can be automated independently.
