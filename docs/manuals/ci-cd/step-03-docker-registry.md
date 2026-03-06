# Stage 3 - Docker Registry Installation

This is the first infrastructure stage.
The private registry should exist before the full pipeline is configured because it becomes the source of deployment artifacts.

## Goal

Run a simple ARM64-compatible image registry based on `registry:3`.

## Scope

1. Prepare the host and directories for the registry.
2. Configure TLS and the public hostname.
3. Create `docker-compose.yml` for `registry:3`.
4. Enable basic `htpasswd` authentication.
5. Verify `docker login`, push, and pull.

## Context for this project

Assumptions:
- VPS: Ubuntu 20.04.6 LTS,
- ARM64 host,
- one host for Jenkins, the registry, and runtime,
- aaPanel is present on the server,
- the registry runs as a simple Docker container,
- base directory: `/srv/gerwazy`.

Shared host layout:
- [Shared VPS Layout](./vps-layout.md)

## Recommended registry directory

On this VPS, keep the registry here:
- `/srv/gerwazy/infra/registry`

Minimum layout:
- `/srv/gerwazy/infra/registry/docker-compose.yml`
- `/srv/gerwazy/infra/registry/registry.env`
- `/srv/gerwazy/infra/registry/auth/htpasswd`
- `/srv/gerwazy/infra/registry/data`
- `/srv/gerwazy/infra/registry/logs`

Do not place the registry inside aaPanel website directories.

## Recommended exposure model

The simplest approach and the most consistent with aaPanel:
- the registry listens locally on `127.0.0.1:5000`,
- aaPanel reverse proxy exposes `https://registry.example.com`,
- TLS terminates in aaPanel,
- Jenkins, the build agent, and runtime all log in through `registry.example.com`.

That means you only expose:
- `80`,
- `443`.

## Example files

Templates already exist in this repo:
- [Example docker-compose.yml](./examples/registry/docker-compose.yml.example)
- [Example registry.env](./examples/registry/registry.env.example)

## Installation steps

1. Prepare directories:

```bash
sudo mkdir -p /srv/gerwazy/infra/registry
sudo mkdir -p /srv/gerwazy/infra/registry/auth
sudo mkdir -p /srv/gerwazy/infra/registry/data
sudo mkdir -p /srv/gerwazy/infra/registry/logs
sudo chown -R "$USER":"$USER" /srv/gerwazy/infra/registry
```

2. Create the files:
- `docker-compose.yml`
- `registry.env`

based on the templates from this repository.

Minimal flow:

```bash
cd /srv/gerwazy/infra/registry
cp /path/to/repo/docs/manuals/ci-cd/examples/registry/docker-compose.yml.example ./docker-compose.yml
cp /path/to/repo/docs/manuals/ci-cd/examples/registry/registry.env.example ./registry.env
```

3. Create the `htpasswd` file.

The easiest method is a helper container:

```bash
cd /srv/gerwazy/infra/registry
docker run --rm --entrypoint htpasswd httpd:2-alpine -Bbn registrypush REPLACE_WITH_STRONG_REGISTRY_PASSWORD > auth/htpasswd
chmod 640 auth/htpasswd
```

In this model:
- `registrypush` is the automation username,
- the password is set once when the file is generated,
- the same credentials will later be stored in Jenkins as `registry-basic-auth`.

4. Start the registry:

```bash
cd /srv/gerwazy/infra/registry
docker compose up -d
docker compose ps
```

5. Configure reverse proxy in aaPanel:
- domain: `registry.example.com`
- upstream: `http://127.0.0.1:5000`
- enable HTTPS
- make sure the proxy forwards the correct `Host` and `X-Forwarded-*` headers
- increase the upload limit for large image layers

In practice set:
- `client_max_body_size 0;`

If you manage the reverse proxy through Apache config, use a block like this:

```apache
#PROXY-START/
<IfModule mod_proxy.c>
    ProxyRequests Off
    SSLProxyEngine on

    # Preserve the client Host header for the registry
    ProxyPreserveHost On

    # Forwarded headers
    RequestHeader set X-Real-IP "%{REMOTE_ADDR}s"
    RequestHeader append X-Forwarded-For "%{REMOTE_ADDR}s"
    RequestHeader set X-Forwarded-Proto "https"
    RequestHeader set X-Forwarded-Host "%{HTTP_HOST}s"

    # Timeouts
    ProxyTimeout 900

    # No upload limit
    LimitRequestBody 0

    # Required Docker Registry v2 header
    Header unset Docker-Distribution-API-Version
    Header always set Docker-Distribution-API-Version "registry/2.0"

    ProxyPass / http://127.0.0.1:5000/
    ProxyPassReverse / http://127.0.0.1:5000/
</IfModule>
#PROXY-END/
```

6. Verify that the registry works:

```bash
docker login registry.example.com
docker pull hello-world
docker tag hello-world registry.example.com/gerwazy/hello-world:test
docker push registry.example.com/gerwazy/hello-world:test
docker pull registry.example.com/gerwazy/hello-world:test
```

## Limits of this model

This setup is intentionally simpler than an enterprise registry:
- no UI,
- no projects or RBAC,
- no robot accounts,
- no built-in scanning.

At this stage, that is an advantage because:
- it works on ARM64,
- it is easy to maintain,
- it lets you move forward with CI/CD without architectural overreach.

## Minimum checklist

Before installation:
- Docker Engine is installed,
- the `registry.example.com` hostname exists,
- DNS points to the VPS,
- a TLS certificate is ready in aaPanel or another reverse proxy,
- `/srv/gerwazy/infra/registry` is prepared.

After installation:
- `docker compose ps` shows the registry container as running,
- `docker login registry.example.com` works,
- test push and pull both work.

## Good practices

- Do not use a private `registry.local` address as the real target if the build agent and runtime are separate.
- Keep `auth/htpasswd` and `registry.env` outside the repo and restrict file permissions.
- Keep registry data in the persistent `data` directory.
- At the first rollout, use aaPanel only for reverse proxy and TLS, not to manage the registry container itself.
- Do not expose port `5000` publicly if reverse proxy over `443` already works.

## Acceptance criteria

Move on only when:
- Jenkins and the application server can both log in to the registry,
- you can manually push and pull a test image.

## What to record after completion

After this stage you should have written down:
- the registry URL: `https://registry.example.com`
- the automation username
- the password for Jenkins credential `registry-basic-auth`
- the on-disk location of registry data
- how aaPanel reverse proxy points to the registry

## Next step

After acceptance, continue with:
- [Stage 4 - Jenkins Controller](./step-04-jenkins-controller.md)
