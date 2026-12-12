#!/usr/bin/env bash

set -euo pipefail

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"

# Configuration
CONTAINER_NAME="mysql"
IMAGE="docker.io/mysql:lts"
MYSQL_ROOT_PASSWORD="mysecretpwd"
MYSQL_DATABASE="pevi"
MYSQL_PORT="3306"
VOLUME_PATH="${SCRIPT_DIR}/../data/mysql"

# Check if the container already exists and is running
if podman container exists "$CONTAINER_NAME"; then
    if [ "$(podman inspect -f '{{.State.Running}}' "$CONTAINER_NAME")" = "true" ]; then
        echo "MySQL is already running."
        exit 0
    fi

    echo "Removing existing stopped container..."
    podman rm "$CONTAINER_NAME"
fi

# Create persistent volume if necessary
#podman volume exists "$VOLUME_NAME" || podman volume create "$VOLUME_NAME"

# Start MySQL
echo "Starting MySQL..."

mkdir -p "$VOLUME_PATH"

podman run -d \
    --name "$CONTAINER_NAME" \
    --restart unless-stopped \
    -p "127.0.0.1:${MYSQL_PORT}:3306" \
    -e MYSQL_ROOT_PASSWORD="$MYSQL_ROOT_PASSWORD" \
    -e MYSQL_DATABASE="$MYSQL_DATABASE" \
    -v "${VOLUME_PATH}:/var/lib/mysql" \
    "$IMAGE"

echo "MySQL container started."
echo ""
echo "Database: $MYSQL_DATABASE"
echo "Host: 127.0.0.1"
echo "Port: $MYSQL_PORT"
echo "Username: root"
echo "Password: $MYSQL_ROOT_PASSWORD"
#echo ""
#echo "Waiting for MySQL to become ready..."

#until podman exec "$CONTAINER_NAME" \
#    mysqladmin ping -h 127.0.0.1 \
#    -uroot -p"$MYSQL_ROOT_PASSWORD" --silent 2>/dev/null; do
#    sleep 2
#done

#echo "MySQL is ready!"
