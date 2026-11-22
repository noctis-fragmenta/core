#!/bin/bash
cd "$(dirname "$0")"

msg=$(zenity --entry --title="Git save" --text="Describe what you changed:")

if [ -z "$msg" ]; then
  exit 1
fi

export GIT_TERMINAL_PROMPT=0

git add .
git commit -m "$msg"

if output=$(git push 2>&1); then
  zenity --info --text="Pushed to GitHub."
else
  zenity --error --text="Push failed:\n\n$output"
fi