#!/usr/bin/env node
/**
 * SimPart install-package builder (no-SSH cPanel install).
 *
 * Builds a self-contained install ZIP from the Laravel tree:
 *   - app code (app/, bootstrap/, config/, database/, docs/ — docs/ holds
 *     SEED_DATA.json, which the seeders AND the catalog API read at
 *     runtime — public/, resources/, routes/, vendor/ — vendor/ included
 *     because the host has no composer)
 *   - built frontend (public/build/ from `npm run build`, plus
 *     public/slides/, public/icons/, public/sw.js, manifest, offline.html)
 *   - install wizard (routes/install.php, InstallController, install views)
 *   - .env.example (never a real .env)
 *
 * Excluded: .env, node_modules/, storage/logs, bootstrap/cache,
 * .git, tests/, probe/, docs sources not needed at runtime.
 *
 * Usage:
 *   node scripts/build-install-zip.mjs [--out <path>] [--version <tag>]
 * Defaults: out=~/workspace/simpart-install/simpart-<version>.zip
 *   version defaults to the package.json version.
 *
 * Requires: `npm run build` has been run first (public/build must exist).
 * The ZIP is built with the system `zip` binary; falls back to node
 * archiver if zip is missing.
 */
import { execSync, spawnSync } from 'node:child_process'
import { existsSync, mkdirSync, readFileSync, statSync, writeFileSync } from 'node:fs'
import { dirname, join, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..')
const args = process.argv.slice(2)
const outIdx = args.indexOf('--out')
const verIdx = args.indexOf('--version')
const pkg = JSON.parse(readFileSync(join(ROOT, 'package.json'), 'utf8'))
const version = verIdx >= 0 ? args[verIdx + 1] : (pkg.version || 'dev')
const outDir = resolve(process.env.HOME, 'workspace/simpart-install')
const out = outIdx >= 0 ? resolve(args[outIdx + 1]) : join(outDir, `simpart-${version}.zip`)

function fail(msg) { console.error('build-install-zip: ' + msg); process.exit(1) }
function has(p) { return existsSync(join(ROOT, p)) }

if (!has('public/build')) fail('public/build missing — run `npm run build` first.')
if (!has('vendor/autoload.php')) fail('vendor/ missing — run `composer install` first.')
if (!has('.env.example')) fail('.env.example missing.')
if (has('.env')) console.warn('NOTE: .env exists in the tree but is EXCLUDED from the package.')

mkdirSync(outDir, { recursive: true })

// Staging dir: copy the tree, then prune. (Zip directly from the tree
// with -x patterns is fragile; a staging copy keeps the manifest exact.)
const stage = join(outDir, `.stage-simpart-${version}`)
execSync(`rm -rf "${stage}"`)
mkdirSync(stage, { recursive: true })

const include = [
  'app', 'bootstrap', 'config', 'database', 'docs', 'public', 'resources', 'routes',
  'vendor', '.env.example', 'artisan', 'composer.json', 'composer.lock',
  'package.json', 'vite.config.js', 'scripts', 'INSTALL.md', 'README.md',
]
for (const p of include) {
  if (!has(p)) { console.warn('skip missing: ' + p); continue }
  // cp -r (not -a): ownership preservation fails on dirs with odd
  // group/setgid bits (e.g. docs/); ownership is meaningless in a ZIP.
  execSync(`cp -r "${join(ROOT, p)}" "${stage}/"`)
}

// Prune from the stage (never ship these).
const prune = [
  'node_modules', '.git', 'tests', 'probe', 'storage/logs/*',
  'bootstrap/cache/*', 'storage/framework/cache/*', 'storage/framework/sessions/*',
  'storage/framework/views/*', 'public/slides', // rebuilt by copy-slides at build time; shipped below from public/
  'vendor/bin', '.env', '.env.backup', 'install.lock',
]
for (const p of prune) execSync(`rm -rf "${stage}/${p}" 2>/dev/null; true`)
// Re-add the built slides + built assets (they live in public/ which we
// copied, so public/slides was pruned by mistake above — restore it).
execSync(`cp -a "${join(ROOT, 'public/slides')}" "${stage}/public/" 2>/dev/null || true`)
// storage link target: the wizard recreates it; keep an empty storage skeleton.
execSync(`mkdir -p "${stage}/storage/app/public/slides" "${stage}/storage/framework/cache" "${stage}/storage/framework/sessions" "${stage}/storage/framework/views" "${stage}/storage/logs" "${stage}/bootstrap/cache"`)
// Slides source files (storage/app/public/slides) ship so the wizard can
// symlink/copy them into public/slides on hosts where storage:link fails.
execSync(`cp -a "${join(ROOT, 'storage/app/public/slides')}/." "${stage}/storage/app/public/slides/" 2>/dev/null || true`)
// Empty .gitkeep files so git-less hosts keep empty dirs.
execSync(`find "${stage}/storage" "${stage}/bootstrap/cache" -type d -exec touch {}/.gitkeep \\; 2>/dev/null; true`)

// Manifest of what's inside (for the wizard + human verification).
const manifest = []
execSync(`cd "${stage}" && find . -type f | sort`, { encoding: 'utf8' })
  .split('\n').filter(Boolean).forEach((f) => manifest.push(f))
writeFileSync(join(stage, 'INSTALL-MANIFEST.txt'),
  `# SimPart install package ${version}\n# Built ${new Date().toISOString()}\n# ${manifest.length} files\n${manifest.join('\n')}\n`)

// Zip it.
execSync(`rm -f "${out}"`)
const zip = spawnSync('zip', ['-r', '-q', out, '.'], { cwd: stage })
if (zip.status !== 0) fail('zip failed: ' + (zip.stderr?.toString() || zip.status))
execSync(`rm -rf "${stage}"`)
const size = statSync(out).size
console.log(`OK  ${out}`)
console.log(`    ${(size / 1048576).toFixed(1)} MB, ${manifest.length} files, version ${version}`)
console.log('    Install: upload the ZIP to the cPanel host, extract into public_html,')
console.log('    then open https://<domain>/install and follow the wizard.')
