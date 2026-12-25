// eslint.config.js
import { defineConfig, globalIgnores } from "eslint/config";
import globals from "globals";
import js from "@eslint/js";
import ts from "typescript-eslint";
import svelte from "eslint-plugin-svelte";

const noDerivedFunc = {
  meta: {
    type: "suggestion",
    docs: {
      description: "Disallow using $derived to create a function",
    },
    fixable: "code",
    schema: [],
    messages: {
      unnecessaryDerived:
        "Unnecessary $derived wrapper around a function. Declare the function directly instead.",
    },
  },
  create(context) {
    const sourceCode = context.sourceCode;

    return {
      CallExpression(node) {
        // Match $derived(...)
        const isDerived = node.callee.type === "Identifier" && node.callee.name === "$derived";

        if (isDerived && node.arguments.length === 1) {
          const arg = node.arguments[0];

          // Flag $derived(() => ...) or $derived(function() {})
          if (arg.type === "ArrowFunctionExpression" || arg.type === "FunctionExpression") {
            context.report({
              node,
              messageId: "unnecessaryDerived",
              fix(fixer) {
                return fixer.replaceText(node, sourceCode.getText(arg));
              },
            });
          }
        }

        // Optional: Match $derived.by(() => () => ...)
        const isDerivedBy =
          node.callee.type === "MemberExpression" &&
          node.callee.object.name === "$derived" &&
          node.callee.property.name === "by";

        if (isDerivedBy && node.arguments.length === 1) {
          const callback = node.arguments[0];
          if (
            (callback.type === "ArrowFunctionExpression" ||
              callback.type === "FunctionExpression") &&
            (callback.body.type === "ArrowFunctionExpression" ||
              callback.body.type === "FunctionExpression")
          ) {
            context.report({
              node,
              messageId: "unnecessaryDerived",
            });
          }
        }
      },
    };
  },
};

export default defineConfig(
  js.configs.recommended,
  ts.configs.recommended,
  svelte.configs.recommended,
  {
    plugins: {
      custom: {
        rules: {
          "no-derived-function": noDerivedFunc,
        },
      },
    },
  },
  {
    languageOptions: {
      globals: {
        ...globals.browser,
        // for Sveltekit in non-SPA mode
        ...globals.node,

        // provided as a global by the BGA framework for translation
        _: "readonly",
      },
    },
    // ...
  },
  globalIgnores(["modules/js/Game.js", "modules/js/bga-framework.d.ts"]),
  {
    files: ["**/*.svelte", "**/*.svelte.ts", "**/*.svelte.js"],
    // See more details at: https://typescript-eslint.io/packages/parser/
    languageOptions: {
      parserOptions: {
        projectService: true,
        // Enable typescript parsing for `.svelte` files.
        extraFileExtensions: [".svelte"],

        // Specify a parser for each language, if needed:
        // parser: {
        //   ts: ts.parser,
        //   typescript: ts.parser
        //   js: espree,            // add `import espree from 'espree'`
        // },
        parser: ts.parser,
      },
    },
  },
  {
    rules: {
      // Override or add rule settings here, such as:
      // 'svelte/rule-name': 'error'
      "arrow-body-style": ["error", "as-needed"],
      "custom/no-derived-function": "error",
    },
  },
);
