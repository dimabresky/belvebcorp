#!/usr/bin/env node
/**
 * Unit tests for select-specs.ts
 * Run with: npm run test:select
 */

import { selectSpecsByFiles } from './select-specs.js';
import path from 'path';
import { fileURLToPath } from 'url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const specsDir = path.join(__dirname, '../specs');

interface TestCase {
  name: string;
  files: string[];
  expectedIds: string[];
}

const tests: TestCase[] = [
  {
    name: 'RichText.php triggers news and instruction specs',
    files: ['php_interface/include/classes/RichText.php'],
    expectedIds: ['job-instruction', 'news-listing', 'news-detail']
  },
  {
    name: 'News template triggers news specs',
    files: ['templates/belvebcorp/components/bitrix/news/news/detail.php'],
    expectedIds: ['news-listing', 'news-detail']
  },
  {
    name: 'composer.json triggers smoke tests',
    files: ['composer.json'],
    expectedIds: ['home-page', 'navigation']
  },
  {
    name: 'urlrewrite.php triggers 404 spec',
    files: ['urlrewrite.php'],
    expectedIds: ['404-page']
  },
  {
    name: 'profile.header triggers profile, absences and instruction specs',
    files: ['components/belveb/profile.header/class.php'],
    expectedIds: ['absences', 'absences-crud', 'avatar-initials', 'job-instruction', 'profile-colleague', 'profile-cover', 'profile-edit']
  },
  {
    name: 'profile.user triggers colleague profile spec',
    files: ['components/belveb/profile.user/class.php'],
    expectedIds: ['profile-colleague']
  },
  {
    name: 'profile.header card UI triggers profile-edit among profile specs',
    files: ['components/belveb/profile.header/templates/.default/ui/card.php'],
    expectedIds: ['absences', 'absences-crud', 'avatar-initials', 'job-instruction', 'profile-colleague', 'profile-cover', 'profile-edit']
  },
  {
    name: 'AbsenceService triggers absences read-only and CRUD specs',
    files: ['php_interface/include/classes/Absence/AbsenceService.php'],
    expectedIds: ['absences', 'absences-crud', 'absence-self-api']
  },
  {
    name: 'absence HL installer triggers absences specs',
    files: ['php_interface/include/classes/AbsenceInstaller.php'],
    expectedIds: ['absences', 'absences-crud']
  },
  {
    name: 'JobInstruction helper triggers directory duties and profile instruction specs',
    files: ['php_interface/include/classes/JobInstruction.php'],
    expectedIds: ['employers-duties', 'job-instruction']
  },
  {
    name: 'employers.directory triggers drawer profile spec',
    files: ['components/belveb/employers.directory/class.php'],
    expectedIds: ['avatar-initials', 'employers-drawer-profile', 'employers-duties', 'employers-search']
  }
];

async function runTests() {
  let passed = 0;
  let failed = 0;

  console.log('🧪 Running select-specs unit tests\n');

  for (const test of tests) {
    try {
      const result = await selectSpecsByFiles(test.files, specsDir);
      const actualIds = result.map(r => r.id).sort();
      const expectedIds = test.expectedIds.sort();

      const match = JSON.stringify(actualIds) === JSON.stringify(expectedIds);

      if (match) {
        console.log(`✅ ${test.name}`);
        passed++;
      } else {
        console.log(`❌ ${test.name}`);
        console.log(`   Expected: ${expectedIds.join(', ')}`);
        console.log(`   Got:      ${actualIds.join(', ')}`);
        failed++;
      }
    } catch (error) {
      console.log(`❌ ${test.name}`);
      console.log(`   Error: ${error instanceof Error ? error.message : error}`);
      failed++;
    }
  }

  console.log(`\n📊 ${passed}/${tests.length} tests passed\n`);

  if (failed > 0) {
    process.exit(1);
  }
}

runTests().catch(error => {
  console.error('Fatal error:', error);
  process.exit(1);
});
