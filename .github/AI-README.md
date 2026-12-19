# AI README for .github AI Governance

This document explains how to run AI workflows effectively in the DVC repository.

## Contextual Governance Convention

`README.md` in any folder is the authoritative governance document for that folder and should always be read for contextual governance before planning or implementing changes in that folder.

Exception: in `.github/`, `AI-README.md` is the authoritative governance document to avoid default GitHub README rendering.

## Start Here

1. Read [copilot-instructions.md](copilot-instructions.md) for framework conventions and coding standards.
2. Read [AI-CODING-INDEX.md](AI-CODING-INDEX.md) for the complete AI asset map.
3. Pick the workflow below that matches your task.

For storage, cache configuration, or invalidation changes, also read
[Storage and Caching](STORAGE-AND-CACHING.md).
For BWUI credential expiry or authentication-coordination changes, also read
[Authentication](AUTHENTICATION.md).

## Core Workflows

### 1. Issue to Implementation (Delta Flow)

Use this when starting from an issue or plain requirement text.

1. Run [skills/issue-to-delta/SKILL.md](skills/issue-to-delta/SKILL.md) to produce or refine a delta plan.
2. Resolve open questions until the issue is implementation-ready.
3. Implement using [skills/delta-implement-change/SKILL.md](skills/delta-implement-change/SKILL.md).
4. If actions changed, enforce API parity using [prompts/api-contract-maintenance.standard.md](prompts/api-contract-maintenance.standard.md).

### 2. Execute Embedded Delta Task Blocks

Use this when code contains explicit delta task comments.

1. Run [skills/delta-action-tasks/SKILL.md](skills/delta-action-tasks/SKILL.md).
2. Implement all tasks in dependency order.
3. Replace the delta block with a concise implementation note.
4. Update module docs and API docs where required.

### 3. Build or Extend Modules

Use these targeted prompts depending on scope.

- [skills/implement-simple-crud/SKILL.md](skills/implement-simple-crud/SKILL.md) for straightforward CRUD modules.
- [skills/implement-rich-workspace/SKILL.md](skills/implement-rich-workspace/SKILL.md) for feed/workbench style modules.
- [skills/implement-authorisation/SKILL.md](skills/implement-authorisation/SKILL.md) for auth and permission flows.

### 4. Generate Module Documentation

Use [agents/create-comprehensive-AI-coding-instructions-for-model.agent.md](agents/create-comprehensive-AI-coding-instructions-for-model.agent.md).

Expected outputs:

- Module `README.md` documenting architecture and usage.
- Module `{module}.api.md` when `postHandler()` actions exist.

### 5. Convert Text Documents to Markdown

Use [skills/convert-plaintext-to-md/SKILL.md](skills/convert-plaintext-to-md/SKILL.md).

### 6. Test Code Paths with the AI Helper

Use [scripts/aiHelper.php](scripts/aiHelper.php) to run a throwaway PHP file inside the bootstrapped application.

1. Write the test file to a temporary location.
2. Run `php .github/scripts/aiHelper.php <file>` from the repository root.
3. Remove the test file afterwards.

The script runs against the live app database. Do not write destructive queries without confirming the target.

## API Contract Parity Checklist

Apply this whenever `postHandler()` actions are added, renamed, or removed.

- API file path: `src/app/{module}/{module}.api.md`
- Action parity: documented actions match `postHandler()` exactly
- Request parity: documented fields match handler expectations
- Response parity: documented payloads reflect actual `json::ack` / `json::nak` behavior
- Example parity: keep curl examples practical and current

Source of truth: [prompts/api-contract-maintenance.standard.md](prompts/api-contract-maintenance.standard.md)

## Quick Reference

| Need | Use |
|---|---|
| Plan change from issue text | [skills/issue-to-delta/SKILL.md](skills/issue-to-delta/SKILL.md) |
| Implement prepared delta | [skills/delta-implement-change/SKILL.md](skills/delta-implement-change/SKILL.md) |
| Execute inline delta tasks | [skills/delta-action-tasks/SKILL.md](skills/delta-action-tasks/SKILL.md) |
| Build simple CRUD module | [skills/implement-simple-crud/SKILL.md](skills/implement-simple-crud/SKILL.md) |
| Build rich workspace module | [skills/implement-rich-workspace/SKILL.md](skills/implement-rich-workspace/SKILL.md) |
| Add authorization features | [skills/implement-authorisation/SKILL.md](skills/implement-authorisation/SKILL.md) |
| Keep API docs in sync | [prompts/api-contract-maintenance.standard.md](prompts/api-contract-maintenance.standard.md) |
| Generate module docs | [agents/create-comprehensive-AI-coding-instructions-for-model.agent.md](agents/create-comprehensive-AI-coding-instructions-for-model.agent.md) |
| Run a test script inside the app | [scripts/aiHelper.php](scripts/aiHelper.php) |

## Maintenance Notes

- Keep file names stable for prompts, skills, and agents.
- If an AI asset is renamed, update references in:
  - [AI-CODING-INDEX.md](AI-CODING-INDEX.md)
  - [copilot-instructions.md](copilot-instructions.md)
  - Any affected prompt/skill documentation
- Keep examples and wording DVC-specific, not CMS-specific.
