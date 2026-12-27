# AI Business Assistant — Project Roadmap and Progress

Last updated: 2026-12-27
Timezone: Asia/Riyadh
Project directory: D:\Work\ai agent\ai-business-assistant

## Purpose of this file

This file is the durable project reference for the roadmap, architecture, decisions, environment findings, progress, and next task. Update the status and decision notes whenever a project step is completed. Mark proposed or unverified details clearly.

## Project goal

Build a practical AI-powered business management application as a learning project. The developer's focus remains Backend Development with Laravel and PHP, adding the ability to integrate AI features and Agents into business applications. This is not a transition into a Machine Learning Engineer role.

The learning should emphasize Python practices needed by the project, LLM integration, AI architecture, Agent workflows, and secure integration with Laravel. Avoid reteaching basic PHP, Laravel, or programming concepts unless they matter to the current task.

## Main application scope

### Laravel business application

Laravel is the owner of authentication, authorization, business rules, database access, and business APIs. Planned features include:

- Authentication
- User roles and permissions
- Dashboard
- Customer management
- Order management
- Support ticket management
- Document management
- Basic reports and statistics

Business features should remain small enough to support realistic Agent use cases.

### AI assistant capabilities

The assistant is planned to:

1. Answer general questions.
2. Search business information.
3. Retrieve real order and customer data.
4. Summarize orders and business reports.
5. Search uploaded PDF documents and answer with sources.
6. Draft support replies.
7. Suggest actions based on available data.
8. Create support tickets only after user approval.
9. Maintain conversation context.

Example requests include delayed orders this week, a customer's order history, return policy lookup, a support reply draft, and a ticket created from a conversation.

The assistant must ground business answers in application data. It must not invent business facts. Important write operations require explicit approval.

## Technology stack

- Frontend: React, Inertia.js, Tailwind CSS
- Main backend: Laravel, PHP, MySQL
- AI backend: Python, FastAPI, Pydantic, LangGraph
- Local model runtime: Ollama
- RAG and vector search: ChromaDB, a suitable local embedding model, and pypdf
- Python tests: Pytest
- Laravel tests: PHPUnit or Pest
- Development: Windows, PowerShell, VS Code, Git and GitHub
- Docker: optional later, not required for initial development

The current official Laravel React starter kit includes TypeScript alongside React, Inertia, and Tailwind. This was disclosed during setup. Confirm the generated frontend structure during the first application run.

## Architecture and data boundaries

Planned data flow:

React + Inertia -> Laravel -> Python FastAPI -> LangGraph Agent

The Agent may use Ollama, controlled tools, RAG, and conversation state.

Rules:

- Laravel remains the source of truth for business data.
- Python must not connect directly to Laravel's database.
- Python retrieves business data through controlled Laravel APIs.
- Laravel enforces the requesting user's permissions before returning protected data.
- Model output never grants authorization.
- Validate model-generated tool arguments before execution.
- Do not provide arbitrary SQL execution to the Agent.
- Sensitive writes require explicit user approval.
- Keep provider integration modular so another provider can be added later without rewriting Agent logic.
- Use environment variables for secrets and service configuration.
- Logs should help diagnose behavior without exposing sensitive user data.

## Learning roadmap

The original estimate is ten weeks at roughly five to seven study hours per week. The timeline is flexible and may take longer. Working deliverables and understanding matter more than the calendar.

### Week 1 — Python AI backend and LLM fundamentals

- Review only the Python concepts needed for this project.
- Understand Python project layout, virtual environments, and dependency management.
- Set up FastAPI.
- Learn LLM basics, tokens, context windows, prompts, temperature, and model parameters.
- Install and test Ollama locally.
- Choose a model based on actual hardware.
- Send a request to Ollama from Python.

Deliverable: a Python API that accepts a message and returns a response from a local LLM.

### Week 2 — LLM integration and structured output

- Integrate the LLM into FastAPI.
- Learn message roles and conversation history.
- Practice prompt design and structured JSON output.
- Validate requests and responses with Pydantic.
- Handle errors and timeouts.
- Understand streaming.
- Organize routers, services, and schemas.

Deliverable: a Python AI API with validated structured requests and responses.

### Week 3 — Tool calling

- Understand chatbots versus Agents.
- Learn function and tool calling, tool schemas, model tool selection, and result handoff.
- Validate arguments and handle failures.

Planned tools:

- search_orders
- get_customer_details
- list_open_tickets
- get_sales_summary
- draft_support_reply

Deliverable: an assistant that can select and execute tools based on the request.

### Week 4 — Agent development with LangGraph

- First implement a small manual Agent loop.
- Learn LangGraph State, Nodes, Edges, and conditional routing.
- Connect the LLM to tools.
- Handle multiple tool calls, stop conditions, tool errors, and retries.
- Prevent endless execution loops.

Deliverable: a LangGraph Agent that can make decisions, call tools, receive results, and finish multi-step tasks.

### Week 5 — RAG and document processing

- Learn RAG and how it differs from fine-tuning.
- Upload PDFs and extract text with pypdf.
- Clean and split text into chunks.
- Learn chunk size, overlap, and embeddings.
- Generate embeddings locally and store them in ChromaDB.
- Implement semantic retrieval.
- Store document metadata such as filename and page number.
- Return answers with source and page references.

Deliverable: a document assistant that answers from PDFs and cites relevant sources.

### Week 6 — Agent memory and state

- Distinguish conversation history from RAG.
- Persist conversations and restore prior context.
- Learn LangGraph state and checkpointing.
- Understand short-term and long-term memory.
- Implement human approval before sensitive actions.
- Pause and resume Agent execution.

Deliverable: an assistant that restores conversations and requests approval before sensitive operations.

### Week 7 — Advanced workflows

- Learn task decomposition, planning, conditional workflows, and parallel execution.
- Distinguish deterministic workflows from dynamic Agents.
- Learn when one Agent is enough and when multiple Agents add value.
- Build a small multi-Agent experiment only if useful.

Deliverable: an Agent that handles a more complex business request through controlled steps.

