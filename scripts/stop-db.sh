#!/usr/bin/env bash

set -euo pipefail

# Configuration
CONTAINER_NAME="mysql"

# Start MySQL
echo "Stopping and deleting container..."

if podman container exists "$CONTAINER_NAME"; then
    podman container stop "$CONTAINER_NAME"
    podman container rm "$CONTAINER_NAME"
fi

echo "MySQL container stopped and deleted."
