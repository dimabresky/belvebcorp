#!/usr/bin/env node
import { chromium, type Browser } from 'playwright';
import { Stagehand, localBrowser } from '@browserbasehq/stagehand';
import { writeFile, mkdir } from 'fs/promises';
import fs from 'fs';
import path from 'path';
import dotenv from 'dotenv';
import { z } from 'zod';
import { loadSpecs } from './spec-parser.js';
import { loadAllSpecs, isWriteSpec } from './select-specs.js';
import type { TestResult, AgentConfig } from './types.js';

// Load .env if it exists
dotenv.config();

const SPECS_DIR = path.join(process.cwd(), 'specs');
const SCREENSHOTS_DIR = path.join(process.cwd(), 'screenshots');
const RESULTS_FILE = path.join(process.cwd(), 'ai-test-results.json');
const AUTH_STATE_FILE = path.join(process.cwd(), 'playwright/.auth/user.json');

/**
 * Get configuration from environment
 */
function getConfig(): AgentConfig {
  const modelProvider = (process.env.AI_MODEL_PROVIDER || 'openai') as 'openai' | 'anthropic' | 'google';
  
  // Default models
  const defaultModels = {
    openai: 'openai/gpt-4o',
    anthropic: 'anthropic/claude-sonnet-4-5-20250929',
    google: 'google/gemini-2.5-flash',
  };

  return {
    baseUrl: process.env.SITE_URL || 'http://177.177.212.67',
    login: process.env.DEV_SITE_LOGIN,
    password: process.env.DEV_SITE_PASSWORD,
    headless: process.env.CI === 'true' || process.env.HEADLESS === 'true',
    viewport: { width: 1600, height: 900 },
    screenshotDir: SCREENSHOTS_DIR,
    maxStepsPerSpec: parseInt(process.env.MAX_STEPS_PER_SPEC || '20', 10),
    timeout: parseInt(process.env.TEST_TIMEOUT || '120000', 10),
    modelProvider,
    modelName: process.env.AI_MODEL_NAME || defaultModels[modelProvider],
  };
}

/**
 * Check if we have API key for the selected provider
 */
function checkApiKey(config: AgentConfig): { hasKey: boolean; keyName: string } {
  let hasKey = false;
  let keyName = '';

  if (config.modelProvider === 'openai') {
    keyName = 'OPENAI_API_KEY';
    hasKey = !!process.env.OPENAI_API_KEY;
  } else if (config.modelProvider === 'anthropic') {
    keyName = 'ANTHROPIC_API_KEY';
    hasKey = !!process.env.ANTHROPIC_API_KEY;
  } else if (config.modelProvider === 'google') {
    keyName = 'GOOGLE_GENERATIVE_AI_API_KEY';
    hasKey = !!process.env.GOOGLE_GENERATIVE_AI_API_KEY || !!process.env.GEMINI_API_KEY;
  }

  return { hasKey, keyName };
}

/**
 * Authenticate with Bitrix and save storage state
 */
