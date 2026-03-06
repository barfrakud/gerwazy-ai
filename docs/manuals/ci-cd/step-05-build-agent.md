# Stage 5 - Build Agent Installation

The build agent is the executor for checkout, tests, and image builds.
In this setup it should connect outward to Jenkins, without opening extra ports on your home network.

## Goal

Add a separate execution machine to the pipeline.

## Recommended standard for this project

At this stage, the recommended option is intentionally simple and aligned with the current repository:
- hypervisor: `VMware Workstation Pro`
- alternative: `VirtualBox`, if it is more stable for you
- VM architecture: `x86_64` / `amd64`
- guest OS: `Ubuntu Server 22.04 LTS`
- container runtime on the agent: `Docker`

Not recommended right now:
- starting with the Red Hat family plus Podman as the first approach for this repo,
- changing too many variables at once.

Reason:
- the current `Jenkinsfile` runs `docker build`, `docker login`, and `docker push` directly,
- the immediate goal is to reach the first green CI run, not to validate Docker-to-Podman compatibility.

## Recommended VM sizing

Reasonable minimum:
- `4 vCPU`
- `8 GB RAM`
- `60 GB` SSD

Comfortable:
- `6 vCPU`
- `12 GB RAM`
- `80 GB` SSD

Networking:
- preferably `Bridged`, so the VM has its own IP in your LAN,
- if you use NAT, make sure the VM has stable outbound HTTPS access to Jenkins, GitHub, and the registry.

## Ubuntu Server 22.04 LTS installation type

In the installer choose:
- standard `Ubuntu Server`
- no GUI
- `OpenSSH server`
- no extras like Docker snap, LXD, or MicroK8s

The most practical option:
- minimal or standard server install
- guided partitioning is fine
- hostname such as `gerwazy-build-agent`

If you create a fresh VM from scratch and want fewer package workarounds, Ubuntu 24.04 LTS would also be simpler. This guide stays on 22.04 to keep one stable standard.

## Scope

1. Prepare the VM and OS.
2. Install Java and build tools.
3. Install Docker.
4. Connect the inbound agent to Jenkins.

## What to install on the VM

The agent needs:
- Java to run the Jenkins agent,
- Docker Engine,
- Git,
- Node.js and npm,
- PHP CLI compatible with the project,
- Composer,
- SQLite,
- basic system tools.

## Prepare the system

After the first VM boot:

```bash
sudo apt update
sudo -y upgrade
sudo apt install -y ca-certificates curl gnupg lsb-release software-properties-common git unzip zip jq build-essential
```

## Java for the Jenkins agent

For the current Jenkins version, Java 17 or newer is enough.
On Ubuntu 22.04 the simplest stable option is:

```bash
sudo apt install -y openjdk-17-jre-headless
java -version
```

## Docker Engine

Install Docker from the official repository:

```bash
sudo install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg | sudo gpg --dearmor -o /etc/apt/keyrings/docker.gpg
sudo chmod a+r /etc/apt/keyrings/docker.gpg
echo \
  "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.gpg] https://download.docker.com/linux/ubuntu \
  $(. /etc/os-release && echo "$VERSION_CODENAME") stable" | \
  sudo tee /etc/apt/sources.list.d/docker.list >/dev/null
sudo apt update
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo systemctl enable --now docker
docker --version
docker compose version
```

## Node.js and npm

For the current pipeline, keep a modern LTS version such as Node 20:

```bash
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
node -v
npm -v
```

## PHP 8.2, Composer, and SQLite

Because Ubuntu 22.04 does not provide the smoothest PHP 8.2 path out of the box, add the PHP repository:

```bash
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.2-cli php8.2-mbstring php8.2-sqlite3 php8.2-xml php8.2-curl php8.2-zip composer sqlite3
php -v
php -m | grep -E 'mbstring|pdo_sqlite|sqlite3'
composer --version
```

That covers the current `Jenkinsfile` requirements:
- `php`
- `composer`
- `npm`
- `docker`
- PHP extensions `mbstring`, `pdo_sqlite`, `sqlite3`

## Agent user

The cleanest model:
- separate user `jenkins`
- dedicated work directory
- membership in the `docker` group

```bash
sudo adduser --disabled-password --gecos "" jenkins
sudo usermod -aG docker jenkins
sudo mkdir -p /home/jenkins/agent
sudo chown -R jenkins:jenkins /home/jenkins
```

Later, set the Jenkins node remote root directory to:
- `/home/jenkins/agent`

## Verification before connecting to Jenkins

Before creating the node, check:

```bash
java -version
git --version
docker --version
docker compose version
node -v
npm -v
php -v
composer --version
```

At this point the VM should be ready for:
- adding the node in Jenkins,
- downloading `agent.jar`,
- starting the inbound agent.

## Add the node in Jenkins

In Jenkins UI:
1. Open `Manage Jenkins` -> `Nodes`.
2. Click `New Node`.
3. Set the name:
   - `gerwazy-build-agent`
4. Choose:
   - `Permanent Agent`

Node configuration:
- `Number of executors`: `1`
- `Remote root directory`: `/home/jenkins/agent`
- `Labels`: `docker-builder`
- `Usage`: `Only build jobs with label expressions matching this node`
- `Launch method`: `Launch agent by connecting it to the controller`

