# AI Coding Instructions - Master Index

Canonical index of AI-assisted development assets for the DVC framework repository.

## Main Documentation

### [Copilot Instructions](copilot-instructions.md)
Primary framework guide for architecture, module patterns, controllers, handlers, DAOs, DTOs, views, security, testing, and workflow standards.

### [AI README](AI-README.md)
Practical workflow guide for planning, implementing, and documenting changes with AI in this repository.

### [API Contract Maintenance Standard](prompts/api-contract-maintenance.standard.md)
Required API parity rules when `postHandler()` actions change.

### [Storage and Caching](STORAGE-AND-CACHING.md)
Framework storage boundaries, backend selection, cache identity, shared Redis health, invalidation, and deployment validation.

### [Authentication](AUTHENTICATION.md)
BWUI credential lifecycle, authentication expiry, strong-authentication assurance, cookies, and MariaDB coordination.

## Skills

### [Triage](skills/triage/SKILL.md)
Convert issue plaintext to BDD markdown, enrich text-only Developer Notes, emit a confidence gate for delta planning, and regenerate issue summaries only in explicit summary mode.

### [Issue to Delta](skills/issue-to-delta/SKILL.md)
Create and iteratively refine `delta.<issue-id>.md` files from issue input.

### [Delta Implement Change](skills/delta-implement-change/SKILL.md)
Implement an approved delta, validate the changed slice, and close out the delta plan.

### [Delta Action Tasks](skills/delta-action-tasks/SKILL.md)
Execute structured delta task blocks embedded in application source.

### [Implement Simple CRUD](skills/implement-simple-crud/SKILL.md)
Scaffold or extend a standard CRUD module using DVC patterns.

### [Implement Rich Workspace](skills/implement-rich-workspace/SKILL.md)
Build workbench-style modules with richer record workflows.

### [Implement Authorisation](skills/implement-authorisation/SKILL.md)
Add or adjust authorization and permission workflows.

### [Convert Plaintext to Markdown](skills/convert-plaintext-to-md/SKILL.md)
Convert plain text documents to markdown using a consistent structure.

## Agent

### [Create Comprehensive AI Coding Instructions For Model](agents/create-comprehensive-AI-coding-instructions-for-model.agent.md)
Analyze module source and produce high-quality module documentation and API contract docs.

## Scripts

### [AI Helper](scripts/aiHelper.php)
Bootstraps the application and runs a PHP file inside it, for AI-driven testing. Run from the repository root:

- `php .github/scripts/aiHelper.php` prints `hello world` and exits 0.
- `php .github/scripts/aiHelper.php path/to/test.php` runs the file inside the app context (DB, config, autoload).
- Exits 1 with a usage message for more than one argument or a missing or unreadable file.
- Runs with `config::$DB_CACHE_WARNING_ENABLED` off. Scripts run against the live app database, so write only throwaway test code.

## Reference Implementations

### [Simple CRUD Example](examples)
Authoritative baseline for standard CRUD module structure and behavior.

### [Rich CRUD Workbench Example](examples/contacts)
Authoritative baseline for a two-context feed/workbench interaction model.

## Required API Parity Rules

When module actions change:

1. Update route and action behavior in code.
2. Update `src/app/{module}/{module}.api.md` in the same change.
3. Ensure `postHandler()` actions exactly match API action lists.
4. Keep request/response field names in sync with handler behavior.
5. Remove stale actions and examples.

Source of truth: [prompts/api-contract-maintenance.standard.md](prompts/api-contract-maintenance.standard.md)

## Maintenance Rules

- Folder governance convention: `README.md` in any folder is the authoritative document for that folder and should always be read for contextual governance before making changes.
- Exception: in `.github/`, use `AI-README.md` as the authoritative governance document to avoid default GitHub README rendering.
- Keep this index current when prompts, skills, agents, or examples change.
- Prefer placing AI assets under `.github/prompts`, `.github/skills`, and `.github/agents`.
- If any prompt/skill filename changes, update all references in:
  - [AI-README.md](AI-README.md)
  - [copilot-instructions.md](copilot-instructions.md)
  - [src/bin/dvc](../src/bin/dvc)
  - This index
