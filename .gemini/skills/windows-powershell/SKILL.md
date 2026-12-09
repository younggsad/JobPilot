---
name: windows-powershell
description: Native Windows development environment expertise. Use whenever executing terminal commands, managing files, running PHP, Composer, Laravel Artisan, npm, Git, or development tools on Windows using PowerShell.
---

# Windows PowerShell Development Skill

## 1. Environment

The development environment is:

- OS: Windows 11
- Shell: Windows PowerShell
- Project path: `D:\Herd\jobpilot`
- PHP runtime: Laravel Herd
- PHP version: 8.5
- Composer: 2.x
- Node.js: 24.x
- Package manager: npm
- IDE: Visual Studio Code

Always inspect the actual environment instead of assuming versions or installation paths.

## 2. Shell Rules

- Use native Windows PowerShell commands.
- Do not use Bash, Zsh, Linux shell syntax, or WSL commands.
- Do not assume Git Bash is available.
- Prefer commands compatible with Windows PowerShell 5.1 unless PowerShell 7 features are explicitly verified.
- Do not use `&&` or `||` for command chaining because they are not supported in Windows PowerShell 5.1.
- Prefer separate commands and inspect their exit codes when necessary.
- Use PowerShell variables with `$variableName`.
- Use environment variables with `$env:VARIABLE_NAME`.
- Use double quotes around paths containing spaces.
- Use backslashes for native Windows paths.
- Exception: Git Bash is allowed only when executing Lefthook-managed `.sh` scripts. Do not use it for ordinary project commands or manual development operations.

## 3. File and Directory Operations

Use these native PowerShell commands:

| Operation            | Command                        |
| -------------------- | ------------------------------ |
| Current directory    | `Get-Location`                 |
| Change directory     | `Set-Location`                 |
| List files           | `Get-ChildItem`                |
| Read file            | `Get-Content`                  |
| Search file contents | `Select-String`                |
| Check file existence | `Test-Path`                    |
| Create directory     | `New-Item -ItemType Directory` |
| Create file          | `New-Item -ItemType File`      |
| Copy file            | `Copy-Item`                    |
| Move file            | `Move-Item`                    |
| Remove file          | `Remove-Item`                  |

Before deleting or overwriting files:

1. Inspect the target path.
2. Confirm that the operation is necessary.
3. Preserve existing user changes.
4. Never delete files outside the requested scope.

Do not use destructive commands such as recursive deletion without explicit authorization.

## 4. Project Commands

Use native Windows-compatible commands for the development stack.

### PHP and Laravel

```powershell
php --version
php artisan about
php artisan route:list
php artisan migrate:status
php artisan test
php artisan optimize:clear
```

### Composer

```powershell
composer --version
composer install
composer validate
composer ci:check
composer lint:check
composer types:check
```

Do not run dependency updates or change package versions without permission.

### Node.js and npm

```powershell
node --version
npm --version
npm install
npm run build
npm run dev
```

Preserve existing package scripts.

### Git

```powershell
git status
git branch
git diff
git diff --check
git log --oneline -10
git remote -v
```

Use Git commands natively in PowerShell.

Never use destructive Git commands to discard user changes without explicit authorization.

## 5. Executable Invocation

- Use `php artisan` for Laravel commands.
- Use `composer` for Composer scripts.
- Use `npm` for Node.js scripts.
- Use `git` for version control.
- Use `gh` for GitHub CLI operations.
- Prefer `php vendor/bin/<tool>` when executing PHP tools directly.
- Verify that an executable exists before invoking it.

Do not assume Unix executable permissions or `.sh` scripts work natively in PowerShell.

## 6. Environment Variables and Secrets

PowerShell environment variables:

```powershell
$env:APP_ENV
$env:GEMINI_API_KEY
```

Set a variable for the current session:

```powershell
$env:APP_ENV = "local"
```

Never:

- Print API keys, passwords, tokens, or secrets.
- Include secrets in terminal output.
- Save secrets in source code.
- Commit `.env` files.
- Put API keys in `GEMINI.md` or `SKILL.md`.
- Pass secrets as command-line arguments if a secure input mechanism is available.

When checking whether a secret exists, check only whether it is configured, never its value.

## 7. Command Execution Safety

Before running a command:

1. Identify what the command does.
2. Determine whether it modifies files, dependencies, databases, or Git history.
3. Check whether it can overwrite or delete existing data.
4. Execute only operations relevant to the requested task.

For commands with potentially destructive effects, request explicit user approval.

Do not execute multiple unrelated commands in one script.

Do not hide errors or ignore non-zero exit codes.

## 8. GitHub Operations

Use GitHub CLI through PowerShell.

Examples:

```powershell
gh auth status
gh repo view
gh pr list
gh run list
```

GitHub write operations require explicit user instructions.

Never commit, push, create PRs, merge PRs, or change repository settings automatically.

## 9. Reporting

After executing commands:

- Report the commands executed.
- Report whether they succeeded.
- Show relevant errors without exposing secrets.
- Identify modified files.
- Never claim success without verifying the result.
- Explain Windows-specific limitations when they affect the operation.

## 10. Priority

When working on Windows:

1. Follow this skill for shell commands.
2. Follow `GEMINI.md` for JobPilot project rules.
3. Follow the developer's explicit instructions.
4. Preserve user changes and project configuration.
