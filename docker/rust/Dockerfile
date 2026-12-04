# Dev/CI image for the Laravel Rust port of Scrumwala (spec 003, ADR 0003). NOT for production.
# Toolchain only: the source is bind-mounted from ./rust, and cargo's registry and build dirs live in named volumes so
# rebuilds are incremental. Digest pinned; bump deliberately.
FROM rust:1.100.1-slim-bookworm@sha256:e7e97f5b70b6b2ddad4aa07a235d2cf56863618ea254483aebf9e93fbac6f3bc

# curl: container healthcheck against /up.
RUN apt-get update -qq \
 && apt-get install -y -qq --no-install-recommends curl \
 && rm -rf /var/lib/apt/lists/*

WORKDIR /app
