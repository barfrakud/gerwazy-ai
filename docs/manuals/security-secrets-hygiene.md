# Security / Secrets Hygiene

This guide defines a minimal baseline for safe public publication and day-to-day secret handling.

## Do Not Commit

- `.env`, `runtime.env`, private key files (`*.pem`, `*.p12`, `*.pfx`, `id_rsa`, `id_ed25519`)
- API keys, tokens, passwords, or private infrastructure credentials
- raw production dumps, backups, or logs containing sensitive values

## Local Protection

1. Install `gitleaks` and verify it is available in `PATH`.
2. Configure the project hook:
   `bash scripts/security/install-hooks.sh`
3. Run full local scan before pushing:
   `bash scripts/security/scan-secrets.sh`

## CI Protection

- Secret scanning should run in the CI pipeline before build or release.
- Reuse `bash scripts/security/scan-secrets.sh` on the build agent and fail the pipeline on detected secrets.
- Treat any CI hit as a security incident until confirmed as false positive.

## If A Secret Leak Already Happened

Preferred public-release strategy:
1. Keep the original repository private (historical archive).
2. Create a new public repository with a clean history.
3. Copy only sanitized source snapshot (no old `.git` history).
4. Rotate all potentially exposed credentials.
5. Run secret scans locally and in CI before first public commit.

Alternative strategy (higher risk and complexity):
1. Rewrite existing git history to purge leaked files/patterns.
2. Force-push rewritten history and invalidate old clones.
3. Rotate credentials again and re-scan repository and history.

## Publication Checklist

1. Runtime config enforces required secrets (no weak default fallbacks).
2. Documentation/examples use placeholders (`example.com`, generic users/paths).
3. Development seeders are blocked outside local/testing unless explicitly allowed.
4. Local and CI secret scanning are both active.
5. First public commit is created only after all checks pass.
