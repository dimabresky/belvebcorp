/**
 * Test specification structure parsed from markdown files
 */
export interface TestSpec {
  /** Spec file name */
  fileName: string;
  /** Test title from markdown header */
  title: string;
  /** Test description */
  description: string;
  /** Preconditions */
  preconditions: string;
  /** Execution steps */
  steps: string;
  /** Expected result */
  expectedResult: string;
}

/**
 * Result of a single AI-driven test execution
 */
export interface TestResult {
  /** Spec file name */
  spec: string;
  /** Test title */
  title: string;
  /** Pass or fail */
  status: 'pass' | 'fail';
  /** Explanation of result */
  reason: string;
  /** Execution duration in ms */
  duration: number;
  /** Screenshot paths taken during test */
  screenshots: string[];
  /** Any errors encountered */
  error?: string;
}

/**
 * Configuration for AI agent runner
 */
export interface AgentConfig {
  baseUrl: string;
  login?: string;
  password?: string;
  headless: boolean;
  viewport: { width: number; height: number };
  screenshotDir: string;
  maxStepsPerSpec: number;
  timeout: number;
  modelProvider: 'openai' | 'anthropic' | 'google';
  modelName: string;
}
