# Stage 2 - Runtime Containerization

This stage prepares the target model for running the application on the server.
It can still be done entirely as repository work, without installing Jenkins yet.

## Goal

Replace the model of "build on the server" with "run a ready-made image".

## Scope

1. Prepare the production Dockerfile.
2. Prepare the production compose file.
3. Define application process roles.
4. Reduce `deploy.sh` to deployment-only steps, not build steps.

For this repository, that means:
- `docker/Dockerfile.prod` as the runtime image and build artifact,
- `docker-compose.prod.yml` as the dedicated runtime compose file,
- `docker/runtime.env.example` as the server-side environment template,
- `deploy-container.sh` as the target container deployment script.

## Target runtime layout on the VPS

Keep runtime outside aaPanel-managed website directories and split it by environment:
- `/srv/gerwazy/runtime-staging`
- `/srv/gerwazy/runtime-prod`

Recommended minimum layout:
- `/srv/gerwazy/runtime-staging/docker-compose.prod.yml`
- `/srv/gerwazy/runtime-staging/runtime.env`
- `/srv/gerwazy/runtime-staging/shared`
- `/srv/gerwazy/runtime-prod/docker-compose.prod.yml`
- `/srv/gerwazy/runtime-prod/runtime.env`
- `/srv/gerwazy/runtime-prod/shared`

Shared host layout:
- [Shared VPS Layout](./vps-layout.md)

This is not automatic CD yet, but you should already know where the following will live:
- the runtime compose file,
- the secrets file,
- persistent data.

## Recommended model

### Production Dockerfile

It should:
- install backend dependencies in a build layer,
- build frontend assets in a build layer,
- copy only the runtime files into the final image,
- exclude Xdebug and other development-only tools,
- avoid bind-mounted source code,
- run a real HTTP server for runtime instead of `php artisan serve`.

### Production compose

It should define at least:
- the HTTP application service,
- a queue worker, if queues are used,
- a scheduler, if scheduled tasks are used,
- volumes only where they are actually needed,
- environment variables provided outside the repository.

### Deployment

The final runtime deployment should execute:
- `docker compose pull`,
- `docker compose up -d`,
- `php artisan migrate --force`,
- cache or restart steps as needed,
- a smoke test against `/up`.

It should not build assets or install dependencies.

For this repository, that means:
- `deploy.sh` remains the transitional host-based deployment path,
- `deploy-container.sh` becomes the new script for containerized runtime,
- Jenkins should eventually call `deploy-container.sh`, not `deploy.sh`.

After the files are added to the repository:
- `docker-compose.yml` remains development-only,
- `docker-compose.prod.yml` should not replace the dev compose locally,
- the runtime server should consume the image from the private registry via `APP_IMAGE`.

## Acceptance criteria

Move on only when:
- you already have the design for the production image,
- you know how the runtime compose file will look,
- you understand which commands remain on the deployment side.

## Next step

After acceptance, continue with:
- [Stage 3 - Docker Registry](./step-03-docker-registry.md)
