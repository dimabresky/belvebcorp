#!/usr/bin/env node
/**
 * Select test specs based on changed files
 * Usage: npm run select -- file1.php file2.js ...
 */
import { readFile, readdir } from 'fs/promises';
import path from 'path';
import { minimatch } from 'minimatch';

interface SpecMetadata {
  id: string;
  title: string;
  paths: string[];
  urls: string[];
  priority: 'smoke' | 'normal';
  readonly: boolean;
  /** Spec writes data and must restore originals; run sequentially, not in CI AI-runner */
  restore: boolean;
  fileName: string;
}

/**
 * Parse YAML frontmatter from markdown file
 */
function parseFrontmatter(content: string): Record<string, any> | null {
  const match = content.match(/^---\n([\s\S]*?)\n---/);
  if (!match) return null;

  const yaml = match[1];
  const result: Record<string, any> = {};

  let currentKey: string | null = null;
  let currentArray: string[] = [];

  for (const line of yaml.split('\n')) {
    if (line.trim() === '') continue;

    if (line.startsWith('  - ')) {
      // Array item
      if (currentKey && Array.isArray(currentArray)) {
        currentArray.push(line.substring(4).trim());
      }
    } else if (line.includes(':')) {
      // Save previous array if any
      if (currentKey && currentArray.length > 0) {
        result[currentKey] = currentArray;
        currentArray = [];
      }

      // New key
      const [key, ...valueParts] = line.split(':');
      const value = valueParts.join(':').trim();

      currentKey = key.trim();

      if (value === '') {
        // Start of array
        currentArray = [];
      } else {
        // Scalar value
        if (value === 'true') {
          result[currentKey] = true;
        } else if (value === 'false') {
          result[currentKey] = false;
        } else {
          result[currentKey] = value;
        }
        currentKey = null;
      }
    }
  }

  // Save last array
  if (currentKey && currentArray.length > 0) {
    result[currentKey] = currentArray;
  }

  return result;
}

/**
 * Load all spec metadata
 */
export async function loadAllSpecs(specsDir: string): Promise<SpecMetadata[]> {
  const files = await readdir(specsDir);
  const mdFiles = files.filter(f => f.endsWith('.md') && f !== 'INDEX.md').sort();

  const specs: SpecMetadata[] = [];

  for (const file of mdFiles) {
    const filePath = path.join(specsDir, file);
    const content = await readFile(filePath, 'utf-8');
    const frontmatter = parseFrontmatter(content);

    if (!frontmatter) {
      console.warn(`Warning: ${file} has no frontmatter, skipping`);
      continue;
    }

    specs.push({
      id: frontmatter.id || file.replace('.md', ''),
      title: frontmatter.title || 'Untitled',
      paths: Array.isArray(frontmatter.paths) ? frontmatter.paths : [],
      urls: Array.isArray(frontmatter.urls) ? frontmatter.urls : [],
      priority: frontmatter.priority || 'normal',
      readonly: frontmatter.readonly !== false,
      restore: frontmatter.restore === true,
      fileName: file,
    });
  }

  return specs;
}

/**
 * Specs that write data (must restore originals). Agent/runner runs them one at a time.
 */
export function isWriteSpec(spec: SpecMetadata): boolean {
  return spec.restore === true || spec.readonly === false;
}

/**
 * Match changed files to specs via paths globs
 */
function matchSpecs(changedFiles: string[], specs: SpecMetadata[]): SpecMetadata[] {
  const matched = new Set<string>();

  for (const file of changedFiles) {
    for (const spec of specs) {
      for (const pattern of spec.paths) {
        // Bitrix keeps templates in `.default`; without `dot: true` those paths never match
        if (minimatch(file, pattern, { matchBase: true, dot: true })) {
          matched.add(spec.id);
          break;
        }
      }
    }
  }

  return specs.filter(s => matched.has(s.id));
}

/**
 * Get smoke specs (priority: smoke)
 */
function getSmokeSpecs(specs: SpecMetadata[]): SpecMetadata[] {
  return specs.filter(s => s.priority === 'smoke');
}

/**
 * Select specs by changed files (exported for testing)
 */
export async function selectSpecsByFiles(
  changedFiles: string[],
  specsDir: string
): Promise<SpecMetadata[]> {
  const allSpecs = await loadAllSpecs(specsDir);
  let selectedSpecs = matchSpecs(changedFiles, allSpecs);

  if (selectedSpecs.length === 0) {
    selectedSpecs = getSmokeSpecs(allSpecs);
  }

  return selectedSpecs;
}

/**
 * Main
 */
async function main() {
  const changedFiles = process.argv.slice(2);
  const specsDir = path.join(process.cwd(), 'specs');

  if (changedFiles.length === 0) {
    console.log('Usage: npm run select -- file1.php file2.js ...');
    console.log('');
    console.log('Example:');
    console.log('  npm run select -- templates/belvebcorp/header.php');
    console.log('');
    process.exit(1);
  }

  console.log(`Changed files (${changedFiles.length}):`);
  for (const file of changedFiles) {
    console.log(`  ${file}`);
  }
  console.log('');

  const selectedSpecs = await selectSpecsByFiles(changedFiles, specsDir);

  if (selectedSpecs.length === 0) {
    console.log('⚠️  No specs found.');
    console.log('');
  }

  console.log(`Selected ${selectedSpecs.length} spec(s):`);
  console.log('');

  for (const spec of selectedSpecs) {
    console.log(`- ${spec.fileName} (${spec.id})`);
    console.log(`  Title: ${spec.title}`);
    console.log(`  Priority: ${spec.priority}`);
    console.log(`  Readonly: ${spec.readonly}`);
    if (spec.restore) {
      console.log(`  Restore: true (run sequentially; skip in CI AI-runner)`);
    }
    console.log(`  URLs: ${spec.urls.join(', ')}`);
    console.log('');
  }

  // Output file names for scripting (one per line)
  console.log('File names:');
  for (const spec of selectedSpecs) {
    console.log(spec.fileName);
  }
}

// Only run main if executed directly (not imported)
if (import.meta.url === `file://${process.argv[1]}`) {
  main().catch((error) => {
    console.error('Error:', error);
    process.exit(1);
  });
}
