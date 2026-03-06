# Stage 1 - Application Hardening For CI/CD

This is the first practical stage. You do not install Jenkins or the registry yet.
First, clean up the repository so the infrastructure has a reliable application artifact to work with.

## Goal

Prepare the project for predictable builds and deployments.

## Why this stage comes first

If you start with infrastructure before fixing the application artifact:
- troubleshooting becomes harder,
- you will not know whether a failure comes from the repo or the infrastructure,
- you will create too many moving parts at once.

## Tasks

1. Separate development Docker from production Docker.
2. Define the production deployment artifact.
3. Keep `/up` as the official health check endpoint.
4. Define what the runtime must not do during deployment.

## Conceptual changes required

### Development Docker vs production Docker

The current `docker/Dockerfile.dev` and the main `docker-compose.yml` are fine for development, but they are not the target runtime.

The end state should use separate files:
- the development Dockerfile (`docker/Dockerfile.dev`) stays for Sail,
- a dedicated production Dockerfile (`docker/Dockerfile.prod`) builds the CI artifact independently of development,
- a dedicated staging/production compose file runs the image from the registry.

By the end of this stage:
- `docker/Dockerfile.prod` may already exist as a separate build artifact,
- but it does not yet have to be fully wired into the final runtime compose setup.

### The runtime should not build the application

The target runtime server should not run:
- `composer install`,
- `npm ci`,
- `npm install`,
- `npm run build`.

Those actions belong to CI, not to the application server.

### Smoke test

The post-deploy smoke test should use:
- `GET /up`

Do not introduce `/health` in the documentation if the application does not expose it.

## Expected result of this stage

After this stage you should have:
- a defined list of repository changes needed before building the production image,
- a dedicated `docker/Dockerfile.prod` for CI builds,
- a clear decision that deployment will be based on image promotion,
- a shared understanding of what is still host-based temporarily and what will be migrated.

## Acceptance criteria

Move on only when:
- development and production will use separate container files,
- the smoke test is clearly defined as `/up`,
- you are no longer planning to build dependencies on the runtime host.

## Next step

After acceptance, continue with:
- [Stage 2 - Runtime Containerization](./step-02-runtime-containerization.md)