async function authenticate(browser: Browser, config: AgentConfig): Promise<boolean> {
  console.log('🔐 Checking authentication...');
  
  const context = await browser.newContext({ viewport: config.viewport });
  const page = await context.newPage();
  
  try {
    await page.goto(config.baseUrl, { timeout: 30000 });
    await page.waitForLoadState('domcontentloaded');
    
    // Check if already logged in via BX.message('USER_ID')
    const userId = await page.evaluate(() => {
      return (window as any).BX?.message?.('USER_ID') || '';
    }).catch(() => '');
    
    if (userId) {
      console.log(`✅ Already authenticated as user ${userId}`);
      await context.storageState({ path: AUTH_STATE_FILE });
      await context.close();
      return true;
    }
    
    // Look for public login form (NOT admin panel)
    const hasPublicLoginForm = await page.locator('input[name="USER_LOGIN"]').isVisible().catch(() => false);
    
    if (!hasPublicLoginForm) {
      console.log('ℹ️  No public login form found. Portal accessible as guest.');
      await context.storageState({ path: AUTH_STATE_FILE });
      await context.close();
      return true; // Continue as guest
    }
    
    // If no credentials, continue as guest
    if (!config.login || !config.password) {
      console.log('⚠️  No credentials provided (DEV_SITE_LOGIN/DEV_SITE_PASSWORD not set)');
      console.log('ℹ️  Continuing as guest');
      await context.storageState({ path: AUTH_STATE_FILE });
      await context.close();
      return true;
    }
    
    // Fill credentials
    await page.fill('input[name="USER_LOGIN"]', config.login);
    await page.fill('input[name="USER_PASSWORD"]', config.password);
    
    // Submit
    await page.click('input[type="submit"], button[type="submit"]');
    
    // Wait for navigation
    await page.waitForLoadState('networkidle', { timeout: 15000 });
    
    // Verify login via BX.message('USER_ID')
    const newUserId = await page.evaluate(() => {
      return (window as any).BX?.message?.('USER_ID') || '';
    }).catch(() => '');
    
    if (newUserId) {
      console.log(`✅ Successfully authenticated as user ${newUserId}`);
    } else {
      console.log('⚠️  Login may have failed, continuing as guest');
    }
    
    await context.storageState({ path: AUTH_STATE_FILE });
    await context.close();
    return true;
  } catch (error) {
    console.error('❌ Authentication check failed:', error instanceof Error ? error.message : error);
    console.log('ℹ️  Continuing as guest');
    await context.storageState({ path: AUTH_STATE_FILE });
    await context.close();
    return true; // Don't fail, continue as guest
  }
}

/**
 * Execute a single test spec with AI agent
 */
async function executeSpec(
  spec: { fileName: string; title: string; steps: string; expectedResult: string },
  stagehand: Stagehand,
  config: AgentConfig
): Promise<TestResult> {
  const startTime = Date.now();
  const screenshots: string[] = [];
  let stepCount = 0;
  const maxSteps = config.maxStepsPerSpec;
  
  console.log(`\n📝 Running: ${spec.title}`);
  
  try {
    // Parse steps into individual actions
    const stepLines = spec.steps.split('\n').filter(line => line.match(/^\d+\./));
    
    for (const stepLine of stepLines) {
      if (stepCount >= maxSteps) {
        console.log(`⚠️  Reached max steps limit (${maxSteps}), stopping`);
        break;
      }
      
      const stepText = stepLine.replace(/^\d+\.\s*/, '').trim();
      if (!stepText) continue;
      
      console.log(`  Step ${stepCount + 1}: ${stepText.substring(0, 60)}...`);
      
      // Execute step
      await stagehand.act(
        `Выполните это действие (READ-ONLY): ${stepText}`,
        { timeout: config.timeout }
      );
      
      stepCount++;
      
      // Take screenshot after each major step
      if (stepCount % 3 === 0) {
        try {
          const screenshotPath = path.join(
            config.screenshotDir,
            `${spec.fileName.replace('.md', '')}-step${stepCount}.png`
          );
          const page = await stagehand.browser.context.activePage();
          if (page) {
            await page.screenshot({ path: screenshotPath, fullPage: false });
            screenshots.push(screenshotPath);
          }
        } catch {}
      }
    }

    // Verify expected result with proper Zod schema
    const verificationSchema = z.object({
      success: z.boolean(),
      reason: z.string()
    });
    
    const resultCheck = await stagehand.extract(
      `Проверьте, выполнены ли следующие критерии: ${spec.expectedResult}. Верните JSON с полями success (boolean) и reason (string).`,
      verificationSchema
    );
    
    // Take final screenshot
    const screenshotPath = path.join(
      config.screenshotDir,
      `${spec.fileName.replace('.md', '')}-final.png`
    );
    const page = await stagehand.browser.context.activePage();
    if (page) {
      await page.screenshot({ path: screenshotPath, fullPage: false });
      screenshots.push(screenshotPath);
    }

    const duration = Date.now() - startTime;

    // If extract returns no data or doesn't match schema, mark as FAILED
    if (!resultCheck.data || typeof resultCheck.data.success !== 'boolean') {
      return {
        spec: spec.fileName,
        title: spec.title,
        status: 'fail',
        reason: 'Верификация не вернула валидные данные',
        duration,
        screenshots,
        error: 'extract() returned no data or invalid schema'
      };
    }

    const verified = resultCheck.data;
    return {
      spec: spec.fileName,
      title: spec.title,
      status: verified.success ? 'pass' : 'fail',
      reason: verified.reason || (verified.success ? 'Тест пройден' : 'Тест провален'),
      duration,
      screenshots,
    };
  } catch (error) {
    const duration = Date.now() - startTime;
    
    // Take screenshot of error state
    try {
      const screenshotPath = path.join(
        config.screenshotDir,
        `${spec.fileName.replace('.md', '')}-error.png`
      );
      const page = await stagehand.browser.context.activePage().catch(() => null);
      if (page) {
        await page.screenshot({ path: screenshotPath, fullPage: false });
        screenshots.push(screenshotPath);
      }
    } catch {}

    return {
      spec: spec.fileName,
      title: spec.title,
      status: 'fail',
      reason: `Ошибка на шаге ${stepCount + 1}`,
      duration,
      screenshots,
      error: error instanceof Error ? error.message : String(error),
    };
  }
}

