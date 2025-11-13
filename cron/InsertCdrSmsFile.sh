#!/bin/bash

# Define the base path, assuming 'cron' and 'vendor' directories are at the same level.
BASE_PATH=$(realpath "$(dirname "$0")/..")

echo "El directorio un nivel arriba es: $BASE_PATH"

# Command to execute the Laminas task via PHP.
COMMAND="php $BASE_PATH/vendor/bin/laminas dolphin:smsc:process --scan-days=1"

# Check if the process is already running.
if pgrep -f "$COMMAND" > /dev/null; then
    echo "Process is already running."
else
    echo "Process is not running. Starting now..."
    # Use 'exec' to replace the shell with the command, saving resources.
    exec $COMMAND
fi