If Jenkins shows the WebSocket option:
- enable `WebSocket`

That matters because:
- the controller does not open port `50000`,
- the agent connects outward over HTTPS.

## First manual agent start

After saving the node, Jenkins will show:
- the node name,
- the secret,
- an example connection command.

Important:
- Jenkins shows a ready-made `curl ...` plus `java -jar ... -secret ...` command; for the first manual run, copying it exactly is the safest option
- take the `secret` from the node screen (`Nodes` -> `gerwazy-build-agent`) from the generated `java -jar agent.jar ... -secret ...` command
- it is not a user password and not a GitHub or Jenkins API token

On the VM run:

```bash
sudo -iu jenkins
mkdir -p /home/jenkins/agent
curl -fsSL -o /home/jenkins/agent/agent.jar https://jenkins.example.com/jnlpJars/agent.jar
ls -lh /home/jenkins/agent/agent.jar
```

Then start the agent in this format:

```bash
java -jar /home/jenkins/agent/agent.jar \
  -url https://jenkins.example.com/ \
  -secret PASTE_THE_SECRET_FROM_JENKINS_UI \
  -name gerwazy-build-agent \
  -webSocket \
  -workDir /home/jenkins/agent
```

This is the first connection test.
Run the agent manually before using systemd so you can:
- confirm connectivity,
- watch logs live,
- avoid debugging multiple layers at once.

After you see `Connected`, move the same secret into `/etc/jenkins-agent/agent.env` and then create a systemd service.

Operational note:
- the `jenkins` user does not need `sudo` and typically should not have it,
- perform system-level operations (`/etc/systemd`, `systemctl`) from the host operator account with `sudo`.

## What should happen after a successful connection

After the command runs:
- the node should switch to `Online`,
- a queued pipeline build can start,
- Jenkins should assign builds to the `docker-builder` label.

## Final form: run as a systemd service

Only move to systemd after the manual run works correctly.

### Who should do what

- files under `/etc/systemd/system` should be created as `root`
- the agent process itself should run as user `jenkins`
- the working directory and `agent.jar` stay in `/home/jenkins/agent`

File:
- `/etc/systemd/system/jenkins-agent.service`

Example:

```ini
[Unit]
Description=Jenkins Build Agent
After=network-online.target docker.service
Wants=network-online.target

[Service]
EnvironmentFile=/etc/jenkins-agent/agent.env
User=jenkins
WorkingDirectory=/home/jenkins/agent
ExecStart=/usr/bin/java -jar /home/jenkins/agent/agent.jar -url https://jenkins.example.com/ -secret ${JENKINS_AGENT_SECRET} -name gerwazy-build-agent -webSocket -workDir /home/jenkins/agent
Restart=always
RestartSec=10

[Install]
WantedBy=multi-user.target
```

Prepare the secret file first as root:

```bash
sudo install -d -m 700 /etc/jenkins-agent
sudo sh -c 'cat > /etc/jenkins-agent/agent.env <<EOF
JENKINS_AGENT_SECRET=PASTE_THE_SECRET_FROM_JENKINS_UI
EOF'
sudo chown root:root /etc/jenkins-agent/agent.env
sudo chmod 600 /etc/jenkins-agent/agent.env
```

After saving:

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now jenkins-agent
sudo systemctl status jenkins-agent
```

Service logs:

```bash
sudo journalctl -u jenkins-agent -f
```

If the agent secret was exposed by mistake, regenerate it:
- the simplest method is to delete and recreate the node in Jenkins,
- replace the secret in `/etc/jenkins-agent/agent.env`,
- restart the service with `sudo systemctl restart jenkins-agent`.

## Quick troubleshooting

If the agent does not connect correctly, check:

```bash
curl -I https://jenkins.example.com/login
sudo -iu jenkins java -version
sudo -iu jenkins docker version
sudo journalctl -u jenkins-agent -n 100 --no-pager
```

Most common causes:
- wrong `secret`,
- typo in the node name,
- missing `-webSocket`,
- missing Docker access for the `jenkins` user,
- firewall or proxy blocks outbound HTTPS.

## Minimum checklist

The agent should have:
- Java,
- Git,
- PHP CLI compatible with the app,
- Composer,
- Node.js and npm,
- image build tools,
- Internet access,
- HTTPS connectivity to Jenkins, GitHub, and the registry.

For the current pipeline, PHP must minimally include:
- `mbstring`,
- `pdo_sqlite`,
- `sqlite3`.

After connection:
- the agent is `online`,
- it has a label, ideally `docker-builder`,
- it can execute a simple `echo` job, checkout, and a test login to the registry.

The agent workspace must be writable by the Jenkins user so `npm run build` can overwrite `public/build` without errors.

## Good practices

- Do not mix the build agent role with the application runtime role.
- Give the agent only the credentials it actually needs.
- If you choose Podman later, verify compatibility with pipeline plugins and commands first.
- Do not install Jenkins controller software on the agent. Install only the tools and the agent process.

## Acceptance criteria

Move on only when:
- Jenkins stably sees the agent online,
- the agent can clone the repo and talk to the registry.

## Next step

After acceptance, continue with:
- [Stage 6 - CI](./step-06-ci-pipeline.md)
