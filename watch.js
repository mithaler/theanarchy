import esbuild from "esbuild";
import { buildOpts } from "./build.js";

const ctx = await esbuild.context(buildOpts);
await ctx.watch();
console.log("Started build watcher...");
