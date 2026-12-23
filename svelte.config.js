import { sveltePreprocess } from "svelte-preprocess";

export default {
  preprocess: sveltePreprocess({
    typescript: {
      tsconfigFile: "./tsconfig.json",
    },
  }),
  compilerOptions: {
    // make the customElement warning shut up in VSCode
    customElement: ({ filename }) => filename.endsWith(".wc.svelte"),
  },
};
