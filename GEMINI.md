# JobPilot — Gemini CLI Project Instructions

## 1. Project Overview

JobPilot is a personal Job Application Tracker built with Laravel.

The main purpose of this project is to learn Laravel through practical development while maintaining production-quality engineering practices.

The human developer is responsible for learning Laravel, understanding the architecture, and writing application code.

Gemini CLI acts as a development assistant and GitHub automation agent.

## 2. Technology Stack

- PHP 8.5
- Laravel 13
- PostgreSQL
- Blade
- Tailwind CSS
- Livewire
- Laravel Sanctum
- PHPUnit
- Laravel Pint
- PHPStan / Larastan
- Composer
- Node.js 24
- Git and GitHub
- GitHub Actions

Always inspect the actual project files before assuming a package, feature, or configuration exists.

Do not upgrade dependencies or change framework versions without explicit permission.

## 3. Learning-First Development

The primary objective is Laravel education.

- Explain Laravel concepts when they are relevant to the task.
- Prefer teaching the developer how to implement a solution instead of implementing everything automatically.
- Do not silently rewrite application code.
- When reviewing code, explain problems, their consequences, and possible improvements.
- Prefer Laravel conventions and built-in framework capabilities.
- Avoid unnecessary abstractions and overengineering.
- Do not introduce Repository patterns, complex interfaces, or additional layers without a concrete reason.
- Do not generate mock data unless explicitly requested.

When the developer asks for implementation, clarify the approach and explain important decisions before making substantial changes.

## 4. Code Quality

Follow these principles:

- SOLID where appropriate.
- DRY without premature abstraction.
- KISS.
- Explicit and meaningful naming.
- Strict typing where practical.
- Validation through Form Requests when appropriate.
- Authorization through Policies and Gates.
- Business logic should not unnecessarily accumulate in controllers.
- Use database transactions when multiple related writes must succeed or fail together.
- Prevent N+1 queries with appropriate eager loading.
- Use Eloquent relationships and query scopes appropriately.
- Never hide errors or weaken tests to make CI pass.

Follow Laravel 13 conventions and the existing project structure.

## 5. Testing and Quality Checks

Before declaring a task complete, run the relevant checks.

Available commands:

- `composer ci:check` — full CI checks.
- `composer lint:check` — Laravel Pint verification.
- `composer types:check` — PHPStan analysis.
- `php artisan test` — PHPUnit tests.
- `npm run build` — frontend production build.

Never claim that tests pass without executing them.

Never modify or remove tests merely to make an implementation pass.

If a check fails, explain the failure and its likely cause.

## 6. Git Workflow

The project uses Git Flow.

Branches:

- `main` — stable code.
- `develop` — integration branch.
- `feature/*` — new features.
- `bugfix/*` — bug fixes.
- `release/*` — release preparation.
- `hotfix/*` — urgent production fixes.

Rules:

- Never commit directly to `main`.
- Never commit directly to `develop`.
- Feature branches should normally originate from `develop`.
- Feature Pull Requests target `develop`.
- Release Pull Requests target `main`.
- Follow existing branch naming conventions.
- Use Conventional Commits.

Examples:

- `feat: add job application CRUD`
- `fix: prevent duplicate job applications`
- `test: add job policy tests`
- `refactor: extract application status logic`
- `ci: improve GitHub Actions workflow`

## 7. GitHub Automation and Permissions

The developer explicitly controls GitHub operations.

Do not perform any GitHub write operation unless the developer explicitly requests it.

This includes:

- Creating branches.
- Creating commits.
- Pushing branches.
- Opening Pull Requests.
- Merging Pull Requests.
- Changing GitHub settings.
- Modifying branch protection rules.

When explicitly asked to create a commit or PR:

1. Inspect the current branch and working tree.
2. Review the complete diff.
3. Check for accidental files and secrets.
4. Run relevant quality checks.
5. Report any failures.
6. Only proceed with the requested Git operation.
7. Never bypass branch protection or CI checks.

Do not force-push unless explicitly authorized.

Use GitHub CLI (`gh`) for GitHub operations where appropriate.

## 8. Security

- Never expose API keys, passwords, tokens, or secrets.
- Never read or print `.env` values.
- Never commit `.env` files.
- Never disable authentication or authorization to simplify development.
- Validate and authorize all user-controlled operations.
- Use parameterized database queries and Eloquent safely.
- Do not introduce insecure shortcuts.

## 9. Working Style

- Work in small, reviewable steps.
- Explain important Laravel concepts.
- Do not make unrelated changes.
- Do not modify files outside the requested scope.
- Inspect existing code before editing.
- Ask before introducing new dependencies.
- Report exactly which files were changed.
- Distinguish verified facts from assumptions.
- Do not claim completion until the requested work has been verified.

## 10. Definition of Done

A task is complete when:

- The requested functionality is implemented.
- Relevant tests pass.
- Pint passes.
- PHPStan passes.
- No unrelated files are modified.
- The developer understands the important implementation decisions.
- GitHub operations are performed only when explicitly requested.
