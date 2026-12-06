// Copies the canonical slider media (storage/app/public/slides/) into
// public/slides/ before `vite build`, so Vite ships them in the build
// output (dist) and Laravel serves them from public/ at runtime.
//
// Why a copy: the canonical files live in storage/app/public/slides/
// (map: media as files, not base64) but Vite only bundles public/.
// public/slides/ is a build artifact — gitignored, never pushed; the
// install ZIP includes it because the ZIP is built after `npm run build`.
// The browser-path upload to the repo carries only the four canonical
// files in storage/app/public/slides/.
import { cpSync, existsSync, mkdirSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const from = join(root, 'storage', 'app', 'public', 'slides')
const to = join(root, 'public', 'slides')

if (!existsSync(from)) {
  console.error(`[copy-slides] missing source dir: ${from}`)
  process.exit(1)
}
mkdirSync(to, { recursive: true })
cpSync(from, to, { recursive: true })
console.log(`[copy-slides] ${from} -> ${to}`)
