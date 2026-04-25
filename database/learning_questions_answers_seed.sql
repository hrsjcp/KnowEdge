-- ============================================================
-- KnowEdge - Learning Questions & Answers Seed (50 per course)
-- ============================================================
-- Usage:
--   Import this file after your schema/tables are created.
--   It inserts 50 interview-style Q&A rows for EACH learning_path row.
--
-- Notes:
--   1) This script is idempotent (safe to re-run) for these templates.
--   2) It does not delete your existing custom Q&A rows.
-- ============================================================

START TRANSACTION;

SET @difficulty_col_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'learning_questions_answers'
      AND COLUMN_NAME = 'difficulty'
);
SET @difficulty_alter_sql := IF(
    @difficulty_col_exists = 0,
    "ALTER TABLE learning_questions_answers ADD COLUMN difficulty ENUM('Beginner', 'Intermidiate', 'Advanced') DEFAULT 'Beginner' AFTER answer",
    "SELECT 'difficulty column already exists' AS info"
);
PREPARE stmt_add_difficulty FROM @difficulty_alter_sql;
EXECUTE stmt_add_difficulty;
DEALLOCATE PREPARE stmt_add_difficulty;

DROP TEMPORARY TABLE IF EXISTS tmp_learning_qa_templates;
CREATE TEMPORARY TABLE tmp_learning_qa_templates (
    order_num INT NOT NULL PRIMARY KEY,
    question_template VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    answer_template TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    difficulty ENUM('Beginner', 'Intermidiate', 'Advanced') DEFAULT 'Beginner'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tmp_learning_qa_templates (order_num, question_template, answer_template) VALUES
(1,  'What is {course}, and why is it important in modern software development?', 'The core value of {course} is that it solves practical development problems efficiently. It is important because teams rely on it to build, scale, maintain, and deliver reliable products faster.'),
(2,  'Where is {course} commonly used in real-world projects?', '{course} is commonly used in production systems where performance, maintainability, and developer productivity matter. Typical usage includes application features, integration workflows, and automation tasks.'),
(3,  'What are the basic building blocks a beginner should learn first in {course}?', 'A beginner should start with syntax fundamentals, core concepts, common data structures/patterns, and execution flow. Learning these first builds confidence before moving to advanced topics in {course}.'),
(4,  'What are the most common mistakes beginners make in {course}?', 'Common mistakes include skipping fundamentals, copying code without understanding, and ignoring debugging practices. In {course}, careful testing and incremental learning help prevent these issues.'),
(5,  'How do you set up a clean learning roadmap for mastering {course}?', 'A strong roadmap for {course} starts with basics, then practical exercises, then project-based learning, and finally performance, architecture, and best practices. Consistency matters more than speed.'),
(6,  'How do you explain the difference between theory and practical usage in {course}?', 'Theory explains how concepts in {course} work internally, while practical usage focuses on applying those concepts to solve real business problems under deadlines, constraints, and team collaboration.'),
(7,  'What should be included in a beginner project to practice {course} effectively?', 'A beginner project should include input handling, data processing, validation, error handling, and deployment basics. This gives complete exposure to how {course} is used beyond tutorials.'),
(8,  'How do debugging skills improve performance when working with {course}?', 'Debugging helps quickly identify root causes instead of guessing. In {course}, structured debugging improves code quality, reduces production defects, and makes feature delivery more predictable.'),
(9,  'What are the key best practices developers should follow in {course}?', 'Developers should write readable code, keep functions/modules focused, validate inputs, handle edge cases, and document important decisions. Consistent style and tests are essential in {course}.'),
(10, 'How does {course} fit into a full-stack application lifecycle?', '{course} typically supports one or more phases of development: building features, integrating systems, testing, deployment, or maintenance. It becomes most valuable when combined with good architecture and DevOps discipline.'),
(11, 'What is the role of data handling and validation in {course}?', 'Data handling and validation protect applications from inconsistent or unsafe input. In {course}, proper validation improves reliability, security, and user trust in production environments.'),
(12, 'How do you design scalable code using {course}?', 'Scalable code in {course} comes from modular design, clear interfaces, low coupling, efficient data flow, and early performance consideration. Monitoring and iterative refactoring are also important.'),
(13, 'How can you improve code readability when working with {course}?', 'Use meaningful names, small focused functions, predictable structure, and concise comments for non-obvious logic. Readable {course} code reduces onboarding time and long-term maintenance cost.'),
(14, 'What is the importance of version control while building with {course}?', 'Version control enables safer collaboration, code reviews, rollback, and release discipline. For {course} projects, it helps teams experiment confidently without risking production stability.'),
(15, 'How do testing strategies apply to {course} projects?', 'Testing in {course} should include unit tests for logic, integration tests for dependencies, and end-to-end checks for user flows. A layered strategy reduces regressions and increases release confidence.'),
(16, 'How do you identify performance bottlenecks in {course}?', 'Start with metrics and profiling, then analyze hot paths, heavy I/O, repeated computation, or inefficient queries/operations. In {course}, data-driven tuning is more reliable than assumptions.'),
(17, 'What are good security habits when implementing solutions with {course}?', 'Key habits include validating/sanitizing input, managing secrets safely, applying least privilege, and handling authentication/authorization correctly. Security should be designed into {course} solutions early.'),
(18, 'How do APIs and integrations typically interact with {course}?', '{course} often exchanges data with external systems through APIs, queues, or file-based interfaces. Robust integration requires schema validation, retries, timeouts, and observability.'),
(19, 'How do you make error handling robust in {course} applications?', 'Robust error handling in {course} means anticipating failure modes, returning useful error messages, logging context, and implementing fallback or retry strategies where appropriate.'),
(20, 'How do naming conventions and project structure impact {course} maintainability?', 'Consistent naming and predictable structure reduce cognitive load. In {course} codebases, this improves developer speed, review quality, and long-term maintainability.'),
(21, 'What is the difference between beginner-level and production-level usage of {course}?', 'Beginner usage focuses on making code work; production-level usage focuses on reliability, scalability, observability, testing, and team standards. This is a key maturity shift in {course}.'),
(22, 'How can documentation improve team productivity in {course} projects?', 'Good documentation in {course} captures setup, architecture, conventions, and operational playbooks. It reduces repeated questions and speeds up onboarding and incident resolution.'),
(23, 'What metrics should teams monitor in systems built with {course}?', 'Monitor latency, throughput, error rates, resource usage, and user-impact indicators. In {course} systems, these metrics reveal stability and guide optimization priorities.'),
(24, 'How does refactoring help long-term success with {course}?', 'Refactoring removes technical debt, simplifies logic, and improves extensibility. Regular refactoring in {course} projects keeps development speed healthy as complexity grows.'),
(25, 'What are the trade-offs between fast delivery and code quality in {course}?', 'Fast delivery can increase short-term speed but often introduces risk if quality is ignored. In {course}, the best teams balance speed with tests, reviews, and incremental improvements.'),
(26, 'How should a developer approach learning advanced topics in {course}?', 'After mastering fundamentals, learn advanced topics through focused experiments and real project needs. In {course}, depth grows faster when theory is applied immediately in practical tasks.'),
(27, 'What interview topics are most frequently asked about {course}?', 'Interviewers usually ask fundamentals, architecture reasoning, debugging approach, performance considerations, and practical problem-solving. Strong {course} answers combine concept + real example.'),
(28, 'How do you explain a complex {course} concept to a non-technical stakeholder?', 'Translate the concept into business outcomes: speed, reliability, cost, and risk reduction. For {course}, avoid jargon and use simple analogies tied to product impact.'),
(29, 'How can code reviews improve engineering outcomes in {course} teams?', 'Code reviews catch defects early, spread domain knowledge, and improve design consistency. In {course} teams, reviews also reinforce standards and reduce production incidents.'),
(30, 'What role does automation play in projects that use {course}?', 'Automation reduces manual errors and speeds up repeatable tasks like testing, builds, deployments, and quality checks. In {course} workflows, automation is a force multiplier for teams.'),
(31, 'How do you choose tools and libraries around {course} without overengineering?', 'Choose tools based on proven need, ecosystem maturity, documentation quality, and team familiarity. In {course}, avoid adding dependencies unless they clearly reduce complexity or risk.'),
(32, 'How can you make onboarding easier for new developers in a {course} codebase?', 'Provide setup scripts, coding standards, sample tasks, and architecture guides. A friendly onboarding path helps new developers become productive faster in {course} projects.'),
(33, 'What are common anti-patterns seen in {course} implementations?', 'Common anti-patterns include monolithic logic, weak error handling, duplicated code, and poor separation of concerns. Identifying these early keeps {course} projects sustainable.'),
(34, 'How do you prioritize features versus technical debt in {course} projects?', 'Use business impact and risk to prioritize. In {course}, reserve regular capacity for debt reduction so future feature work remains fast and stable.'),
(35, 'How do environment configuration and deployment practices affect {course} reliability?', 'Consistent environment configuration and repeatable deployment pipelines reduce drift and failures. For {course} systems, predictable release processes are critical for uptime.'),
(36, 'How should logs and observability be designed for applications using {course}?', 'Use structured logs, correlation IDs, meaningful levels, and actionable alerts. In {course} applications, observability should help detect, diagnose, and resolve issues quickly.'),
(37, 'What are practical ways to improve confidence before releasing {course}-based features?', 'Use pre-release testing, staging verification, checklist-based QA, and gradual rollouts. In {course} development, these practices lower rollback risk and protect user experience.'),
(38, 'How does collaboration between developers and QA improve {course} outcomes?', 'Early collaboration aligns acceptance criteria, catches edge cases sooner, and improves release quality. In {course} projects, shared ownership of quality reduces late surprises.'),
(39, 'How can developers avoid fragile implementations while working with {course}?', 'Avoid hidden assumptions, handle edge cases, and design for change. In {course}, robust boundaries and contract-based thinking reduce breakage as requirements evolve.'),
(40, 'What does production readiness mean for a feature built with {course}?', 'Production readiness means the feature is tested, observable, secure, documented, and recoverable. In {course}, readiness includes operational confidence, not just functional completion.'),
(41, 'How do you evaluate whether your {course} architecture is still healthy?', 'Review incident patterns, change failure rates, build/test times, and team velocity. In {course}, architecture is healthy when it supports change with low friction and low risk.'),
(42, 'How do caching and optimization patterns relate to {course} workloads?', 'Caching reduces repeated expensive work and improves response time. In {course} workloads, optimize only after measuring bottlenecks to avoid unnecessary complexity.'),
(43, 'How do concurrency and parallel execution concerns appear in {course} projects?', 'Concurrency issues include race conditions, resource contention, and ordering problems. In {course}, careful design, locking strategies, and idempotent operations improve correctness.'),
(44, 'How do you future-proof systems that depend on {course}?', 'Future-proof by isolating responsibilities, using clear interfaces, avoiding tight coupling, and writing migration-friendly code. In {course}, adaptability is more valuable than premature complexity.'),
(45, 'What should a strong technical portfolio show about your {course} skills?', 'A strong portfolio should show real projects, clear problem statements, implementation choices, testing approach, and measurable outcomes. For {course}, practical depth matters most.'),
(46, 'How can mentorship accelerate growth in {course}?', 'Mentorship accelerates growth by providing feedback loops, better mental models, and practical heuristics. In {course}, guided learning often prevents months of trial-and-error.'),
(47, 'How should teams handle breaking changes in ecosystems related to {course}?', 'Track dependency updates, test upgrades in staging, and use phased rollout plans. In {course} ecosystems, disciplined upgrade strategy avoids last-minute production disruptions.'),
(48, 'What operational risks should be reviewed regularly in {course}-based systems?', 'Review security posture, backup/recovery readiness, dependency vulnerabilities, and performance regressions. Regular risk reviews keep {course} systems resilient and compliant.'),
(49, 'How do you decide when to rewrite versus refactor in a {course} project?', 'Prefer refactoring when incremental improvement is feasible; rewrite only when architecture blocks progress and migration risk is manageable. In {course}, data-backed decisions are essential.'),
(50, 'What habits help someone become highly effective with {course} over time?', 'Deliberate practice, reading quality code, writing tests, tracking mistakes, and shipping real projects build long-term mastery. Consistency is the biggest success factor in {course}.');

UPDATE tmp_learning_qa_templates
SET difficulty = CASE
    WHEN order_num BETWEEN 1 AND 17 THEN 'Beginner'
    WHEN order_num BETWEEN 18 AND 34 THEN 'Intermidiate'
    ELSE 'Advanced'
END;

-- Insert 50 Q&A records for each learning_path row.
-- The NOT EXISTS clause avoids duplicate insertion on re-run.
INSERT INTO learning_questions_answers (learning_path_id, question, answer, difficulty, order_num)
SELECT
    lp.id AS learning_path_id,
    REPLACE(t.question_template, '{course}', lp.title) AS question,
    REPLACE(t.answer_template, '{course}', lp.title) AS answer,
    t.difficulty,
    t.order_num
FROM learning_path lp
CROSS JOIN tmp_learning_qa_templates t
WHERE NOT EXISTS (
    SELECT 1
    FROM learning_questions_answers lqa
    WHERE lqa.learning_path_id = lp.id
      AND lqa.order_num = t.order_num
      AND lqa.question = (REPLACE(t.question_template, '{course}', lp.title) COLLATE utf8mb4_unicode_ci)
);

DROP TEMPORARY TABLE IF EXISTS tmp_learning_qa_templates;

COMMIT;
