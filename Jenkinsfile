pipeline {
    agent {
        label 'docker-builder'
    }

    options {
        buildDiscarder(logRotator(numToKeepStr: '20'))
        disableConcurrentBuilds()
        skipDefaultCheckout(true)
    }

    environment {
        REGISTRY_HOST = 'registry.example.com'
        REGISTRY_NAMESPACE = 'gerwazy'
        IMAGE_NAME = 'app'
        CI_LARAVEL_ENV = 'ci'
        CI_ENV_FILE = '.env.ci'
        CI_DB_FILE = 'database/database-ci.sqlite'
        COMPOSER_ALLOW_SUPERUSER = '1'
        STAGING_DEPLOY_ENABLED = 'true'
        STAGING_DEPLOY_HOST = 'staging.example.com'
        STAGING_RUNTIME_DIR = '/srv/gerwazy/runtime-staging'
        STAGING_RUNTIME_ENV_FILE = 'runtime.env'
        STAGING_COMPOSE_FILE = 'docker-compose.prod.yml'
        STAGING_HEALTHCHECK_URL = 'https://staging.example.com/up'
        PRODUCTION_DEPLOY_ENABLED = 'true'
        PRODUCTION_DEPLOY_MODE = 'manual'
        PRODUCTION_DEPLOY_HOST = 'app.example.com'
        PRODUCTION_RUNTIME_DIR = '/srv/gerwazy/runtime-prod'
        PRODUCTION_RUNTIME_ENV_FILE = 'runtime.env'
        PRODUCTION_COMPOSE_FILE = 'docker-compose.prod.yml'
        PRODUCTION_HEALTHCHECK_URL = 'https://app.example.com/up'
        IMAGE_PLATFORMS = 'linux/amd64,linux/arm64'
    }

    stages {
        stage('Checkout') {
            steps {
                checkout scm
                script {
                    env.GIT_SHA = sh(returnStdout: true, script: 'git rev-parse --short=12 HEAD').trim()
                    env.IMAGE_REPOSITORY = "${env.REGISTRY_HOST}/${env.REGISTRY_NAMESPACE}/${env.IMAGE_NAME}"
                    env.IMAGE_REF = "${env.IMAGE_REPOSITORY}:${env.GIT_SHA}"
                }
            }
        }

        stage('Validate Agent Tooling') {
            steps {
                sh '''#!/usr/bin/env bash
set -euo pipefail
for tool in php composer npm docker; do
    if ! command -v "$tool" >/dev/null 2>&1; then
        echo "Missing required tool on build agent: $tool" >&2
        exit 1
    fi
done

echo "Using PHP binary: $(command -v php)"
php -v | head -n 1

if ! php -r '
$required = ["mbstring", "pdo_sqlite", "sqlite3"];
$missing = [];
foreach ($required as $extension) {
    if (!extension_loaded($extension)) {
        $missing[] = $extension;
    }
}
if ($missing) {
    fwrite(STDERR, "Missing required PHP extension(s) on build agent: " . implode(", ", $missing) . PHP_EOL);
    exit(1);
}
'; then
    echo "php --ini output:" >&2
    php --ini >&2 || true
    echo "php -m output:" >&2
    php -m >&2 || true
    exit 1
fi
'''
            }
        }

        stage('Prepare CI Environment') {
            steps {
                sh 'bash scripts/ci/prepare-env.sh "$CI_ENV_FILE" "$CI_DB_FILE"'
            }
        }

        stage('Install PHP Dependencies') {
            steps {
                sh 'APP_ENV="$CI_LARAVEL_ENV" composer install --no-interaction --prefer-dist --no-progress'
            }
        }

        stage('Install Node Dependencies') {
            steps {
                sh 'npm ci'
            }
        }

        stage('Lint') {
            steps {
                sh 'APP_ENV="$CI_LARAVEL_ENV" php ./vendor/bin/pint --test'
            }
        }

        stage('Tests') {
            steps {
                sh '''#!/usr/bin/env bash
set -euo pipefail
db_file="$CI_DB_FILE"
if [[ "$db_file" != /* ]]; then
    db_file="$PWD/$db_file"
fi
APP_ENV=testing \
DB_CONNECTION=sqlite \
DB_DATABASE="$db_file" \
php artisan test --env="$CI_LARAVEL_ENV"
'''
            }
        }

        stage('Build Frontend') {
            steps {
                sh 'APP_ENV="$CI_LARAVEL_ENV" npm run build'
            }
        }

        stage('Build Image') {
            steps {
                sh 'docker build -f docker/Dockerfile.prod -t "$IMAGE_REF" .'
            }
        }

        stage('Record Build Metadata') {
            steps {
                sh '''#!/usr/bin/env bash
set -euo pipefail
mkdir -p build
cat > build/ci-image.env <<EOF
IMAGE_REPOSITORY=${IMAGE_REPOSITORY}
IMAGE_TAG=${GIT_SHA}
IMAGE_REF=${IMAGE_REF}
EOF
'''
                archiveArtifacts artifacts: 'build/ci-image.env', allowEmptyArchive: false
            }
        }

        stage('Push Image To Registry') {
            when {
                expression {
                    if (env.CHANGE_ID) {
                        return false
                    }

                    if (env.BRANCH_NAME == 'main') {
                        return true
                    }

                    return env.PRODUCTION_DEPLOY_MODE == 'tag' && (env.BRANCH_NAME ==~ /^v.*/)
                }
            }
            options {
                timeout(time: 90, unit: 'MINUTES')
            }
            steps {
                withCredentials([
                    usernamePassword(
                        credentialsId: 'registry-basic-auth',
                        usernameVariable: 'REGISTRY_USERNAME',
                        passwordVariable: 'REGISTRY_PASSWORD'
                    )
                ]) {
                    sh '''#!/usr/bin/env bash
set -euo pipefail
echo "$REGISTRY_PASSWORD" | docker login "$REGISTRY_HOST" --username "$REGISTRY_USERNAME" --password-stdin
trap 'docker logout "$REGISTRY_HOST" >/dev/null 2>&1 || true' EXIT

builder_name="gerwazy-multiarch"
if ! docker buildx inspect "$builder_name" >/dev/null 2>&1; then
  docker buildx create --name "$builder_name" --driver docker-container --use
else
  docker buildx use "$builder_name"
fi

docker run --privileged --rm tonistiigi/binfmt --install arm64 >/dev/null 2>&1 || true

tag_args=(-t "$IMAGE_REF")

if [[ "${BRANCH_NAME:-}" == "main" ]]; then
  tag_args+=(-t "$IMAGE_REPOSITORY:main")
fi

if [[ "${PRODUCTION_DEPLOY_MODE:-manual}" == "tag" ]] && [[ "${BRANCH_NAME:-}" =~ ^v.* ]]; then
  tag_args+=(-t "$IMAGE_REPOSITORY:${BRANCH_NAME}")
fi

docker buildx build \
  --progress=plain \
  --platform "$IMAGE_PLATFORMS" \
  -f docker/Dockerfile.prod \
  "${tag_args[@]}" \
  --push .

if [[ "${BRANCH_NAME:-}" == "main" ]]; then
  docker buildx imagetools inspect "$IMAGE_REPOSITORY:main"
elif [[ "${PRODUCTION_DEPLOY_MODE:-manual}" == "tag" ]] && [[ "${BRANCH_NAME:-}" =~ ^v.* ]]; then
  docker buildx imagetools inspect "$IMAGE_REPOSITORY:${BRANCH_NAME}"
else
  docker buildx imagetools inspect "$IMAGE_REF"
fi
'''
                }
            }
        }

        stage('Deploy To Staging') {
            when {
                allOf {
                    branch 'main'
                    not {
                        changeRequest()
                    }
                    expression {
                        return env.STAGING_DEPLOY_ENABLED?.toBoolean()
                    }
                }
            }
            steps {
                withCredentials([
                    sshUserPrivateKey(
                        credentialsId: 'staging-ssh-key',
                        keyFileVariable: 'STAGING_SSH_KEY',
                        usernameVariable: 'STAGING_SSH_USER'
                    )
                ]) {
                    sh '''#!/usr/bin/env bash
set -euo pipefail
ssh_opts=(
  -i "$STAGING_SSH_KEY"
  -o BatchMode=yes
  -o StrictHostKeyChecking=accept-new
)

ssh "${ssh_opts[@]}" "$STAGING_SSH_USER@$STAGING_DEPLOY_HOST" \
  "APP_IMAGE='$IMAGE_REF' \
RUNTIME_DIR='$STAGING_RUNTIME_DIR' \
RUNTIME_ENV_FILE='$STAGING_RUNTIME_ENV_FILE' \
COMPOSE_FILE='$STAGING_COMPOSE_FILE' \
HEALTHCHECK_URL='$STAGING_HEALTHCHECK_URL' \
bash -se" < scripts/cd/deploy-staging.sh
'''
                }
            }
        }

        stage('Deploy To Production') {
            when {
                expression {
                    if (!env.PRODUCTION_DEPLOY_ENABLED?.toBoolean()) {
                        return false
                    }

                    if (env.CHANGE_ID) {
                        return false
                    }

                    if (env.PRODUCTION_DEPLOY_MODE == 'manual') {
                        return env.BRANCH_NAME == 'main'
                    }

                    if (env.PRODUCTION_DEPLOY_MODE == 'tag') {
                        return env.BRANCH_NAME ==~ /^v.*/
                    }

                    return false
                }
            }
            steps {
                script {
                    if (env.PRODUCTION_DEPLOY_MODE == 'manual') {
                        timeout(time: 60, unit: 'MINUTES') {
                            input(
                                message: "Deploy ${env.IMAGE_REF} to production?",
                                ok: 'Deploy'
                            )
                        }
                    }
                }
                withCredentials([
                    sshUserPrivateKey(
                        credentialsId: 'staging-ssh-key',
                        keyFileVariable: 'PRODUCTION_SSH_KEY',
                        usernameVariable: 'PRODUCTION_SSH_USER'
                    )
                ]) {
                    sh '''#!/usr/bin/env bash
set -euo pipefail
ssh_opts=(
  -i "$PRODUCTION_SSH_KEY"
  -o BatchMode=yes
  -o StrictHostKeyChecking=accept-new
)

production_image="$IMAGE_REF"
if [[ "${PRODUCTION_DEPLOY_MODE:-manual}" == "tag" ]] && [[ "${BRANCH_NAME:-}" =~ ^v.* ]]; then
  production_image="$IMAGE_REPOSITORY:${BRANCH_NAME}"
fi

echo "Production release image: $production_image"

ssh "${ssh_opts[@]}" "$PRODUCTION_SSH_USER@$PRODUCTION_DEPLOY_HOST" \
  "APP_IMAGE='$production_image' \
RUNTIME_DIR='$PRODUCTION_RUNTIME_DIR' \
RUNTIME_ENV_FILE='$PRODUCTION_RUNTIME_ENV_FILE' \
COMPOSE_FILE='$PRODUCTION_COMPOSE_FILE' \
HEALTHCHECK_URL='$PRODUCTION_HEALTHCHECK_URL' \
bash -se" < scripts/cd/deploy-production.sh
'''
                }
            }
        }
    }

    post {
        always {
            sh '''#!/usr/bin/env bash
set -euo pipefail
rm -f "$CI_ENV_FILE" "$CI_DB_FILE"
'''
        }
    }
}