### Week 8 — MCP and external integrations

- Learn Model Context Protocol, its purpose, and how it differs from ordinary function calling.
- Understand MCP servers, clients, tools, and resources.
- Build a small MCP server and connect one useful external tool.
- Cover authentication and security considerations.

Deliverable: one working MCP integration.

### Week 9 — Testing, evaluation, and security

- Test tools, integrations, and Agent workflows.
- Evaluate RAG retrieval, answer correctness, and tool selection.
- Build a small evaluation dataset.
- Learn logging and tracing.
- Cover prompt injection, data leakage, and access control.
- Add rate limiting and basic resource monitoring.

Deliverable: a tested AI application with documented evaluation cases and basic security controls.

### Week 10 — Production readiness and portfolio

- Complete Laravel/Python integration and improve the frontend.
- Handle long-running AI operations.
- Learn queues and background jobs.
- Prepare Docker configuration if useful.
- Prepare environment configuration and a demo if a suitable free host exists.
- Write a professional README and architecture notes.
- Record a demo and prepare the GitHub repository.

Deliverable: a full-stack AI Business Assistant suitable for a portfolio demonstration.

## Additional concepts to introduce when relevant

LLM versus traditional ML, tokens and context windows, prompt engineering, structured output, function calling, Agent loops, planning, state, memory, RAG, embeddings, vector databases, semantic and hybrid search, tool orchestration, human approval, multi-Agent systems, MCP, evaluation, observability, prompt injection, AI application security, and model limitations.

## How to collaborate

- Explain technical concepts in Arabic and retain English technical terms.
- Work incrementally in one bounded step at a time.
- Explain why a library or decision is needed before introducing it.
- Explain architecture and data flow before complex implementation.
- Avoid unnecessary abstractions and overengineering.
- Do not assume a command or install succeeded. Verify from the user's output.
- Use PowerShell where practical.
- Do not require Docker in early setup.
- Keep Git changes meaningful.
- Do not move to a major phase until the current deliverable works.
- When the user is asked to download something, let them download it directly. Do not start background downloads.
- Do not repeat general system checks at every stage. Recheck only when a specific error or decision requires it.
- Keep the current decision, completed work, and next step updated in this file.

## Current environment findings

Collected on 2026-12-17 unless otherwise noted:

- Windows build: 19045.0
- Python: 3.14.2 at C:\Python314\python.exe
- Physical RAM: 15.7 GB
- Free disk at initial check: C: 10.6 GB, D: 63.6 GB
- CPU: Intel Core i7-6600U CPU @ 2.60GHz
- Display adapters: AMD Radeon R7 M360 and Intel HD Graphics 520
- nvidia-smi was unavailable.
- The AMD adapter was not listed in the current Windows ROCm support list checked during setup. Vulkan acceleration may be possible, but GPU acceleration is unverified. CPU execution remains a possible baseline.
- Ollama was not available on PATH and its usual application folders were absent during the initial inspection.
- No Ollama model files were found in the prior models directory. No useful installer log or installation record was found.
- The user created D:\OllamaModels and set the user-level OLLAMA_MODELS variable to that directory. The folder and variable were verified.
- User later reported Ollama is installed and a model is currently downloading. The chosen model name and successful terminal/API tests are not yet recorded.
- Model choice and Python package compatibility with Python 3.14.2 remain to be verified before the Python AI service setup.

These are time-specific observations. Recheck disk space or model details only if they affect the next step.

## Project status and decisions

### Confirmed by the user