/**
 * Generate markdown summary for GitHub Actions
 */
function generateSummary(results: TestResult[], config: AgentConfig): string {
  const passed = results.filter(r => r.status === 'pass').length;
  const failed = results.filter(r => r.status === 'fail').length;
  const total = results.length;
  const passRate = total > 0 ? ((passed / total) * 100).toFixed(1) : '0.0';

  let summary = `# 🤖 AI-Driven E2E Test Results\n\n`;
  summary += `**Модель:** ${config.modelName}\n\n`;
  summary += `**Результат:** ${passed}/${total} тестов пройдено (${passRate}%)\n\n`;
  
  if (failed > 0) {
    summary += `## ❌ Проваленные тесты (${failed})\n\n`;
    results.filter(r => r.status === 'fail').forEach(result => {
      summary += `### ${result.title}\n`;
      summary += `- **Файл:** ${result.spec}\n`;
      summary += `- **Причина:** ${result.reason}\n`;
      if (result.error) {
        summary += `- **Ошибка:** \`${result.error}\`\n`;
      }
      summary += `- **Длительность:** ${(result.duration / 1000).toFixed(2)}s\n\n`;
    });
  }
  
  if (passed > 0) {
    summary += `## ✅ Успешные тесты (${passed})\n\n`;
    results.filter(r => r.status === 'pass').forEach(result => {
      summary += `- ${result.title} (${(result.duration / 1000).toFixed(2)}s)\n`;
    });
  }
  
  summary += `\n---\n\n`;
  summary += `Все скриншоты доступны в артефактах workflow.\n`;
  
  return summary;
}

/**
 * Main runner
 */
