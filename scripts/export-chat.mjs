#!/usr/bin/env node
// Exports every Claude Code session for this project (including subagents)
// to docs/ai-chat-history.md, in chronological order, with secrets redacted.
//
// Usage: node scripts/export-chat.mjs
// Set CLAUDE_CONFIG_DIR if your Claude folder is not ~/.claude.

import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const OUTPUT = path.join(ROOT, 'docs', 'ai-chat-history.md');
const PROJECTS = path.join(process.env.CLAUDE_CONFIG_DIR || path.join(os.homedir(), '.claude'), 'projects');
const MAX_INPUT = 300; // characters shown per tool input
const MASK = '[REDACTED]';

// ---------------------------------------------------------------- redaction

const SECRET_NAME = String.raw`[\w.-]*(?:password|passwd|passphrase|pwd|secret|token|api[_-]?key|app[_-]?key|access[_-]?key|private[_-]?key|encryption[_-]?key|database[_-]?url|db[_-]?url|redis[_-]?url|connection[_-]?string|dsn)`;
const SECRET_KEY = new RegExp(`^${SECRET_NAME}$`, 'i');
// Values that are code or placeholders, not secrets.
const HARMLESS = /^(?:null|true|false|undefined|none|\$[\w{(>].*|process\.env\b.*|env\(.*|[\w.>:$-]+\(.*|\[REDACTED.*)$/i;

const PATTERNS = [
  [/-----BEGIN [A-Z ]*PRIVATE KEY-----[\s\S]*?(?:-----END [A-Z ]*PRIVATE KEY-----|$)/g, MASK],
  // Connection strings: database/broker URLs, PDO DSNs, JDBC
  [/\b(?:jdbc:)?(?:postgres(?:ql)?|pgsql|mysql|mariadb|mongodb(?:\+srv)?|rediss?|amqps?|sqlserver|mssql):\/\/[^\s"'`<>)\\]+/gi, MASK],
  [/\b(?:mysql|pgsql|sqlsrv):(?:host|server|unix_socket|dbname)=[^\s"'`]+/gi, MASK],
  [/\b(?:Server|Data Source|Host)=[^;\n"'`]+;[^\n"'`]*(?:Password|Pwd)=[^\n"'`]*/gi, MASK],
  // Credentials in any other URL
  [/\b([a-z][a-z0-9+.-]*:\/\/)[^\s\/:@"'`]*:[^\s\/@"'`]+@/gi, `$1${MASK}@`],
  // Laravel APP_KEY, wherever it appears
  [/\bbase64:[A-Za-z0-9+\/]{20,}={0,2}/g, MASK],
  // Search terms from checks before a commit: these can be personal data
  [/(grep --cached -lF ')[^']+/g, `$1${MASK}`],
  // Well-known token formats
  [/\beyJ[\w-]{8,}\.[\w-]{8,}\.[\w-]*/g, MASK],
  [/\b(?:gh[pousr]_[A-Za-z0-9]{20,}|github_pat_\w{20,}|glpat-[\w-]{16,}|npm_[A-Za-z0-9]{30,}|xox[a-z]-[\w-]{10,}|(?:AKIA|ASIA)[A-Z0-9]{16}|AIza[\w-]{30,}|(?:sk|pk|rk)[-_](?:live|test|ant|proj)[-_][\w-]{10,}|sk-[A-Za-z0-9]{20,}|whsec_\w{16,})/g, MASK],
  [/\b(Bearer|Basic)\s+(?=[\w.~+\/|=-]*[\d=])[\w.~+\/|=-]{12,}/gi, `$1 ${MASK}`],
];

// name = value, "name": "value", 'name' => 'value' (also inside escaped JSON)
const ASSIGNMENT = new RegExp(
  String.raw`(?<![\w$])(\$?${SECRET_NAME})((?:\\?["'])?[ \t]*(?:=>|[:=])[ \t]*)(\\?"[^"\r\n]*"|\\?'[^'\r\n]*'|[^\s"'` + '`' + String.raw`,;}\])]+)`,
  'gi',
);
const FLAG = /(--(?:[\w-]*(?:password|passwd|secret|token|api-?key))[ \t]+)(\\?"[^"\r\n]*"|\\?'[^'\r\n]*'|[^\s"'`-][^\s"'`]*)/gi;
const MYSQL_FLAG = /(\b(?:mysql|mysqldump|mysqladmin|mariadb)\b[^\n|;&]*?\s-p)([^\s"'`]+|"[^"\n]*"|'[^'\n]*')/g;
// "the password is hunter2": only when the value looks like a credential
const PROSE = /(\b(?:password|passphrase|token|secret|api key|app key)\s+(?:is|was|to)\s+["'`]?)((?=[^\s"'`]*[\d!@#$%^&*])[^\s"'`]{4,})/gi;

function maskValue(name, value) {
  const quote = value.match(/^\\?["']/)?.[0] ?? '';
  const inner = quote ? value.slice(quote.length, -1).replace(/\\$/, '') : value;
  if (!inner || HARMLESS.test(inner)) return value;
  if (/token$/i.test(name) && /^\d{1,7}$/.test(inner)) return value; // a count
  return quote ? `${quote}${MASK}${quote}` : MASK;
}

// Literal secrets from this project's own .env files, masked wherever they occur.
function envSecrets() {
  const found = new Set();
  const visit = (dir, depth) => {
    for (const e of fs.readdirSync(dir, { withFileTypes: true })) {
      if (e.isDirectory()) {
        if (depth < 3 && !['node_modules', 'vendor', '.git'].includes(e.name)) visit(path.join(dir, e.name), depth + 1);
      } else if (/^\.env(\.|$)/.test(e.name) && !e.name.endsWith('.example')) {
        for (const line of fs.readFileSync(path.join(dir, e.name), 'utf8').split(/\r?\n/)) {
          const m = line.match(/^\s*(?:export\s+)?([\w.]+)\s*=\s*(.*?)\s*$/);
          if (!m || !SECRET_KEY.test(m[1])) continue;
          const value = m[2].replace(/^(["'])(.*)\1$/, '$2');
          // Very short or generic values would mask ordinary words.
          if (value.length >= 6 && !/^(?:null|secret|password)$/i.test(value)) found.add(value);
        }
      }
    }
  };
  visit(ROOT, 0);
  return [...found].sort((a, b) => b.length - a.length);
}
const LITERALS = envSecrets();

function redact(text) {
  let out = String(text);
  for (const literal of LITERALS) out = out.split(literal).join(MASK);
  for (const [pattern, replacement] of PATTERNS) out = out.replace(pattern, replacement);
  return out
    .replace(ASSIGNMENT, (_, name, sep, value) => name + sep + maskValue(name, value))
    .replace(FLAG, (_, flag, value) => flag + maskValue('password', value))
    .replace(MYSQL_FLAG, `$1${MASK}`)
    .replace(PROSE, `$1${MASK}`);
}

// Redacts strings before they are serialized or shortened, so that a cut-off
// secret can never slip past the patterns.
function redactDeep(value, key = '') {
  if (typeof value === 'string') return key && SECRET_KEY.test(key) && value ? MASK : redact(value);
  if (Array.isArray(value)) return value.map((v) => redactDeep(v, key));
  if (value && typeof value === 'object') {
    return Object.fromEntries(Object.entries(value).map(([k, v]) => [k, redactDeep(v, k)]));
  }
  return value;
}

// ------------------------------------------------------------------ reading

function findSessionFiles() {
  // Claude Code names the folder after the path, with other characters as "-".
  const slug = ROOT.replace(/[^a-zA-Z0-9]/g, '-').toLowerCase();
  if (!fs.existsSync(PROJECTS)) return [];
  return fs.readdirSync(PROJECTS, { withFileTypes: true })
    .filter((e) => e.isDirectory())
    .filter(({ name }) => name.toLowerCase() === slug || name.toLowerCase().startsWith(`${slug}--claude-worktrees-`))
    .flatMap(({ name }) => {
      const dir = path.join(PROJECTS, name);
      return fs.readdirSync(dir, { recursive: true })
        .filter((f) => f.endsWith('.jsonl') && path.basename(f) !== 'journal.jsonl')
        .map((f) => path.join(dir, f));
    })
    .sort();
}

function readRows(file) {
  const rows = [];
  let bad = 0;
  for (const line of fs.readFileSync(file, 'utf8').split('\n')) {
    if (!line.trim()) continue;
    try { rows.push(JSON.parse(line)); } catch { bad++; }
  }
  if (bad) console.warn(`Warning: skipped ${bad} unreadable line(s) in ${file}`);
  return rows;
}

function describeSource(file) {
  const agent = path.basename(file).match(/^agent-(.+)\.jsonl$/)?.[1];
  if (!agent) return { label: `Session ${path.basename(file, '.jsonl').slice(0, 8)}`, agent: false };
  const parent = file.split(path.sep).join('/').match(/\/([^/]+)\/subagents\//)?.[1];
  let meta = {};
  try { meta = JSON.parse(fs.readFileSync(file.replace(/\.jsonl$/, '.meta.json'), 'utf8')); } catch { /* optional */ }
  const detail = [meta.agentType, meta.description].filter(Boolean).join(': ');
  return {
    label: `Subagent ${agent.slice(0, 12)}${detail ? ` (${redact(detail)})` : ''}${parent ? `, from session ${parent.slice(0, 8)}` : ''}`,
    agent: true,
  };
}

// --------------------------------------------------------------- converting

const KEY_INPUTS = ['command', 'file_path', 'notebook_path', 'path', 'pattern', 'url', 'query', 'skill', 'subagent_type', 'description', 'title', 'prompt'];

function shorten(value) {
  const text = (typeof value === 'string' ? value : JSON.stringify(value)).replace(/\s+/g, ' ').trim();
  return text.length > MAX_INPUT ? `${text.slice(0, MAX_INPUT)}… (${text.length} chars)` : text;
}

function code(text) {
  const fence = '`'.repeat(Math.max(0, ...(text.match(/`+/g) ?? []).map((run) => run.length)) + 1);
  const pad = /^`|`$/.test(text) ? ' ' : '';
  return `${fence}${pad}${text}${pad}${fence}`;
}

const oneLine = (text) => String(text ?? '').replace(/\s+/g, ' ').trim();

// Questions put to the user are part of the conversation, so keep them whole.
function questionList(questions) {
  return questions.flatMap((q) => [
    `  - **${oneLine(q.question)}**${q.multiSelect ? ' (several answers allowed)' : ''}`,
    ...(q.options ?? []).flatMap((o) => [
      `    - ${oneLine(o.label)}: ${oneLine(o.description)}`,
      ...(o.preview ? [`      - Preview: ${code(oneLine(o.preview))}`] : []),
    ]),
  ]).join('\n');
}

// Pairs each question with its answer and marks text the user typed instead of
// picking an option. Returns null if the session has no structured answers.
function answerList(result) {
  if (!Array.isArray(result?.questions) || !result.answers) return null;
  const safe = redactDeep(result);
  return safe.questions.map((q) => {
    const given = safe.answers[redact(q.question)];
    const labels = (q.options ?? []).map((o) => o.label);
    const answers = (Array.isArray(given) ? given : [given]).map((a) => {
      if (a === undefined) return '(no answer)';
      const typed = !labels.includes(a) && (Array.isArray(given) || !q.multiSelect);
      return typed ? `(typed) ${a}` : a;
    });
    const notes = safe.annotations?.[redact(q.question)]?.notes;
    return [`**${q.question}**`, ...answers, ...(notes ? [`(note) ${notes}`] : [])].join('\n\n');
  }).join('\n\n');
}

function toolSummary({ name, input }) {
  const safe = redactDeep(input ?? {});
  if (name === 'AskUserQuestion' && Array.isArray(safe.questions)) {
    return `- **Tool: ${name}**\n${questionList(safe.questions)}`;
  }
  let keys = KEY_INPUTS.filter((k) => safe[k] !== undefined && safe[k] !== '');
  if (!keys.length) keys = Object.keys(safe).slice(0, 3);
  const inputs = keys.map((k) => `${k}: ${code(shorten(safe[k]) || ' ')}`).join(', ');
  const line = `- **Tool: ${name}**${inputs ? ` - ${inputs}` : ''}`;
  // A proposed plan is something the user read, so keep it whole.
  return name === 'ExitPlanMode' && safe.plan ? `${line}\n\n${safe.plan}` : line;
}

const DECLINED = /^The user doesn't want to proceed with this tool use\.[\s\S]*?the user said:\r?\n([\s\S]+)/;
const quote = (text) => text.split(/\r?\n/).map((l) => (l ? `> ${l}` : '>')).join('\n');

function blocksToText(content) {
  if (typeof content === 'string') return content;
  return (content ?? []).map((b) => {
    if (b.type === 'text') return b.text;
    if (b.type === 'image') return '[image attached]';
    if (b.type === 'document') return `[document attached${b.title ? `: ${b.title}` : ''}]`;
    return '';
  }).filter(Boolean).join('\n\n');
}

function userRole(row, source) {
  if (row.isCompactSummary) return 'Context summary (automatic)';
  if (row.origin?.kind && row.origin.kind !== 'human') return `Automated message (${row.origin.kind})`;
  return source.agent ? 'Prompt to subagent' : 'User';
}

function toEntries(row, source, toolNames) {
  if (row.type === 'attachment' && row.attachment?.type === 'queued_command') {
    // A message sent while Claude was still working
    const text = blocksToText(row.attachment.prompt);
    const human = (row.attachment.commandMode ?? 'prompt') === 'prompt' && !row.attachment.isMeta;
    return text ? [{ role: human ? userRole({ origin: row.attachment.origin }, source) : 'Automated message', body: quote(redact(text)) }] : [];
  }
  const content = row.message?.content;
  if (row.type === 'user' && !row.isMeta) {
    const entries = [];
    const text = blocksToText(content);
    if (text.trim()) entries.push({ role: userRole(row, source), body: quote(redact(text)) });
    // Tool results are left out, except answers the user typed or picked,
    // and messages typed while declining a tool call (such as a plan).
    for (const b of Array.isArray(content) ? content : []) {
      if (b.type === 'tool_result' && toolNames.get(b.tool_use_id) === 'AskUserQuestion') {
        entries.push({ role: 'User (answer to question)', body: quote(answerList(row.toolUseResult) ?? redact(blocksToText(b.content))) });
      }
      const declined = b.type === 'tool_result' && b.is_error && blocksToText(b.content).match(DECLINED)?.[1].trim();
      if (declined) entries.push({ role: 'User (declined a tool call)', body: quote(redact(declined)) });
    }
    return entries;
  }
  if (row.type === 'assistant') {
    const role = source.agent ? 'Subagent' : 'Claude';
    const blocks = typeof content === 'string' ? [{ type: 'text', text: content }] : content ?? [];
    return blocks.flatMap((b) => {
      if (b.type === 'text' && b.text.trim()) return [{ role, body: redact(b.text.trim()) }];
      if (b.type === 'tool_use' || b.type === 'server_tool_use') {
        toolNames.set(b.id, b.name);
        return [{ role, body: toolSummary(b), tool: true }];
      }
      return []; // thinking blocks
    });
  }
  return [];
}

function collect(files) {
  const seen = new Set(); // resumed and forked sessions repeat earlier rows
  const entries = [];
  for (const file of files) {
    const source = describeSource(file);
    const toolNames = new Map();
    let last = '';
    for (const row of readRows(file)) {
      last = row.timestamp || last;
      const converted = toEntries(row, source, toolNames);
      if (!converted.length || (row.uuid && seen.has(row.uuid))) continue;
      if (row.uuid) seen.add(row.uuid);
      for (const e of converted) entries.push({ ...e, source: source.label, time: last });
    }
  }
  // The sort is stable, so rows with equal times keep their order in the file.
  return entries.sort((a, b) => (Date.parse(a.time) || 0) - (Date.parse(b.time) || 0));
}

function render(entries, files) {
  const agents = files.filter((f) => path.basename(f).startsWith('agent-')).length;
  const out = [
    '# AI chat history',
    'Generated by `scripts/export-chat.mjs` from local Claude Code sessions. '
      + 'Prompts and responses are complete; tool calls show their name and key input only. '
      + `Secrets are replaced with \`${MASK}\`. Times are UTC.`,
    `Sessions: ${files.length - agents}. Subagent sessions: ${agents}.`,
  ];
  let previous = {};
  for (const e of entries) {
    if (e.source !== previous.source) out.push(`## ${e.source}`);
    if (e.source !== previous.source || e.role !== previous.role || !e.role.match(/^(Claude|Subagent)$/)) {
      out.push(`### ${e.role} - ${e.time.replace('T', ' ').slice(0, 19)}`);
    }
    // Keep consecutive tool calls together as one list
    if (e.tool && previous.tool && e.source === previous.source) out.push(`${out.pop()}\n${e.body}`);
    else out.push(e.body);
    previous = e;
  }
  return `${out.join('\n\n')}\n`;
}

const files = findSessionFiles();
if (!files.length) {
  console.error(`No Claude Code sessions for ${ROOT} found in ${PROJECTS}`);
  process.exit(1);
}
const entries = collect(files);
const markdown = render(entries, files);
fs.mkdirSync(path.dirname(OUTPUT), { recursive: true });
fs.writeFileSync(OUTPUT, markdown);
console.log(`Wrote ${path.relative(ROOT, OUTPUT)}: ${entries.length} entries from ${files.length} file(s), ${markdown.split(MASK).length - 2} redaction(s).`);
