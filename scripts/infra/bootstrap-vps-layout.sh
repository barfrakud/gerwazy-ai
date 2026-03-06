#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="${1:-/srv/gerwazy}"
TARGET_USER="${TARGET_USER:-${SUDO_USER:-}}"

if [[ "${EUID}" -ne 0 ]]; then
    echo "Run this script as root (for example: sudo $0)." >&2
    exit 1
fi

if [[ -z "${TARGET_USER}" ]]; then
    echo "Unable to determine target owner. Run via sudo or set TARGET_USER." >&2
    exit 1
fi

if ! id "${TARGET_USER}" >/dev/null 2>&1; then
    echo "Target user does not exist: ${TARGET_USER}" >&2
    exit 1
fi

TARGET_GROUP="$(id -gn "${TARGET_USER}")"

create_dir() {
    local path="$1"
    local owner="$2"
    local mode="$3"

    install -d -m "${mode}" "${path}"
    chown "${owner}" "${path}"
    chmod "${mode}" "${path}"
}

create_file() {
    local path="$1"
    local owner="$2"
    local mode="$3"

    if [[ ! -e "${path}" ]]; then
        : > "${path}"
    fi

    chown "${owner}" "${path}"
    chmod "${mode}" "${path}"
}

create_dir "${ROOT_DIR}" "root:root" 755

create_dir "${ROOT_DIR}/infra" "${TARGET_USER}:${TARGET_GROUP}" 755
create_dir "${ROOT_DIR}/infra/registry" "${TARGET_USER}:${TARGET_GROUP}" 755
create_dir "${ROOT_DIR}/infra/registry/auth" "${TARGET_USER}:${TARGET_GROUP}" 755
create_dir "${ROOT_DIR}/infra/registry/data" "${TARGET_USER}:${TARGET_GROUP}" 755
create_dir "${ROOT_DIR}/infra/registry/logs" "${TARGET_USER}:${TARGET_GROUP}" 755
create_file "${ROOT_DIR}/infra/registry/docker-compose.yml" "${TARGET_USER}:${TARGET_GROUP}" 644
create_file "${ROOT_DIR}/infra/registry/registry.env" "${TARGET_USER}:${TARGET_GROUP}" 600

create_dir "${ROOT_DIR}/infra/jenkins" "${TARGET_USER}:${TARGET_GROUP}" 755
create_dir "${ROOT_DIR}/infra/jenkins/casc" "${TARGET_USER}:${TARGET_GROUP}" 755
create_file "${ROOT_DIR}/infra/jenkins/docker-compose.yml" "${TARGET_USER}:${TARGET_GROUP}" 644
create_file "${ROOT_DIR}/infra/jenkins/jenkins.env" "${TARGET_USER}:${TARGET_GROUP}" 600

create_dir "${ROOT_DIR}/runtime-staging" "${TARGET_USER}:${TARGET_GROUP}" 755
create_dir "${ROOT_DIR}/runtime-staging/shared" "${TARGET_USER}:${TARGET_GROUP}" 755
create_file "${ROOT_DIR}/runtime-staging/docker-compose.prod.yml" "${TARGET_USER}:${TARGET_GROUP}" 644
create_file "${ROOT_DIR}/runtime-staging/runtime.env" "${TARGET_USER}:${TARGET_GROUP}" 600

create_dir "${ROOT_DIR}/runtime-prod" "${TARGET_USER}:${TARGET_GROUP}" 755
create_dir "${ROOT_DIR}/runtime-prod/shared" "${TARGET_USER}:${TARGET_GROUP}" 755
create_file "${ROOT_DIR}/runtime-prod/docker-compose.prod.yml" "${TARGET_USER}:${TARGET_GROUP}" 644
create_file "${ROOT_DIR}/runtime-prod/runtime.env" "${TARGET_USER}:${TARGET_GROUP}" 600

create_dir "${ROOT_DIR}/repo" "${TARGET_USER}:${TARGET_GROUP}" 755
create_dir "${ROOT_DIR}/repo/gerwazy" "${TARGET_USER}:${TARGET_GROUP}" 755

echo "Prepared VPS layout under: ${ROOT_DIR}"
echo "Owner for editable paths: ${TARGET_USER}:${TARGET_GROUP}"
echo "Jenkins data is expected in the Docker named volume: jenkins_home"
echo "Runtime split prepared: runtime-staging and runtime-prod"
