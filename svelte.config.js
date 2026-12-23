export default {
  compilerOptions: {
    // make the customElement warning shut up in VSCode
    customElement: ({ filename }) => filename.endsWith(".wc.svelte"),
  },
};