async function main() {
  console.log('🚀 Starting AI-driven E2E tests\n');
  
  const config = getConfig();
  
  // Check for API key
  const { hasKey, keyName } = checkApiKey(config);
  if (!hasKey) {
    console.log(`ℹ️  ${keyName} not found. Skipping AI tests.\n`);
    console.log(`AI tests require an LLM API key to run.`);
    console.log(`Supported providers: OpenAI, Anthropic, Google Gemini`);
    console.log(`\nTo enable AI tests:`);
    console.log(`1. Set ${keyName} as a GitHub secret (Settings → Secrets → Actions)`);
    console.log(`2. Or set AI_MODEL_PROVIDER to 'openai', 'anthropic', or 'google'`);
    console.log(`3. See tests/e2e/README.md for detailed instructions\n`);
    console.log(`Deterministic Playwright tests will still run.\n`);
    process.exit(0); // Exit gracefully, not failure
  }

  console.log(`🤖 Using model: ${config.modelName}`);
  console.log(`🌐 Base URL: ${config.baseUrl}`);
  console.log(`👁️  Headless: ${config.headless}\n`);

  // Ensure directories exist
  await mkdir(config.screenshotDir, { recursive: true });
  await mkdir(path.dirname(AUTH_STATE_FILE), { recursive: true });

  // Load specs (skip write/restore specs in CI — they mutate data and need supervised restore)
  console.log('📚 Loading test specifications...');
  let specs = await loadSpecs(SPECS_DIR);
  if (process.env.CI === 'true') {
    const meta = await loadAllSpecs(SPECS_DIR);
    const writeFiles = new Set(meta.filter(isWriteSpec).map((s) => s.fileName));
    const skipped = specs.filter((s) => writeFiles.has(s.fileName));
    specs = specs.filter((s) => !writeFiles.has(s.fileName));
    if (skipped.length > 0) {
      console.log(`⏭️  Skipping ${skipped.length} write/restore spec(s) in CI:`);
      for (const s of skipped) {
        console.log(`   - ${s.fileName}`);
      }
      console.log('');
    }
  }
  console.log(`Found ${specs.length} test specs\n`);

  // Authenticate if credentials provided
  let authenticated = false;
  if (config.login && config.password) {
    const browser = await chromium.launch({ headless: config.headless });
    authenticated = await authenticate(browser, config);
    await browser.close();
  } else {
    console.log('⚠️  Skipping authentication (no credentials provided)');
  }

  // Create Stagehand instance with auth state if available
  console.log('\n🎭 Initializing Stagehand...');
  
  const browserConfig: any = {
    headless: config.headless,
    userDataDir: './playwright/.auth/browser-data', // Persist auth between runs
  };

  const browser = await localBrowser.launch(browserConfig);
  
  // Build model config with explicit API key
  const modelConfig: any = {
    modelName: config.modelName as any,
  };
  
  // Add API key explicitly based on provider
  if (config.modelProvider === 'openai' && process.env.OPENAI_API_KEY) {
    modelConfig.apiKey = process.env.OPENAI_API_KEY;
  } else if (config.modelProvider === 'anthropic' && process.env.ANTHROPIC_API_KEY) {
    modelConfig.apiKey = process.env.ANTHROPIC_API_KEY;
  } else if (config.modelProvider === 'google') {
    modelConfig.apiKey = process.env.GOOGLE_GENERATIVE_AI_API_KEY || process.env.GEMINI_API_KEY;
  }
  
  const stagehand = await Stagehand.create({
    browser,
    model: modelConfig,
  });

  // Load cookies from Playwright storageState into Stagehand context if authenticated
  if (authenticated && fs.existsSync(AUTH_STATE_FILE)) {
    try {
      const storageState = JSON.parse(fs.readFileSync(AUTH_STATE_FILE, 'utf-8'));
      if (storageState.cookies && Array.isArray(storageState.cookies)) {
        const context = await stagehand.browser.context;
        await context.addCookies(storageState.cookies);
        console.log('✅ Loaded auth cookies into Stagehand context');
      }
    } catch (error) {
      console.warn('⚠️  Failed to load auth cookies:', error instanceof Error ? error.message : error);
    }
  }

  // Run tests
  const results: TestResult[] = [];
  
  for (const spec of specs) {
    try {
      const result = await executeSpec(spec, stagehand, config);
      results.push(result);
    } catch (error) {
      console.error(`❌ Failed to execute spec ${spec.fileName}:`, error);
      results.push({
        spec: spec.fileName,
        title: spec.title,
        status: 'fail',
        reason: 'Критическая ошибка запуска теста',
        duration: 0,
        screenshots: [],
        error: error instanceof Error ? error.message : String(error),
      });
    }
  }

  // Cleanup
  await stagehand.close();
  await browser.close();

  // Save results
  await writeFile(RESULTS_FILE, JSON.stringify(results, null, 2));
  console.log(`\n💾 Results saved to ${RESULTS_FILE}`);

  // Generate summary
  const summary = generateSummary(results, config);
  console.log('\n' + summary);

  // Write to GitHub Actions summary if available
  if (process.env.GITHUB_STEP_SUMMARY) {
    await writeFile(process.env.GITHUB_STEP_SUMMARY, summary, { flag: 'a' });
  }

  // Exit with appropriate code
  const failed = results.filter(r => r.status === 'fail').length;
  
  if (failed > 0) {
    console.log(`\n⚠️  ${failed} test(s) failed (non-blocking in CI)\n`);
    // Exit 0 to not block CI - AI tests are informational
    process.exit(0);
  } else {
    console.log('\n✅ All AI tests passed!\n');
    process.exit(0);
  }
}

main().catch((error) => {
  console.error('💥 Fatal error:', error);
  process.exit(1);
});