- The Laravel project was created at D:\Work\ai agent\ai-business-assistant.
- The user reported that the project download and dependency installation are now complete.
- The user confirmed the first successful push of the Laravel project to the [AgentFlow GitHub repository](https://github.com/nagham-barhoum/AgentFlow) on branch `main`.
- Ollama is installed and a model download is in progress, according to the user's latest update.
- The user wants to build the Laravel business foundation before integrating the LLM and Agent, while the Ollama model downloads.
- The user prefers one step per message and will run commands and share their results.

### Setup history and evidence

- Initial Composer download hit a GitHub connection reset while fetching PHP-Parser, then an SSH fallback failed host key verification.
- Composer later extracted 103 packages, then reported that it could not write the Laravel Pint ZIP in vendor/composer due to Permission denied and tried a Git source clone.
- The user subsequently reported that the full Laravel project was downloaded. Treat dependency setup as complete per that report. Runtime behavior and database connectivity have not yet been verified.
- The Laravel scaffold contains composer.json, composer.lock, artisan, package.json, components.json, tsconfig.json, and a vendor directory.
- Git setup: the local Laravel repository uses `origin` for AgentFlow. Initial Laravel commit `65aa755` was merged with the existing GitHub README commit before the push.
- The selected setup was intended to use the official React starter kit, built-in Laravel authentication, MySQL, and PHPUnit. Verify actual installer selections only if they become relevant.
- The original Section 10 put local Ollama and Python API verification before application creation. At the user's direction, the working sequence is revised to build the Laravel foundation first. Ollama setup continues in parallel. This is an intentional change to sequencing, not a change to the overall goal.

### Current implementation status

- Laravel starter project created and dependencies downloaded, per user report.
- Admin/Staff access, customers, orders with overdue filters, tickets with internal comments and resolution history, and private versioned PDF documents are implemented. The user confirmed the document UI through archive and restore.
- Stage 6 dashboard implemented and verified in Edge using the local MySQL workspace. Shared scopes, demo seed, reports, cards, charts and action lists are in place.
- Stage 7 remains open. Current session-based JSON responses are not a Python integration contract. Proposed first read-only tool: overdue orders. Define service authentication, caller context, authorization, response fields and tests before Python reads business data.
- No Python AI service or Agent is recorded as implemented.
- No local model terminal conversation or Python API test is recorded as complete.

### Business workspace decision

- Confirmed by the user on 2026-12-18: the first release represents one business. Its employees share business records.
- The first release does not need data isolation across multiple companies.
- The user confirmed that Staff can cancel pending orders. The rest of the permission matrix is still a draft.

## Proposed first Laravel vertical slice

Start with Customers and Orders, centered on the use case “show delayed orders this week.”

Proposed steps:

1. Define minimal Customer and Order fields and their relationship.
2. Add migrations, models, and realistic seed data.
3. Define an overdue-order query based on expected delivery date and order status.
4. Build an authenticated React/Inertia page to list and filter orders.
5. Add a controlled Laravel API endpoint for future Python tool use.
6. Add tests for filtering and authorization.

Proposed fields and status rules are not final until implemented and tested. A delayed flag should generally be derived from expected_delivery_at and status instead of stored separately, to avoid stale values.

The first business application should work without the AI service. Planned core modules are authentication, roles and permissions, dashboard, customers, orders, support tickets, documents, and basic reports. The initial workflow remains the delayed-orders use case. PDF extraction, semantic search, chat history, and Agent features are later additions.

## Laravel backend plan

Planning status: no business-domain code has been added yet.

### Reference project pattern reviewed

The reference project at D:\Work\osama-ghosn\osama-ghoson-api uses these backend conventions:

- Controller -> Service -> Model for business operations.
- Thin API controllers with constructor dependency injection.
- Form Requests for input validation.
- API Resources for JSON serialization.
- A shared API response envelope with success, data, and message fields.
- A simple role column and role middleware for its admin/user roles, without a roles package.
- Feature tests using RefreshDatabase, factories, HTTP assertions, and authorization cases.

The reference is an API backend paired with a separate React frontend. The new project uses same-repository React + Inertia pages, so the layer pattern carries over while the browser routes return Inertia responses.

### Pattern for the new project

- Keep business logic and query rules in app/Services, with models responsible for relationships, casts, and persistence mapping.
- Keep controllers thin. Use conventional web resource actions for Inertia pages and narrowly scoped API controllers for the future Python integration.
- Use Form Requests for create/update/filter validation.
- Use API Resources and the shared JSON envelope for API responses. Pass explicit, limited props to Inertia pages for browser responses.
- Use Laravel's centralized exception handling. Avoid returning raw exception messages to clients.
- Use database transactions when one business operation writes related records.
- Keep service methods independent of the HTTP Request where practical. Pass validated attributes and filter values so services remain testable and reusable from web and API controllers.
- Use feature tests to verify behavior through routes, including authorization. Add unit tests only for isolated rules that benefit from them.
- Proposed initial authorization approach: a simple user role field for admin/staff plus policies or gates for action-level checks. No permission package is planned for the first version. Final role names and permissions are still open.
- Keep the initial Laravel app functional without Ollama or the Python service.

### Laravel stages and completion criteria

#### Stage 0 — Domain and API planning

- Confirm the module boundaries, core fields, statuses, and relationships.
- Define the Admin and Staff permissions at a practical level.
- Sketch the first ERD and the delayed-orders query.
- Identify which later operations need a Python-facing Laravel API.

Completion signal: the data model and permission matrix are written down before migrations are added.

#### Stage 1 — Existing Laravel foundation and authorization

- Review the generated Laravel 12 Auth and Settings flows as a separate task before the business modules. Refactor the existing flows to follow the Controller → Service → Model pattern where they contain business logic, with Form Requests for validation. Keep Inertia and session authentication for the browser.
- Record the current behavior and run the existing authentication tests before the refactor. Use those tests to check login, logout, and password reset after the refactor. Review employee provisioning and public registration as explicit product decisions.
- Add the approved role field and enforce role/action rules through middleware and policies as appropriate.
- Confirm the chosen MySQL configuration and establish a clean test baseline.

Completion signal: existing authentication tests still pass and staff/admin access is demonstrated by tests.

##### Review of the existing Auth and Settings flows

- The browser uses Laravel's web session guard and Inertia. The dashboard and settings require authentication. The users table currently has no role field.
- Login validation, credential checking, and rate limiting were combined in LoginRequest. The login refactor moved credential checking and throttling to AuthService. LoginRequest validates credentials, and AuthenticatedSessionController handles session regeneration and redirects. The service uses the HTTP request for the client IP and Laravel's Lockout event. The limit remains five failed attempts per normalized email and IP, and successful sign-in clears the attempt counter. Remember-me and the logout flow retain their existing behavior.
- Password recovery and password changes now use SendPasswordResetLinkRequest, ResetPasswordRequest, and UpdatePasswordRequest. PasswordService delegates notifications and reset tokens to Laravel's password broker, hashes new passwords, and rotates the remember token and dispatches PasswordReset on recovery. Controllers keep the existing response messages and redirects. Reset tokens must be strings, and changing a signed-in user's password still requires their current password.
- ProfileUpdateRequest validates the profile fields. ProfileService saves the authenticated user's name and email and clears email_verified_at only when the email changes. ProfileController calls the service and redirects to the profile settings page.
- Public registration has been removed. Both GET and POST /register return 404, and the login and welcome pages omit registration links. The user deferred changes to account self-deletion.
- Email verification routes exist, but User does not implement MustVerifyEmail and the dashboard does not use verified middleware. Decide whether verified email is required once employee onboarding and mail delivery are defined.
- The database and User model support Admin and Staff roles. The create-staff Gate protects both opening and submitting the employee creation form. Inertia shares the result of this Gate for the sidebar link. Account role assignment stays server-controlled.

##### Employee onboarding for the prototype

- Implemented direct account creation through **Add employee** in the Admin sidebar. The Admin enters the employee's name, unique email, and initial password. StoreStaffRequest validates the three fields and normalizes email casing. StaffService assigns the Staff role and hashes the initial password. StaffController renders the form and redirects back with a success notice.
- The employee signs in with those credentials and may change the password through the existing Settings flow. An invitation email and a forced first-login password change are outside this prototype.
- Keep the existing role permissions. The employee creation action is authorized by Laravel for Admin only. The standard employee form creates Staff accounts.
- First Admin bootstrap is implemented in `php artisan app:create-admin`. It prompts for name, email, password, and password confirmation. Both password prompts are hidden. The command normalizes the email, validates the input, hashes the password, and creates the first Admin. It refuses to overwrite an existing account or create an additional Admin.
- The separate users migration defaults existing and new users to Staff. The User model casts the role to UserRole and excludes it from mass assignment. To initialize a configured local database, run `php artisan migrate` followed by `php artisan app:create-admin`.
- Before the refactor, the Auth and Settings feature suite ran on in-memory SQLite with a temporary application key. Sixteen tests passed, including login, logout, and password and profile operations. Seven page-rendering tests failed because Vite's build manifest was absent. The initial run had stopped at a missing application key. No permanent key or frontend dependency was installed during the review.
- After the login refactor, 17 tests passed, including a new test that verifies a correct password is blocked on the sixth attempt after five failures. The same seven page-rendering tests remained blocked by the missing frontend build. Pint passed for the changed PHP files.
- After the password refactor, all four focused Feature tests passed using in-memory SQLite and a temporary application key. The reset test verifies that the new password was saved and that reusing the token cannot change it again. The full Auth and Settings suite again reported 17 passed and the same seven page-rendering failures. Pint passed for this change.

#### Stage 2 — Customers

- The customers migration, Customer model, and CustomerFactory support the required name, optional non-unique contact details, and timestamps.
- CustomerService handles paginated search, creation, and updates. Matching includes name, email, and phone. Search preserves the filter when moving between pages.
- ListCustomersRequest and SaveCustomerRequest enforce the filter and customer field rules. A shared save request applies the same validation rules to both forms.
- The Customers navigation entry opens Inertia pages for listing, viewing details, adding, and editing records. Laravel restricts the routes to authenticated Admin and Staff users. Both roles share the same records.
- Feature tests cover search, pagination, validation, shared records, persistence, and unauthenticated access. Customer archival and deletion remain deferred. The customer-to-orders relationship is implemented in Stage 3.

Verification status: Laravel and its Inertia responses are tested. The frontend build succeeded after the local npm dependencies became available.

#### Stage 3 — Orders and delayed-order behavior

- The orders migration and Order model are implemented. The model generates numbers as ORD- plus a ULID, and the database enforces uniqueness. OrderStatus defines pending, processing, shipped, delivered, and cancelled. New records default to pending.
- Order belongs to Customer, and Customer has many orders. A required foreign key prevents orphan orders and deletion of customers with linked orders. The expected delivery datetime is required, and the actual delivery datetime is optional. The model casts both dates to immutable datetimes.
- OrderService implements forward status transitions, cancellation, Riyadh-time input with UTC storage, and paginated overdue filters. A conditional status update rejects stale requests. OrderPolicy allows Staff to cancel only pending orders and Admin to cancel any active order.
- The session-authenticated Laravel web routes expose JSON for listing (`GET /orders`), creating (`POST /orders`), and changing status (`PATCH /orders/{order}/status`). The listing accepts `overdue=all` and `overdue=this_week`. OrderResource returns delivery times in Riyadh. Keep the Laravel application timezone on UTC for reading stored datetimes.
- Dedicated order Form Requests validate the customer ID, local date format (`YYYY-MM-DDTHH:mm`), status value, and filter parameters. Service rules check that the new deadline is in the future and that fulfillment transitions are valid. Python integration remains a separate stage.
- The Orders sidebar entry opens an Inertia list with all orders and both overdue filters, status badges, Riyadh delivery times, and pagination. Staff and Admin can select a customer and create an order through the form. Order details link to the customer and expose only the server-provided next status and cancellation action, with a confirmation dialog for cancellation.
- Inertia form submissions redirect to the order detail and show success or validation feedback. JSON callers retain the existing order workflow responses. Tests cover both response formats.
- Add order list/detail pages with status and expected-delivery information.
- Test status transitions, date boundaries, filters, and authorization.

Completion signal: Laravel returns the correct delayed orders for realistic test data.

#### Stage 4 — Support tickets

- The support_tickets migration and SupportTicket model are implemented, including ticket number generation, status and priority enums, and the required customer relationship.
- SupportTicketService and Form Requests implement ticket creation and status updates through session-authenticated Laravel web routes. Admin and Staff share access. The Support Tickets sidebar link opens a paginated React/Inertia list with details and a creation form.
- Keep reply drafting as a later AI capability. Laravel stores and authorizes ticket data.

##### First ticket schema and planned workflow

| Field | Rule |
|---|---|
| id | Primary key |
| ticket_number | Unique reference generated by Laravel |
| customer_id | Required foreign key to customers.id. Restrict deleting a customer with linked tickets. |
| subject | Required short title, up to 150 characters |
| description | Required text describing the issue. The request limits it to 16,000 characters to fit within the MySQL TEXT size even for four-byte UTF-8 characters. |
| status | open, in_progress, or resolved. Default open. |
| priority | low, normal, or high. Default normal. |
| resolved_at | Nullable UTC datetime. Set when resolved and clear when reopened. |
| created_at, updated_at | Laravel timestamps |

One customer can have many tickets, and each ticket belongs to one customer. An existing customer is required at creation. The service enforces open → in_progress → resolved, with resolved → open when the issue returns. It records the UTC resolution time on the same update as the status and clears it on reopening. Admin and Staff share access to create tickets and change their status. Employee assignment, order links, attachments, and deletion remain outside the initial workflow.

The backend exposes POST /support-tickets for creation and PATCH /support-tickets/{supportTicket}/status for transitions, including reopening with status open. Both preserve JSON responses for JSON clients and redirect Inertia forms to the ticket detail with user-facing feedback. The detail page uses the server-provided next status for its action. The service checks the previous status before writing so a stale request cannot overwrite a different current status.

Completion signal: staff can manage tickets and tests cover permissions and status behavior.

#### Stage 5 — Documents

- Implemented private PDF storage (10 MiB maximum), metadata, version history, authorized preview/download, archive and restore. See the progress log for tests.
- Leave PDF text extraction, chunking, embeddings, and ChromaDB to the Python/RAG stage unless a Laravel responsibility is needed for storage security.

Completion signal: authorized users can upload and list permitted documents, with validation and storage tests.

#### Stage 6 — Dashboard and basic reports

- Add queries for counts and simple order/ticket summaries.
- Reuse service-level query rules and avoid duplicating business calculations in React.
- Add tests for report values using seeded datasets.

Completion signal: dashboard summaries match underlying test records.

##### Dashboard v1 metric definitions

Use one server clock reading per response (as_of in UTC), displayed in Asia/Riyadh. Admin and Staff see the same shared workspace. Count business records, not joined rows or paginated results. Laravel owns the calculations for Inertia and future tools. All totals are current snapshots across all records unless a period is explicitly stated. No global date filter in v1. Compute calendar boundaries in Riyadh, convert to UTC for comparisons. Include the period start and exclude the next period start. Exclude future events from period-to-date counts.

| Primary card | Calculation | Secondary value |
|---|---|---|
| Customers | Count customers, including those without orders. Shared contact details do not merge records. | New this month by created_at from local day 1 at 00:00 through as_of. |
| Orders | All orders, including delivered and cancelled. | Created this week by created_at from Monday 00:00 through as_of, regardless of current status. |
| Overdue orders | Active status (pending, processing, shipped) and expected_delivery_at strictly before as_of. Reuse the order list query rules. | Of those, deadlines since Monday 00:00 this week. Never use created_at for this subset. |
| Unresolved tickets | Open plus in_progress. Reopened tickets count once as open. | High priority among unresolved tickets only. |
| Resolved tickets | Currently resolved tickets, once per ticket regardless of resolution entries. | Mean elapsed hours to latest resolution as defined below. |
| Active documents | Active document records, not file versions. | Archived document count, separate from active. |

- Average hours to latest resolution: for currently resolved tickets with created_at <= resolved_at <= as_of, sum elapsed UTC seconds, divide by the number of eligible tickets and by 3600. Round only the final display to one decimal. Include weekends and time between resolution and reopening. Exclude missing or inconsistent dates from the average only. No eligible tickets gives null (display an em dash). A genuine zero duration is 0.0.
- Breakdowns: all orders by current status (including delivered and cancelled), all tickets by current status, unresolved tickets by priority (low, normal, high), and active documents by category. Show zeros for empty groups. Total tickets = unresolved + resolved. Total documents = active + archived. Show the order status and unresolved priority charts first.
- Action lists: up to five overdue orders by earliest expected_delivery_at, and up to five unresolved high-priority tickets by earliest created_at. Tie-break by ascending ID. Link to details. Totals always include all matches.
- Historical late deliveries, counts of resolution events, revenue and comparisons against earlier periods are outside this snapshot.

##### Acceptance examples for future tests

Freeze as_of at Monday 2026-12-28 12:00 Riyadh (09:00 UTC). Monday and month start boundaries are 2026-12-27 21:00 UTC and 2026-11-30 21:00 UTC respectively.

1. Two customers created one second before and exactly at month start give 2 total and 1 new.
2. Three active orders due Sunday 23:59, Monday 00:00 and Monday 12:00 local, plus one delivered and one cancelled with past deadlines, give 5 total, 2 overdue and 1 overdue this week. Compare against both order list filters.
3. Two resolved tickets with elapsed times of 2 and 6 hours (the latter resolved twice), a high-priority reopened ticket and a normal in-progress ticket give 4 total, 2 unresolved, 1 high unresolved, 2 resolved and 4.0 hours average.
4. One active document with two versions plus one archived document gives 1 active and 1 archived. Restoring it gives 2 active and 0 archived.
5. Empty workspace gives zero counts, null mean and empty lists. Six matching rows give a count of 6 and five list entries.

#### Stage 7 — Python-facing business API contract

- Define only the read and approved-write endpoints needed by planned Agent tools.
- Preserve Laravel authorization for each caller and operation.
- Use API Resources and the shared JSON response shape.
- Define service-to-service authentication and user-context propagation before implementation.

Completion signal: API requests are validated, permission-checked, tested, and documented before Python consumes them.

### Open Laravel decisions

- Final Admin and Staff capabilities.
- Customer fields and uniqueness rules.
- Order statuses and currency. The business timezone and weekly boundary are confirmed in the date rules below.
- Whether records need soft deletion or archival.
- Support-ticket assignment and priority rules.
- Authentication method for the future Python-to-Laravel request path.

These are planning decisions, not implemented requirements. Resolve each only when its stage is near.

### Stage 0 draft — permissions, customers, and orders

The single-business workspace is confirmed. The following authorization and data rules are proposals for review before implementation.

| Action | Admin | Staff |
|---|---|---|
| View, create, and edit shared customers and orders | Yes | Yes |
| Advance an order through ordinary fulfillment statuses | Yes | Yes |
| Cancel a pending order | Yes | Yes |
| Cancel a processing or shipped order | Yes | No |
| Manage employee accounts and roles | Yes | No |

- Proposed employee onboarding: use the existing session authentication, with employee accounts provisioned by an admin and public self-registration disabled. Laravel policies enforce the actions listed above.
- Proposed fulfillment: `pending` → `processing` → `shipped` → `delivered`. The user confirmed that Staff can move a `pending` order to `cancelled`. The draft gives Admin permission to cancel any active order. Set `delivered_at` on delivery. Treat `delivered` and `cancelled` as terminal.

#### Proposed schema for the first business migrations

| Table | Field | Type and rule |
|---|---|---|
| customers | id | Big integer primary key |
| customers | name | Required string, up to 150 characters |
| customers | email | Nullable string, up to 254 characters, validated when supplied |
| customers | phone | Nullable string, up to 32 characters so international prefixes and leading zeroes can be stored |
| customers | created_at, updated_at | Laravel timestamps |
| orders | id | Big integer primary key |
| orders | order_number | Required, unique string, generated by Laravel |
| orders | customer_id | Required foreign key to customers.id. Restrict deleting a customer with linked orders. |
| orders | status | String cast to a PHP backed enum, default pending |
| orders | expected_delivery_at | Required datetime for the delivery promise |
| orders | delivered_at | Nullable datetime, set by Laravel when the order reaches delivered |
| orders | created_at, updated_at | Laravel timestamps |

One customer can have many orders. Contact details are optional and can be shared by customers. The initial workflow tracks fulfillment. Order items, amounts, and currency will be designed with sales reporting. Customer archival and deletion actions remain open.

#### Proposed date rules

1. Confirmed by the user: use Asia/Riyadh as the business timezone and Monday as the start of the week. Interpret delivery times entered by employees in Asia/Riyadh, store timestamps in UTC, and convert them to Asia/Riyadh for display.
2. A new order created through the normal workflow needs a delivery deadline later than the current time. An active order becomes overdue once its deadline is strictly earlier than the current time. Exactly at the deadline, it is still on time.
3. Only pending, processing, and shipped orders appear in current overdue results. Derive overdue status at query time. Set delivered_at from the server clock in the same update that marks the order delivered.
4. “Overdue this week” means currently overdue orders with an expected delivery time from Monday 00:00 inclusive to the following Monday 00:00 exclusive in the business timezone. Convert the two boundaries to UTC for the database query. Earlier overdue orders remain visible under “all overdue.” A delivered order that arrived after its deadline is a separate historical measure.
5. Test permission checks and date boundaries using a fixed clock, including exactly at the deadline, the start and end of the week, and orders that were delivered, cancelled, or due the previous week.

### Current Laravel scaffold inspected on 2026-12-18

- Laravel 12 with the generated authentication and settings routes/controllers.
- Inertia 2, React 19, TypeScript 5, and Tailwind 4 dependencies.
- Existing user model, default users/cache/jobs migrations, factories, seeders, and PHPUnit feature tests.
- No business-domain models, services, resources, enums, or API routes are present yet.
- Refactor the generated authentication flows in place during Stage 1. The user explicitly requested aligning existing sections such as Auth with the project's usual coding style.

## Revised work order

1. Laravel business foundation, starting with Customers and Orders.
2. Laravel pages, API boundaries, authorization, and tests for the first business slice.
3. Python FastAPI service skeleton and health check, then controlled calls to Laravel.
4. Verify Ollama terminal inference and select an appropriately small local model.
5. Connect Ollama to FastAPI and test a Python request.
6. Build tools and the Agent loop, then adopt LangGraph.
7. Add PDF RAG, persistence, approval flows, evaluation, security, and portfolio readiness.

## Progress log

### 2026-12-18

- Created this durable project roadmap and progress file.
- Confirmed a single shared business workspace for the first release. Employees share business records. Exact roles and permissions remain open.
- Reviewed the reference backend pattern and the new Laravel scaffold. Added the staged Laravel backend plan to this file.
- Linked the local Laravel repository to AgentFlow, merged the existing README history, and recorded the first successful push to `main` as confirmed by the user.
- Drafted the Stage 0 permission matrix, Customer and Order fields, fulfillment statuses, and overdue rules.
- Confirmed that Staff can cancel orders while they are pending.
- Wrote the proposed Customers and Orders schema and date rules. Added the Auth and Settings review to Stage 1 at the user's request.
- Confirmed UTC storage, Asia/Riyadh display and business date calculations, and Monday as the start of the business week.
- Reviewed the existing Auth and Settings flows, documented the refactor plan, and recorded the pre-change test results.
- Refactored login and its rate limiting into AuthService and verified the lockout behavior. No business-domain migrations have been added.
- Refactored password recovery and password changes into Form Requests and PasswordService. Verified link requests, successful resets, single-use tokens, and authenticated password changes.

### 2026-12-20

- Moved profile persistence and the email verification reset rule into ProfileService. The user deferred changes to account deletion.
- Both focused profile update tests passed with 10 assertions. The full Auth and Settings suite passed 17 tests, including the existing deletion tests, and had the same seven page-rendering failures due to the missing Vite manifest. Pint passed for the changed PHP files.
- Confirmed direct employee account creation for the prototype. Admin sets the email and initial password, and Staff may change the password through Settings.
- Added the users role migration, role casting, and the first Admin Artisan command. Four focused tests passed on in-memory SQLite. They cover Staff defaults, administrator creation and hashing, refusal of a second Admin or a duplicate email, and password mismatch.
- Pint passed for the changed PHP files. The full PHPUnit suite reported eight page-rendering failures from the missing Vite manifest, including the Dashboard test. The migration and command were exercised on the test database. No administrator account was created in the development database.

### 2026-12-21

- Implemented Admin-only Staff creation and removed public registration from Laravel routes and the browser UI.
- Seven focused Feature tests passed using in-memory SQLite. They cover Guest and Staff access restrictions, Admin form rendering through Inertia, Staff account creation and sign-in, email and password validation, and closed registration routes. The submitted role cannot grant Admin.
- Pint passed for the PHP changes. The full PHPUnit run passed 29 of 36 tests. All seven failures were page-rendering tests caused by the absent Vite manifest. The frontend build could not run because Vite dependencies are absent from this checkout.
- Added the customers migration and Customer model. The customers table is separate from users and has no authentication fields. The model accepts name, email, and phone. Orders and the customer-to-orders relationship will be added together.
- Three customer persistence tests passed on in-memory SQLite. They cover name-only records, timestamps, shared contact details, preservation of phone formatting, and the database constraint against a missing name. Pint passed.
- The full PHPUnit suite passed 32 of 39 tests. The same seven page-rendering tests failed because the Vite manifest is absent. The customers migration ran against the test database.
- Completed the Customers listing, search and pagination, detail, creation, and update flows. Added CustomerFactory for test data and kept both write actions on the same save validation rules.
- All eight customer tests passed on in-memory SQLite, and Pint passed. The full PHPUnit run passed 37 of 44 tests, with the same seven unrelated page-rendering failures due to the absent Vite manifest. The offline npm install could not finish because its cache lacks required packages. No dependencies were downloaded.
- Added the orders table, Order model, five OrderStatus values, generated unique order numbers, and the customer-to-orders relationship.
- All 13 order and customer tests passed on in-memory SQLite, including five order tests covering number generation and uniqueness, the default status, date casts, and foreign key protection. Pint passed.
- The full PHPUnit suite passed 42 of 49 tests. The same seven page-rendering tests failed because the Vite manifest is absent. The new migration ran against the test database.
- Implemented OrderService, Form Requests, OrderPolicy, and session-authenticated JSON routes for order creation, listing, and status changes.
- All 20 order and customer tests passed on in-memory SQLite (214 assertions). Workflow tests cover Riyadh-to-UTC conversion, invalid transitions, role-based cancellation, stale updates, the strict overdue boundary, and the Monday start of the Riyadh week. Pint passed.
- The full PHPUnit suite passed 49 of 56 tests. The same seven page-rendering tests failed because the Vite manifest is absent.
- Added the React/Inertia order list, create form, and details with state changes and cancellation, and connected the overdue filters to OrderService. Kept the existing JSON endpoints compatible.
- All 16 order tests passed on in-memory SQLite, including four Inertia page and form integration tests. The full PHPUnit suite passed 53 of 60 tests. The same seven page-rendering tests failed because the Vite manifest is absent. Pint and frontend TypeScript syntax transpilation passed. The browser build could not run because Vite dependencies are absent.
- After the user prioritized running the basic pages, the frontend build succeeded and generated the Vite manifest. A local preview runs on port 8010 using the ignored SQLite file at database/database.sqlite, with all current migrations applied. The server process overrides the local database settings because the current .env database value does not resolve to a SQLite file.
- Preview smoke checks returned HTTP 200 for the landing and login pages. Dashboard, Customers, and Orders redirected guests to login as expected.
- After building, the full PHPUnit suite passed all 60 tests (469 assertions). The Inertia navigation test now sends the asset version from the initial page response, matching the browser protocol. Pint passed.
- The user switched to local MySQL in XAMPP, ran the migrations, and confirmed creating an account and reaching the Dashboard. This supersedes the earlier SQLite preview instructions for the user's normal local workflow.
- The user confirmed creating a customer and an order in the browser on MySQL.
- Simplified the order creation deadline field. The form now opens a date calendar and offers separate hour and minute selectors. The frontend still sends the existing Riyadh local datetime format to Laravel. The frontend build and all 16 order tests passed. The separate project-wide TypeScript check still reports errors in the unchanged login, reset password, and welcome pages.
- The user verified the calendar picker and order status changes in the MySQL-backed browser session and reported having two orders.
- Read-only local diagnostics found the December 12 pending order had a 2027 deadline in the SQLite database configured for the diagnostic process. Another pending order appeared in both overdue queries immediately after its deadline. This confirms the backend overdue behavior on that local SQLite database. The MySQL connection attempted by the diagnostic process could not find its configured database.
- The user confirmed the overdue filter in the browser. Order responses now include a computed overdue indicator. The Orders list outlines overdue rows in red, and the details panel uses the same border and an Overdue badge. Completed and cancelled orders retain their regular styling. The frontend build, Pint, and all 16 order tests passed.
- The user confirmed the red overdue border in the browser.
- Agreed on the Support Tickets fields and added the migration, model, status and priority enums, and the bidirectional customer relationship. Each ticket receives a unique TKT- reference. The database prevents orphan tickets and deletion of a customer with tickets.
- The full PHPUnit suite passed all 65 tests (490 assertions) on in-memory SQLite, including five ticket persistence tests. Pint passed. The new migration has not been applied to the user's MySQL database.
- Implemented ticket creation, status changes, and reopening through protected Laravel routes, dedicated Form Requests, and SupportTicketService. All 12 ticket tests passed. The full PHPUnit suite passed all 72 tests (533 assertions) on in-memory SQLite. Pint passed.
- Added Support Tickets navigation, a paginated list, a customer-linked creation form, and a detail page with Start working, Resolve ticket, and Reopen ticket actions.
- The Vite build, Pint, and scoped frontend lint and formatting checks passed. The full PHPUnit suite passed all 76 tests (632 assertions) on in-memory SQLite, including four new Inertia integration tests. The project-wide TypeScript check still reports the three existing errors in login, password reset, and welcome.
- The user subsequently confirmed trying Support Tickets through the UI.

### 2026-12-26

- Added an internal timeline for Admin and Staff in ticket details. Comments and resolutions share support_ticket_entries with server-assigned authors and timestamps. No customer accounts or messaging.
- Resolving requires a nonblank resolution (5000 characters maximum). The status update and new resolution are atomic. Reopening clears the current resolved_at and preserves all entries. No historical text was inferred for legacy tickets.
- Applied the entries migration to local MySQL. Vite build passed. PHPUnit passed 78 tests (659 assertions) using in-memory SQLite, including 18 ticket tests.
- User confirmed the ticket changes work in the browser.
- Documents step 1 complete. Added documents and document_versions, DocumentStatus and DocumentCategory, creator/uploader relations and inverse User relations. Defaults are active and general. The highest version_number per document is current. File paths are unique and version numbers are unique within each document.
- Archiving preserves history. Use active() to exclude archived documents from future retrieval. Employee deletion clears attribution without deleting records. Documents with versions cannot be hard deleted.
- Both migrations applied on local MySQL. Pint passed. Full PHPUnit on in-memory SQLite passed 84 tests (676 assertions), including six document persistence tests.
- Documents step 2 complete. Authenticated POST /documents (documents.store) uses DocumentPolicy and StoreDocumentRequest. Admin supplies title, file, optional description and category. Requires PDF extension, detected application/pdf and at most 10240 KiB.
- DocumentService writes a UUID file under storage/app/private/documents on the local disk. Document and version 1 share a DB transaction. Failure triggers file cleanup. No upload to the development database during testing.
- Pint passed. All 90 tests (726 assertions) passed on in-memory SQLite with isolated upload storage. Six upload tests include a real PDF fixture, disguised text, permissions, duplicate names, and simulated disk and database failures.
- Documents step 3 complete. Admin and Staff can GET /documents (documents.index, JSON). All statuses by default. Optional search matches literal title substrings, category and status use enum values. Newest first, 15 per page, validated filters persist in pagination links. Eager-loaded current_version metadata excludes private paths.
- Six new listing tests. Full PHPUnit passed 96 tests (756 assertions) on in-memory SQLite.
- Documents step 4 complete. GET /documents/{document}/preview and /download require authentication and DocumentPolicy::view. Admin and Staff may read active and archived documents. Both routes stream the highest-numbered version from private local storage using the original filename, inline or attachment, with private/no-store caching and nosniff. Missing document, version or current file returns 404 without fallback.
- Five new feature tests cover both roles, guest redirects, real PDF content, Arabic filenames, archived documents and missing files. PHPUnit passed 101 tests (809 assertions) using SQLite in memory and isolated storage. Browser UI remains pending.
- Documents step 5 complete. Admin-only POST /documents/{document}/versions accepts file (same PDF rules, 10 MiB) and optional change_notes (5000 characters). Restore archived documents first. Shared private upload and cleanup logic. Lock parent before reading status and max version, then insert max + 1 in the transaction. Existing preview/download links serve the latest version.
- Six new tests. PHPUnit passed 107 tests (849 assertions) on in-memory SQLite. Two concurrent PHP workers using isolated MySQL table copies and test storage produced versions 2 and 3 from version 1. Temporary tables and files removed.
- Documents step 6 complete. Admin-only PATCH /documents/{document}/status accepts active or archived. Uses the same document row lock as version uploads. Repeating the current status leaves updated_at unchanged. Archived records remain readable, are excluded by active(), and reject uploads until restored. Files and version history are retained.
- Five status tests added. Full PHPUnit passed 112 tests (895 assertions) on in-memory SQLite. A temporary MySQL table confirmed active counts of 0 after archive and 1 after restore.
- Documents UI step 1 complete. Sidebar and Inertia documents/index share GET /documents with the existing JSON resource. Title, category and status filters, reset, result count, pagination, status, current version, PDF name and size, preview and download links. No upload or detail UI yet.
- Three Inertia tests added. PHPUnit passed 115 tests (940 assertions) on in-memory SQLite. Vite build and scoped frontend lint passed. Project-wide TypeScript still reports the three known issues in login, reset-password and welcome. Browser interaction not verified.
- Documents UI step 2 complete. Admin-only GET /documents/create and Upload document action on index. Form uses server categories and size limit, General by default, optional description, client PDF checks, progress and field errors. Successful Inertia upload redirects to unfiltered index with confirmation.
- Three Inertia tests added. PHPUnit passed 118 tests (993 assertions) with SQLite in memory and isolated file storage. Vite build, scoped ESLint and Pint passed. Same three unrelated TypeScript issues. User confirmed the upload flow works in the browser.
- Documents UI step 3 complete. Clicking a title opens GET /documents/{document} for Admin and Staff. Shows description, creator, category, status and descending version history with current badge, uploader, Riyadh timestamps, size and notes. Scoped preview/download URLs serve individual versions without changing the latest version. Private paths are omitted.
- Five new feature tests. PHPUnit passed 123 tests (1055 assertions) using in-memory SQLite and isolated files. Vite build, scoped ESLint and Pint passed. Same three TypeScript issues outside Documents. User confirmed the details and version history work in the browser.
- Documents UI step 4 complete. Active document details offer admins an inline Upload new version form with optional change notes. Shared PDF picker and progress display with initial upload. Success returns to updated history and shows confirmation.
- Three Inertia tests added. PHPUnit passed 126 tests (1116 assertions) on in-memory SQLite with isolated files. Vite build, scoped ESLint and Pint passed. Same three TypeScript issues outside Documents. User confirmed the new version UI works in the browser.

### 2026-12-27

- Documents UI step 5 complete. Admins can confirm archive or restore on the details page. Archived documents remain readable and show a notice. Upload controls return on restore. Staff retain read-only access. The status action is hidden while editing an upload.
- Two Inertia tests added. PHPUnit passed 128 tests (1196 assertions) on in-memory SQLite. Vite build, scoped ESLint and Pint passed. Existing TypeScript errors remain in login, reset-password and welcome. User confirmed archive and restore work in the browser. Roadmap reviewed. Stage 6 dashboard metrics and calculation examples drafted. No report queries or UI implemented yet.
- Stage 6 demo data complete. DemoDataSeeder is opt-in (php artisan db:seed --class=DemoDataSeeder on an isolated local database only). Not called by DatabaseSeeder. The transaction skips when the demo staff email or demo customer domain already exists. It creates a Staff author with a random password, no admin, and no document files. Do not mix demo data into real reporting.
- Generated ignored database/dashboard-demo.sqlite for local report queries. The normal MySQL workspace and .env remain unchanged. At creation: 50 customers, 200 orders (40 overdue), 80 tickets (45 resolved, 35 unresolved including 12 high), 150 comments and 50 resolutions (3 resolved twice, 2 reopened). Mean latest resolution duration is 8 hours. Dates are relative to the seed clock, so live counts change over time.
- Fixed clock test Monday 2026-12-28 12:00 Riyadh: 12 overdue this week, 12 new orders this week. Repeat-run test preserves existing and edited data. Pint and full PHPUnit passed (130 tests, 1223 assertions).
- User requested seeding the existing local MySQL business-assistant workspace. Added 50 customers, 200 orders, 80 tickets, 200 entries and one Demo Support staff author. MySQL now includes demo data in reports. No changes to existing documents or .env.
- Added BusinessTime, shared order and ticket scopes, DashboardService and controller, six React cards, order and priority charts and two linked top-five queues. Verified in Edge at /dashboard: 52 customers, 203 orders, 42 overdue (22 this week, matching OrderService), 35 unresolved, 47 resolved, 1 active and 1 archived document. Counts change with time. Full PHPUnit passed 132 tests (1276 assertions), Vite build passed. Existing TypeScript errors in login, reset-password, welcome remain. Next: review additional report breakdowns and Stage 7 integration contract.
