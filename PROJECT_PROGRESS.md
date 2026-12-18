# AI Business Assistant — Project Roadmap and Progress

Last updated: 2026-12-18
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
- Ollama is installed and a model download is in progress, according to the user's latest update.
- The user wants to build the Laravel business foundation before integrating the LLM and Agent, while the Ollama model downloads.
- The user prefers one step per message and will run commands and share their results.

### Setup history and evidence

- Initial Composer download hit a GitHub connection reset while fetching PHP-Parser, then an SSH fallback failed host key verification.
- Composer later extracted 103 packages, then reported that it could not write the Laravel Pint ZIP in vendor/composer due to Permission denied and tried a Git source clone.
- The user subsequently reported that the full Laravel project was downloaded. Treat dependency setup as complete per that report. Runtime behavior and database connectivity have not yet been verified.
- The Laravel scaffold contains composer.json, composer.lock, artisan, package.json, components.json, tsconfig.json, and a vendor directory.
- The selected setup was intended to use the official React starter kit, built-in Laravel authentication, MySQL, and PHPUnit. Verify actual installer selections only if they become relevant.
- The original Section 10 put local Ollama and Python API verification before application creation. At the user's direction, the working sequence is revised to build the Laravel foundation first. Ollama setup continues in parallel. This is an intentional change to sequencing, not a change to the overall goal.

### Current implementation status

- Laravel starter project created and dependencies downloaded, per user report.
- No customer, order, ticket, document, or report business modules are recorded as implemented yet.
- No Python AI service or Agent is recorded as implemented.
- No local model terminal conversation or Python API test is recorded as complete.

### Business workspace decision

- Confirmed by the user on 2026-12-18: the first release represents one business. Its employees share business records.
- The first release does not need data isolation across multiple companies.
- Exact role names and the permission matrix remain to be defined before implementation.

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

- Keep the generated Laravel 12 auth and settings scaffold.
- Add the approved role field and enforce role/action rules through middleware and policies as appropriate.
- Confirm the chosen MySQL configuration and establish a clean test baseline.

Completion signal: existing authentication tests still pass and staff/admin access is demonstrated by tests.

#### Stage 2 — Customers

- Add the customer migration, model, factory, and focused seeder data.
- Add a CustomerService for listing, filtering, finding, creating, updating, and archiving if archival is approved.
- Add Form Requests and thin Inertia controller actions.
- Add list, detail, and form pages.
- Add feature tests for validation, search, persistence, and permissions.

Completion signal: an authenticated user can manage customer records through the UI and tested Laravel behavior.

#### Stage 3 — Orders and delayed-order behavior

- Add order schema, status values, customer relationship, and factories.
- Implement filtering and the delayed-order query in the service layer.
- Add order list/detail pages with status and expected-delivery information.
- Test status transitions, date boundaries, filters, and authorization.

Completion signal: Laravel returns the correct delayed orders for realistic test data.

#### Stage 4 — Support tickets

- Add tickets linked to customers, with status, priority, description, and assignment if needed.
- Add create/update/list flows and feature tests.
- Keep reply drafting as a later AI capability. Laravel stores and authorizes ticket data.

Completion signal: staff can manage tickets and tests cover permissions and status behavior.

#### Stage 5 — Documents

- Define supported file types, size limits, storage visibility, and metadata.
- Add upload metadata and authorized file operations.
- Leave PDF text extraction, chunking, embeddings, and ChromaDB to the Python/RAG stage unless a Laravel responsibility is needed for storage security.

Completion signal: authorized users can upload and list permitted documents, with validation and storage tests.

#### Stage 6 — Dashboard and basic reports

- Add queries for counts and simple order/ticket summaries.
- Reuse service-level query rules and avoid duplicating business calculations in React.
- Add tests for report values using seeded datasets.

Completion signal: dashboard summaries match underlying test records.

#### Stage 7 — Python-facing business API contract

- Define only the read and approved-write endpoints needed by planned Agent tools.
- Preserve Laravel authorization for each caller and operation.
- Use API Resources and the shared JSON response shape.
- Define service-to-service authentication and user-context propagation before implementation.

Completion signal: API requests are validated, permission-checked, tested, and documented before Python consumes them.

### Open Laravel decisions

- Final Admin and Staff capabilities.
- Customer fields and uniqueness rules.
- Order statuses, currency, and the precise overdue date boundary.
- Whether records need soft deletion or archival.
- Support-ticket assignment and priority rules.
- Allowed document types, size limits, and storage visibility.
- Authentication method for the future Python-to-Laravel request path.

These are planning decisions, not implemented requirements. Resolve each only when its stage is near.

### Current Laravel scaffold inspected on 2026-12-18

- Laravel 12 with the generated authentication and settings routes/controllers.
- Inertia 2, React 19, TypeScript 5, and Tailwind 4 dependencies.
- Existing user model, default users/cache/jobs migrations, factories, seeders, and PHPUnit feature tests.
- No business-domain models, services, resources, enums, or API routes are present yet.
- Do not duplicate the generated authentication scaffold.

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
- Current next task: settle the Stage 0 domain and permission decisions before creating business migrations. No business code has been started.
