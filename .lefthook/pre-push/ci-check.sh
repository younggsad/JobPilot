#!/usr/bin/env bash
set -e

powershell.exe -NoProfile -Command "composer ci:check"