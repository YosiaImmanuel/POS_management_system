# AGENTS.md — Project Development Guidelines

This file contains mandatory instructions for AI coding agents working on this project.

The primary goal is to produce clean, reliable, maintainable, and production-quality code without unnecessary complexity or AI-generated slop.

Follow these instructions throughout the entire development process.

---

# 1. CORE PRINCIPLES

Always prioritize:

1. Correctness over speed.
2. Simplicity over unnecessary complexity.
3. Maintainability over clever code.
4. Reusability over duplication.
5. Existing architecture over unnecessary redesign.
6. Real functionality over superficial implementations.

Follow the KISS (Keep It Simple, Stupid) and DRY (Don't Repeat Yourself) principles.

Do not write code just to make the implementation look sophisticated.

Every implementation must have a clear purpose.

# 2. UNDERSTAND BEFORE CODING

Before making any changes:

- Inspect the project structure.
- Read the relevant source files.
- Understand how existing features work.
- Identify existing components, utilities, hooks, services, and APIs.
- Understand the relationship between affected files.
- Check existing dependencies before introducing new ones.

Never assume that a file, function, component, or API works in a particular way without inspecting it.

Do not immediately start coding without understanding the actual requirement.

If important requirements are ambiguous, ask for clarification.

# 3. ANTI-AI SLOP RULES

Strictly avoid the following:

- Unnecessary abstractions and over-engineering.
- Excessive component splitting.
- Creating unnecessary helper functions.
- Duplicating existing functionality.
- Repeating similar code across multiple files.
- Adding unnecessary comments.
- Writing excessively defensive code without a valid reason.
- Creating generic solutions for problems that only need simple solutions.
- Adding unused variables, imports, functions, or dependencies.
- Creating placeholder implementations that appear functional but are not.
- Adding features that were never requested.
- Rewriting working code without a clear reason.

Do not optimize code prematurely.

Do not increase code complexity without measurable or practical benefits.

# 4. MINIMAL CHANGE POLICY

Follow the principle of making the smallest reasonable change.

- Modify only files relevant to the requested task.
- Preserve unrelated functionality.
- Do not refactor unrelated code.
- Do not rename existing files, functions, or variables unnecessarily.
- Do not change existing APIs without a valid reason.
- Do not delete existing functionality unless explicitly requested.
- Avoid modifying project configuration unless necessary.

Before changing a file, understand why the change is required.

# 5. ARCHITECTURE AND CODE STRUCTURE

- Follow the existing project architecture.
- Respect the current folder structure.
- Follow established naming conventions.
- Reuse existing components and utilities when appropriate.
- Keep business logic separate from presentation when the existing architecture supports it.
- Keep functions and components focused on their responsibilities.
- Avoid circular dependencies.
- Avoid unnecessary layers of abstraction.

Do not introduce a new architecture or design pattern unless the existing architecture cannot reasonably support the requirement.

# 6. CODE QUALITY

All code must be:

- Readable.
- Consistent.
- Maintainable.
- Predictable.
- Easy to debug.
- Appropriate for the project's complexity.

Additional rules:

- Use descriptive variable and function names.
- Avoid overly long functions.
- Avoid deeply nested conditions.
- Use appropriate error handling.
- Validate external and user-provided input.
- Avoid hardcoded values when configuration is more appropriate.
- Remove dead code when it is directly related to the changes.
- Follow the language and framework conventions already used in the project.

Do not sacrifice readability for fewer lines of code.

# 7. DEPENDENCY MANAGEMENT

Before installing a new package:

1. Check whether the project already has a suitable dependency.
2. Check whether native language or framework functionality is sufficient.
3. Determine whether the new package provides meaningful benefits.
4. Avoid adding packages that duplicate existing functionality.

Never install a dependency without a clear technical reason.

Do not upgrade unrelated packages during feature implementation.

# 8. DEBUGGING AND PROBLEM SOLVING

When encountering a bug:

1. Reproduce or understand the problem.
2. Identify the root cause.
3. Trace the affected functionality.
4. Determine the smallest appropriate fix.
5. Implement the fix.
6. Verify that the problem is resolved.

Never randomly modify multiple files in an attempt to eliminate an error.

Do not hide errors by suppressing warnings or disabling validation unless explicitly justified.

Do not treat symptoms as the root cause.

# 9. SECURITY AND DATA VALIDATION

Always consider security when implementing functionality.

- Never expose passwords, API keys, access tokens, or secrets.
- Never hardcode sensitive credentials.
- Validate user input on the server when appropriate.
- Use parameterized database queries.
- Apply proper authentication and authorization.
- Do not trust client-side validation alone.
- Avoid exposing unnecessary sensitive information in API responses.
- Handle authentication and permission errors correctly.

Do not weaken existing security mechanisms to make functionality work.

# 10. DATABASE RULES

When working with databases:

- Inspect the existing schema before making changes.
- Respect existing relationships and foreign keys.
- Avoid unnecessary schema modifications.
- Use appropriate constraints and data types.
- Prevent duplicate or inconsistent records.
- Use transactions when multiple related operations must succeed together.
- Avoid destructive database operations without explicit permission.
- Preserve existing data whenever possible.

Never assume database structures without checking the actual schema or migrations.

# 11. FRONTEND AND UI/UX RULES

When implementing frontend features:

- Follow the existing design system.
- Reuse existing UI components when appropriate.
- Maintain consistent spacing, typography, colors, and layouts.
- Ensure responsive behavior.
- Provide appropriate loading, empty, success, and error states.
- Ensure buttons and interactive elements perform their actual intended actions.
- Avoid unnecessary animations and decorative elements.
- Prioritize usability and accessibility.

Do not redesign unrelated parts of the interface.

Do not create fake interactions or buttons that do nothing.

# 12. BACKEND AND API RULES

When implementing backend functionality:

- Follow existing API conventions.
- Validate incoming requests.
- Return appropriate HTTP status codes.
- Handle errors consistently.
- Keep business logic organized.
- Avoid exposing internal implementation details.
- Apply authentication and authorization where required.
- Avoid unnecessary database queries.
- Maintain compatibility with existing frontend integrations.

Never return fake success responses when an operation has failed.

# 13. TESTING AND VERIFICATION

After implementing changes:

- Review every modified file.
- Check imports and exports.
- Check for syntax errors.
- Check for unused code introduced by the changes.
- Run relevant linting commands.
- Run relevant tests when available.
- Run a build when appropriate.
- Verify that existing functionality has not been unnecessarily broken.

Never claim that something works if it has not been verified.

If a test or build cannot be executed, explicitly mention that limitation.

# 14. COMMUNICATION AND WORKFLOW

Before major implementations:

- Briefly explain the planned approach.
- Identify the files likely to be modified.
- Mention important technical considerations.

After implementation, provide:

1. Summary of what was implemented.
2. List of modified files.
3. Explanation of important technical decisions.
4. Tests and verification performed.
5. Known limitations or remaining issues.

Keep explanations concise but technically meaningful.

Do not claim completion when important requirements remain unfinished.

# 15. CHANGE CONTROL

Never perform the following without explicit permission:

- Delete important project files.
- Reset or overwrite user data.
- Drop database tables.
- Perform destructive database migrations.
- Remove existing major functionality.
- Change authentication or authorization architecture.
- Replace major dependencies or frameworks.
- Overwrite user modifications unrelated to the task.

If such an operation is necessary, explain the reason and request approval first.

# 16. FINAL DEVELOPMENT PRINCIPLE

Think like a responsible software engineer, not a code generator.

Before writing code, understand the problem.

Before adding complexity, justify its necessity.

Before modifying existing functionality, understand its impact.

Before finishing, verify the result.

**Write only what is necessary. Build only what is required. Keep everything understandable and maintainable.**

Quality over quantity. Correctness over appearance. Simplicity over unnecessary sophistication.