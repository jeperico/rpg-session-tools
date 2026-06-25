# GSD on Kiro — User Guide

A minimal port of the [GSD (Get Shit Done)](https://github.com/gsd-build/get-shit-done) workflow to Kiro CLI. Use it when a task is big enough that you want explicit Plan → Execute → Verify phases with persistent state, instead of one long chat.

## What's installed

```
~/.kiro/agents/
  gsd.json              ← orchestrator
  gsd-researcher.json   ← read-only investigation
  gsd-planner.json      ← writes .gsd/PLAN.md
  gsd-implementer.json  ← writes code (no commits)
  gsd-reviewer.json     ← runs verification, updates STATE/SUMMARY
~/.kiro/skills/gsd/
  SKILL.md              ← workflow overview (loaded on demand)
  state-files.md        ← schema for the 6 .md files
  workflow-phases.md    ← phase contract + DAG skeleton
  README.md             ← this file
~/.kiro/prompts/
  gsd-init.md           ← bootstraps .gsd/ in any project
```

## Quick start

```bash
cd ~/path/to/your/project
kiro-cli chat
```

Inside Kiro:

```
/agent gsd
@gsd-init                  # only the first time, in this project
```

After init, give it a task:

```
add a CSV export button to the reports page
```

The orchestrator will:
1. Spawn `gsd-researcher` (fresh session) → finds relevant code, reports back.
2. Spawn `gsd-planner` (fresh session) → writes `.gsd/PLAN.md`.
3. Spawn `gsd-implementer` (fresh session) → executes `PLAN.md`, appends to `.gsd/SUMMARY.md`.
4. Spawn `gsd-reviewer` (fresh session) → runs `PLAN.md` Verification, updates `.gsd/STATE.md`.
5. On PASS, ask you whether to commit. On FAIL, retry up to 2× with the blocker as added context.

You can monitor each subagent in the TUI with `Ctrl+G`.

## The six state files (in your project's `.gsd/`)

| File              | What it holds                                                      |
|-------------------|--------------------------------------------------------------------|
| `PROJECT.md`      | Vision, stack, constraints (set during init).                      |
| `REQUIREMENTS.md` | v1 / v2 requirements with phase tracing.                           |
| `ROADMAP.md`      | What's done, current focus, what's next.                           |
| `STATE.md`        | Current decisions, blockers, last verification result.             |
| `PLAN.md`         | The single atomic task currently being executed (overwritten).     |
| `SUMMARY.md`      | Append-only history of completed tasks (with verdicts and commits).|

These files are the only memory carried between subagents. That's how main-context stays small while work continues.

## Recovery

If the pipeline gets stuck:

- **Reviewer keeps failing.** Check `.gsd/STATE.md` `Blockers` section. Either fix manually and ask the orchestrator to re-verify, or rewrite the task and start over.
- **Implementer goes off-scope.** It is constrained by `deniedPaths` (no writes to `.git`, `node_modules`, etc.) and is told to refuse non-trivial deviations from `PLAN.md`. If it still drifts, tighten the plan's `Files to touch` section.
- **Stale plan after a failed task.** Tell the orchestrator "discard the current plan" — it will clear `.gsd/PLAN.md` back to a heading.
- **Need to inspect a stage's reasoning.** Open Kiro's session monitor (`Ctrl+G`) — each stage is its own session.

## Constraints by design (vs full GSD)

- **No wave execution** — one atomic task at a time.
- **No automatic atomic-commit-per-task** — orchestrator only suggests commits, you confirm.
- **No model profiles, milestone archival, brownfield analysis.**

These are deliberately out of scope for the minimal port. Adding them later is mostly a matter of new subagents and orchestrator branches, not a redesign.

## Customization tips

- **Per-project tools.** If your project uses something the implementer doesn't recognize, drop a workspace-local override at `<project>/.kiro/agents/gsd-implementer.json` with extra `allowedCommands`.
- **Different tests per language.** The reviewer reads `PLAN.md` Verification verbatim, so the planner picks the right commands automatically — no agent edit needed.
- **Tighter or looser auto-approval.** Edit `toolsSettings.execute_bash.autoAllowReadonly` and `allowedCommands` per agent.
- **Keyboard shortcut conflict.** Orchestrator binds `Ctrl+Shift+G`. Change `keyboardShortcut` in `~/.kiro/agents/gsd.json` if it clashes.

## Why this works

GSD's core insight: keep the main session lean by spawning **fresh subagents per task**, with persistent files as the only memory. Kiro's `subagent` tool already supports DAG pipelines with `depends_on`, and each stage is a fresh persistent session — exactly what's needed. We didn't build new mechanism; we just wired existing primitives into the GSD shape.
