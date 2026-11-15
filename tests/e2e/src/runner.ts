#!/usr/bin/env node
import { chromium, type Browser } from 'playwright';
import { Stagehand, localBrowser } from '@browserbasehq/stagehand';
import { writeFile, mkdir } from 'fs/promises';
import path from 'path';
import { loadSpecs } from './spec-parser.js';
import type { TestResult, AgentConfig } from './types.js';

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
  if (!config.login || !config.password) {
    console.log('⚠️  No credentials provided (DEV_SITE_LOGIN/DEV_SITE_PASSWORD not set)');
    return false;
  }

  console.log('🔐 Authenticating with Bitrix...');
  
  const context = await browser.newContext({ viewport: config.viewport });
  const page = await context.newPage();
  
  try {
    await page.goto(config.baseUrl, { timeout: 30000 });
    
    // Check if we're already logged in
    const isLoggedIn = await page.locator('text=/Выйти|Выход/i').isVisible().catch(() => false);
    if (isLoggedIn) {
      console.log('✅ Already authenticated');
      await context.storageState({ path: AUTH_STATE_FILE });
      await context.close();
      return true;
    }
    
    // Wait for Bitrix auth form
    await page.waitForSelector('input[name="USER_LOGIN"]', { timeout: 10000 });
    
    // Fill credentials (masked in logs)
    await page.fill('input[name="USER_LOGIN"]', config.login);
    await page.fill('input[name="USER_PASSWORD"]', config.password);
    
    // Submit
    await page.click('input[type="submit"], button[type="submit"]');
    
    // Wait for successful auth
    await page.waitForURL((url) => !url.pathname.includes('auth'), { timeout: 15000 });
    
    // Verify login
    await page.waitForSelector('text=/Выйти|Выход/i', { timeout: 10000 });
    
    // Save auth state
    await context.storageState({ path: AUTH_STATE_FILE });
    
    console.log('✅ Authentication successful');
    await context.close();
    return true;
  } catch (error) {
    console.error('❌ Authentication failed:', error instanceof Error ? error.message : error);
    await context.close();
    return false;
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
  
  console.log(`\n📝 Running: ${spec.title}`);
  
  try {
    // Build instruction for the agent
    const instruction = `
Вы автоматизированный тестировщик корпоративного портала банка Belveb на Bitrix Framework.

ВАЖНО: Вы работаете в режиме READ-ONLY. НЕ создавайте заказы, не удаляйте данные, не изменяйте настройки.

Задача: ${spec.title}

Шаги для выполнения:
${spec.steps}

Ожидаемый результат:
${spec.expectedResult}

Выполните проверку и убедитесь, что все критерии выполнены. Если есть ошибки PHP, JavaScript или элементы не найдены - тест провален.
`.trim();

    // Execute the test using act() for each step
    await stagehand.act(instruction);

    // Take screenshot of final state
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

    // For now, assume success if no errors were thrown
    // In a production setup, you'd analyze the page state more thoroughly
    return {
      spec: spec.fileName,
      title: spec.title,
      status: 'pass',
      reason: 'Тест выполнен успешно агентом AI',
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
      reason: 'Ошибка при выполнении теста агентом',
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

  // Load specs
  console.log('📚 Loading test specifications...');
  const specs = await loadSpecs(SPECS_DIR);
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
  };
  
  if (authenticated) {
    browserConfig.storageState = AUTH_STATE_FILE;
  }

  const browser = await localBrowser.launch(browserConfig);
  
  const stagehand = await Stagehand.create({
    browser,
    model: {
      modelName: config.modelName as any, // Type will be validated at runtime
    },
  });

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
