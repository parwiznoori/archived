---
name: archive-graphify
description: Use the archive project's local Graphify code graph for cross-module navigation, source relationship tracing, and impact assessment when working on the government archive.
---

# Archive Graphify

1. From the repository root, check for `graphify-out/graph.json`. If missing or stale, run `powershell -NoProfile -File Scripts/Update-ArchiveGraph.ps1`. The script was tested with Graphify 0.9.134 and stages only allowed Git-tracked source paths.
2. Run `graphify query "source-level question"` from the repository root. If Graphify is outside the shell PATH, check `$env:USERPROFILE\.local\bin\graphify.exe` or the location printed by `uv tool dir --bin`.
3. Open the relevant source files and verify relationships before making changes or drawing security conclusions. Use normal source search if Graphify is unavailable.

Keep the graph and questions internal. Use only the repository script for extraction and keep records, SQL dumps, environment settings, document files and secret configuration outside the graph.
