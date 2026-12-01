#!/usr/bin/env sh
# Links every skill from .agents/skills into .claude/skills (source of truth: .agents/skills).
set -eu
cd "$(dirname "$0")/.."

mkdir -p .claude/skills

for dir in .agents/skills/*/; do
    name=$(basename "$dir")
    target=".claude/skills/$name"
    if [ -L "$target" ]; then
        continue
    fi
    if [ -d "$target" ]; then
        if [ -d ".agents/skills/$name" ] && diff -rq "$target" ".agents/skills/$name" >/dev/null; then
            rm -rf "$target"
        else
            echo "skip $name: .claude/skills/$name is a real directory that differs from .agents/skills/$name" >&2
            continue
        fi
    fi
    ln -s "../../.agents/skills/$name" "$target"
    echo "linked $name"
done

for link in .claude/skills/*; do
    if [ -L "$link" ] && [ ! -e "$link" ]; then
        rm "$link"
        echo "removed dangling $(basename "$link")"
    fi
done
