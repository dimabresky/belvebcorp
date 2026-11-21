import { readFile, readdir } from 'fs/promises';
import path from 'path';
import type { TestSpec } from './types.js';

/**
 * Parse a markdown test specification file
 */
export function parseSpec(fileName: string, content: string): TestSpec {
  const lines = content.split('\n');
  
  let title = '';
  let description = '';
  let preconditions = '';
  let steps = '';
  let expectedResult = '';
  
  let currentSection = '';
  let sectionContent: string[] = [];
  
  for (const line of lines) {
    // Main title (first h1)
    if (line.startsWith('# ') && !title) {
      title = line.substring(2).trim();
      continue;
    }
    
    // Section headers
    if (line.startsWith('## ')) {
      // Save previous section
      if (currentSection) {
        const text = sectionContent.join('\n').trim();
        switch (currentSection) {
          case 'Описание':
            description = text;
            break;
          case 'Предусловия':
            preconditions = text;
            break;
          case 'Шаги выполнения':
            steps = text;
            break;
          case 'Ожидаемый результат':
            expectedResult = text;
            break;
        }
      }
      
      currentSection = line.substring(3).trim();
      sectionContent = [];
      continue;
    }
    
    // Accumulate section content
    if (currentSection) {
      sectionContent.push(line);
    }
  }
  
  // Save last section
  if (currentSection) {
    const text = sectionContent.join('\n').trim();
    switch (currentSection) {
      case 'Описание':
        description = text;
        break;
      case 'Предусловия':
        preconditions = text;
        break;
      case 'Шаги выполнения':
        steps = text;
        break;
      case 'Ожидаемый результат':
        expectedResult = text;
        break;
    }
  }
  
  return {
    fileName,
    title,
    description,
    preconditions,
    steps,
    expectedResult,
  };
}

/**
 * Load all test specs from the specs directory
 */
export async function loadSpecs(specsDir: string): Promise<TestSpec[]> {
  const files = await readdir(specsDir);
  const mdFiles = files.filter(f => f.endsWith('.md') && f !== 'INDEX.md').sort();
  
  const specs: TestSpec[] = [];
  
  for (const file of mdFiles) {
    const filePath = path.join(specsDir, file);
    const content = await readFile(filePath, 'utf-8');
    const spec = parseSpec(file, content);
    specs.push(spec);
  }
  
  return specs;
}
