# Stage 4 - Jenkins Controller Installation

The Jenkins controller manages the pipeline and the agents.
It should be ready before you add the build agent or production webhooks.

## Goal

Run the central CI/CD control plane.

## Scope

1. Expose Jenkins over HTTPS.
2. Secure administrative access.
3. Add baseline credentials.
4. Prepare GitHub webhook reception.

## Context for this project

Assumptions:
- VPS: Ubuntu 20.04.6 LTS,
- Jenkins runs as a Docker container,
- aaPanel handles reverse proxy and TLS,
- builds must run on a separate agent, not on the controller,
- base directory: `/srv/gerwazy`.

Shared host layout:
- [Shared VPS Layout](./vps-layout.md)

## Recommended Jenkins directory

On this VPS, keep Jenkins here:
- `/srv/gerwazy/infra/jenkins`

Minimum layout:
- `/srv/gerwazy/infra/jenkins/docker-compose.yml`
- `/srv/gerwazy/infra/jenkins/jenkins.env`

Recommended state storage:
- Docker named volume `jenkins_home`

Do not keep Jenkins inside aaPanel website directories.

## Recommended exposure model

The simplest model for this host:
- the Jenkins container listens internally on `8080`
- the host maps that to `127.0.0.1:8081`
- aaPanel reverse proxy exposes `https://jenkins.example.com`
- the inbound agent connects over HTTPS/WebSocket without opening port `50000`

## Example compose file

File:
- `/srv/gerwazy/infra/jenkins/docker-compose.yml`

```yaml
services:
  jenkins:
    image: jenkins/jenkins:2.541.2-jdk21
    container_name: gerwazy-jenkins
    restart: unless-stopped
    env_file:
      - ./jenkins.env
    ports:
      - "127.0.0.1:8081:8080"
    volumes:
      - jenkins_home:/var/jenkins_home
    networks:
      - gerwazy-infra

networks:
  gerwazy-infra:
    driver: bridge

volumes:
  jenkins_home:
```

File:
- `/srv/gerwazy/infra/jenkins/jenkins.env`

```dotenv
JENKINS_OPTS=--httpPort=8080
JAVA_OPTS=-Djenkins.install.runSetupWizard=true
```

This is the minimum starting point.
Do not add Docker-in-Docker or bind-mount `/var/run/docker.sock` at this stage because builds should run on the agent, not on the controller.
Pinning `2.541.2-jdk21` stabilizes the initial rollout. Later you can move to a rolling tag like `lts-jdk21`, but only when updates are managed deliberately.
On this VPS, a named volume is safer than a bind mount because it avoids host-side permission issues around `jenkins_home`.

## Installation steps

1. Prepare directories:

```bash
sudo mkdir -p /srv/gerwazy/infra/jenkins
sudo chown -R "$USER":"$USER" /srv/gerwazy/infra/jenkins
```

2. Create:
- `docker-compose.yml`
- `jenkins.env`

using the example above.

If you still want to use a bind mount instead of a named volume:
- create `/srv/gerwazy/infra/jenkins/jenkins_home`,
- set `sudo chown -R 1000:1000 /srv/gerwazy/infra/jenkins/jenkins_home`,
- then map `./jenkins_home:/var/jenkins_home`.

3. Start Jenkins:

```bash
cd /srv/gerwazy/infra/jenkins
docker compose up -d
```

4. Read the initial password:

```bash
docker compose exec jenkins cat /var/jenkins_home/secrets/initialAdminPassword
```

5. Configure reverse proxy in aaPanel:
- domain: `jenkins.example.com`
- upstream: `http://127.0.0.1:8081`
- enable HTTPS
- enable WebSocket support
- set a longer proxy timeout so the UI and webhooks do not drop connections

Ready-made Apache vhost example:
- [Example Apache vhost](./examples/apache/jenkins.example.com.vhost.conf.example)

If the inbound agent connects over WebSocket, reverse proxy must handle:
- `Upgrade`
- `Connection: upgrade`

6. Log in to Jenkins and perform bootstrap:
- create the admin account,
- set `Jenkins URL` to `https://jenkins.example.com/`,
- install the minimum plugin set needed for the pipeline.

Keep the initial plugin set small:
- Pipeline
- Git
- GitHub Branch Source
- Credentials Binding
- SSH Agent

7. Restrict the controller to orchestration only:
- `Manage Jenkins` -> set executors to `0`

That forces builds to run on the future build agent.

8. Add only the credentials needed right now:
- `registry-basic-auth` as `usernamePassword`

You can also prepare placeholders for:
- SSH deploy access,
- a GitHub token if needed later,
- the registry address `registry.example.com`

9. Prepare the job:
- name: `gerwazy-ci`
- preferably `Multibranch Pipeline`
- point it to the repository
- make it load `Jenkinsfile` from the repo

10. Connect the GitHub webhook after the job is saved:
- GitHub repo -> `Settings` -> `Webhooks` -> `Add webhook`
- `Payload URL`: `https://jenkins.example.com/github-webhook/`
- `Content type`: `application/json`
- `Secret`: optional for the first pass
- events: at minimum `Just the push event`; if you want faster PR updates, choose `Let me select individual events` and add `Pull requests`
- save the webhook and test with `Redeliver` or a new push

After adding the webhook:
- run `Scan Multibranch Pipeline Now`,
- check `Scan Repository Log`,
- then confirm in GitHub `Recent Deliveries` that the webhook receives `2xx`.
- `200` with an empty response body from `github-webhook/` is normal.

## Minimum test procedure

After installation, verify:
1. `https://jenkins.example.com` opens the UI.
2. You can log in as the administrator.
3. Jenkins persists state after container restart.
4. You can save credentials and create a `Multibranch Pipeline` job.
5. The GitHub webhook points to `https://jenkins.example.com/github-webhook/` and responds correctly.
6. Builds may remain in `Build Queue` if the controller has `executors = 0` and the build agent does not exist yet.

## Minimum checklist

Before installation:
- the hostname `jenkins.example.com` exists,
- reverse proxy and TLS are ready in aaPanel or another reverse proxy,
- you have space for persistent Jenkins state,
- `/srv/gerwazy/infra/jenkins` is prepared.

After installation:
- Jenkins is reachable over HTTPS,
- the administrator is configured,
- access data has been stored securely,
- credentials for GitHub, the registry, and SSH deploy access are configured,
- Jenkins can receive the webhook at `https://jenkins.example.com/github-webhook/`.

## Good practices

- Keep Jenkins configuration and state on persistent storage.
- Limit plugins to the minimum required set.
- Do not run heavy builds on the controller.
- Do not open port `50000` if you plan to use an inbound agent over WebSocket.
- Keep Jenkins compose and state outside aaPanel, and use aaPanel only for reverse proxy and TLS.

## Acceptance criteria

Move on only when:
- Jenkins receives events from GitHub,
- Jenkins has the repository and webhook configuration ready.

If you set the controller executor count to `0`, you will only confirm real builds after the build agent is added in Stage 5.

## What to record after completion

After this stage you should have written down:
- Jenkins URL: `https://jenkins.example.com`
- admin credentials
- installed plugins
- credential `registry-basic-auth`
- webhook URL: `https://jenkins.example.com/github-webhook/`
- how aaPanel reverse proxy points to `127.0.0.1:8081`

## Next step

After acceptance, continue with:
- [Stage 5 - Build Agent](./step-05-build-agent.md)
