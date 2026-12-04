import { defineConfig, globalIgnores } from "eslint/config";
import nextVitals from "eslint-config-next/core-web-vitals";
import nextTs from "eslint-config-next/typescript";
import prettier from "eslint-config-prettier/flat";

const eslintConfig = defineConfig([
  ...nextVitals,
  ...nextTs,
  // Both apps use the App Router only (#161). This rule checks links to a pages/ directory,
  // which neither app has, and cannot find one from this shared root config.
  { rules: { "@next/next/no-html-link-for-pages": "off" } },
  // Last, so Prettier owns formatting and ESLint never reports style conflicts.
  prettier,
  // Override default ignores of eslint-config-next.
  globalIgnores([
    // Default ignores of eslint-config-next:
    // "**/" because this config sits at the repo root and covers every app (#161).
    "**/.next/**",
    "**/out/**",
    "**/build/**",
    "**/next-env.d.ts",
  ]),
]);

export default eslintConfig;
